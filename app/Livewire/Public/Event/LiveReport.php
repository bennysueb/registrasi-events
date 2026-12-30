<?php

namespace App\Livewire\Public\Event;

use App\Models\Event;
use Livewire\Component;
use App\Traits\HandlesEventReporting;

use App\Models\Invitation;
use Livewire\WithPagination;

class LiveReport extends Component
{
    use HandlesEventReporting, WithPagination;

    public Event $event;
    public bool $isLiveMode = true;
    public $customFields = [];
    public $selectedSessionId;
    
    // Participant filtering
    public $participantSearch = '';
    public $participantAttendanceType = 'all';
    public $participantCheckinStatus = 'all';

    // Invitation filtering
    public $invitationSearch = '';
    public $invitationStatus = 'all';

    public function updatingParticipantSearch()
    {
        $this->resetPage('participant-page');
    }

    public function updatingParticipantAttendanceType()
    {
        $this->resetPage('participant-page');
    }

    public function updatingParticipantCheckinStatus()
    {
        $this->resetPage('participant-page');
    }

    public function updatingInvitationSearch()
    {
        $this->resetPage('invitation-page');
    }

    public function updatingInvitationStatus()
    {
        $this->resetPage('invitation-page');
    }

    public function mount(Event $event)
    {
        $this->event = $event;

        // Auto-disable Live Mode if event already ended
        if ($this->event->end_date && $this->event->end_date->isPast()) {
            $this->isLiveMode = false;
        }

        // Ambil data kustom fields untuk header tabel
        if ($this->event->inquiryForm) {
            $this->customFields = $this->event->inquiryForm->fields;
        }

        $this->calculateStats();
        
        // Set default selected session if sessions exist
        $firstSession = $this->event->sessions()->first();
        if ($firstSession) {
            $this->selectedSessionId = $firstSession->id;
        }
    }

    public function render()
    {
        $invitations = Invitation::where('event_id', $this->event->id)
            ->when($this->invitationSearch, function ($q) {
                $q->where(function($q) {
                    $q->where('name', 'like', '%' . $this->invitationSearch . '%')
                      ->orWhere('email', 'like', '%' . $this->invitationSearch . '%')
                      ->orWhere('company', 'like', '%' . $this->invitationSearch . '%');
                });
            })
            ->when($this->invitationStatus !== 'all', function ($q) {
                $q->where('status', $this->invitationStatus);
            })
            ->latest()
            ->paginate(15, pageName: 'invitation-page');

        $participants = $this->event->registrations()
            ->with(['submission.media', 'ticketTier', 'checkinLogs.session'])
            ->whereNotIn('status', ['cancelled', 'rejected', 'expired'])
            ->when($this->participantSearch, function ($q) {
                $q->where(function($q) {
                    $q->where('name', 'like', '%' . $this->participantSearch . '%')
                      ->orWhere('email', 'like', '%' . $this->participantSearch . '%')
                      ->orWhere('phone_number', 'like', '%' . $this->participantSearch . '%')
                      ->orWhere('uuid', 'like', '%' . $this->participantSearch . '%')
                      ->orWhere('data', 'like', '%' . $this->participantSearch . '%');
                });
            })
            ->when($this->participantAttendanceType !== 'all', function ($q) {
                $q->where('attendance_type', $this->participantAttendanceType);
            })
            ->when($this->participantCheckinStatus === 'checked_in', function ($q) {
                $q->whereHas('checkinLogs', function ($q) {
                    $q->where('status', '!=', 'rejected');
                });
            })
            ->when($this->participantCheckinStatus === 'not_checked_in', function ($q) {
                $q->whereDoesntHave('checkinLogs', function ($q) {
                    $q->where('status', '!=', 'rejected');
                });
            })
            ->orderBy('created_at', 'desc')
            ->paginate(15, pageName: 'participant-page');

        $mediaParticipants = $this->event->registrations()
            ->has('submission.media')
            ->with('submission.media')
            ->get();

        $sessionGroups = [];
        $sessionRegistrations = [];
        $sessionFormStats = [];
        if ($this->event->sessions()->count() > 0) {
            $sessionGroups = $this->event->sessionGroups()
                ->with(['sessions' => function($q) {
                    $q->withCount(['registrations as offline_count' => function($q) {
                        $q->where('attendance_type', 'offline')
                          ->whereNotIn('status', ['cancelled', 'rejected', 'expired']);
                    }])
                    ->withCount(['registrations as online_count' => function($q) {
                        $q->where('attendance_type', 'online')
                          ->whereNotIn('status', ['cancelled', 'rejected', 'expired']);
                    }])
                    ->withCount(['registrations as total_registrations_count' => function($q) {
                        $q->whereNotIn('status', ['cancelled', 'rejected', 'expired']);
                    }])
                    ->withCount(['checkinLogs as checkin_count' => function($q) {
                        $q->where('status', '!=', 'rejected');
                    }]);
                }])
                ->get();

            if ($this->selectedSessionId) {
                $session = \App\Models\EventSession::find($this->selectedSessionId);
                if ($session) {
                    $sessionRegistrations = $session->registrations()
                        ->with(['submission', 'ticketTier', 'checkinLogs' => function($q) {
                            $q->where('event_session_id', $this->selectedSessionId);
                        }])
                        ->orderBy('created_at', 'desc')
                        ->get();

                    $sessionFormStats = $this->calculateSessionFormStats($sessionRegistrations);
                }
            }
        }

        return view('livewire.public.event.live-report', [
            'invitations' => $invitations,
            'participants' => $participants,
            'mediaParticipants' => $mediaParticipants,
            'sessionGroups' => $sessionGroups,
            'sessionRegistrations' => $sessionRegistrations,
            'sessionFormStats' => $sessionFormStats,
        ])->layout('layouts.report'); // Use dedicated clean layout for public report
    }
}
