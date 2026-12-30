<?php

namespace App\Livewire\Admin\Checkin;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Models\CheckinLog;
use App\Traits\HandlesCheckin;
use Livewire\Component;

class RfidTap extends Component
{
    use HandlesCheckin;

    public Event $event;
    public string $rfidTag = '';
    public array $lastStatus = [];
    public $totalRegistrants = 0;
    public $totalCheckedIn = 0;
    public $selectedSessionId = '';
    public bool $isPublic = false;

    public function mount(Event $event)
    {
        $this->event = $event;
        $this->isPublic = request()->routeIs('public.rfid-checkin');
        $this->loadStats();
    }

    public function loadStats()
    {
        $this->totalRegistrants = $this->event->registrations()->count();
        $this->totalCheckedIn = CheckinLog::whereHas('registration', function($q) {
            $q->where('event_id', $this->event->id);
        })->whereDate('checkin_time', today())->distinct('registration_id')->count();
    }

    public function checkInByRfid()
    {
        $this->validate(['rfidTag' => 'required']);

        $user = User::where('rfid_tag', $this->rfidTag)->first();

        if (!$user) {
            $this->lastStatus = ['status' => 'error', 'message' => 'PHYSICAL TOKEN NOT RECOGNIZED.'];
            $this->dispatch('scan-processed');
            $this->reset('rfidTag');
            $this->dispatch('refocus-rfid-input');
            return;
        }

        $registration = Registration::where('user_id', $user->id)
            ->where('event_id', $this->event->id)
            ->first();

        if (!$registration) {
            $this->lastStatus = [
                'status' => 'error',
                'message' => 'UNAUTHORIZED: ' . $user->name . ' is not associated with this ecosystem.',
                'data' => [
                    'Identity Node' => $user->name,
                    'Email Protocol' => $this->maskEmail($user->email),
                ]
            ];
            $this->dispatch('scan-processed');
            $this->reset('rfidTag');
            $this->dispatch('refocus-rfid-input');
            return;
        }

        $participantData = [
            'Narrative Identity' => $registration->name,
            'Email Node' => $this->maskEmail($user->email ?? $registration->email),
            'Phone Signal' => $this->maskPhone($user->phone_number ?? $registration->phone_number ?? '-'),
            'Access Tier' => $registration->attendance_type ? ucwords($registration->attendance_type) : 'Standard',
        ];

        try {
            $sessionVal = $this->selectedSessionId ?: null;
            if ($this->performCheckIn($registration, $this->event, $sessionVal)) {
                $this->lastStatus = [
                    'status' => 'success',
                    'message' => 'SYNTHESIS COMPLETE! AUTH-LOG AUTHORIZED FOR: ' . $registration->name,
                    'data' => $participantData
                ];
            } else {
                $this->lastStatus = [
                    'status' => 'warning',
                    'message' => 'DUPLICATE: ' . $registration->name . ' is already synchronized for today.',
                    'data' => $participantData
                ];
                $this->dispatch('scan-processed');
                $this->reset('rfidTag');
                $this->dispatch('refocus-rfid-input');
                return;
            }
        } catch (\Exception $e) {
            $this->lastStatus = [
                'status' => 'error',
                'message' => $e->getMessage(),
                'data' => $participantData
            ];
            $this->dispatch('scan-processed');
            $this->reset('rfidTag');
            $this->dispatch('refocus-rfid-input');
            return;
        }
        
        $this->loadStats();
        $this->dispatch('scan-processed');
        $this->reset('rfidTag');
        $this->dispatch('refocus-rfid-input');
    }
    
    public function resetStatus()
    {
        $this->lastStatus = [];
    }

    protected function maskEmail(?string $email): string
    {
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $email ?: '-';
        }

        [$username, $domain] = explode('@', $email, 2);
        $len = strlen($username);

        if ($len <= 2) {
            $maskedUser = substr($username, 0, 1) . '*';
        } elseif ($len <= 4) {
            $maskedUser = substr($username, 0, 1) . str_repeat('*', $len - 2) . substr($username, -1);
        } else {
            $maskedUser = substr($username, 0, 2) . str_repeat('*', max(3, $len - 4)) . substr($username, -2);
        }

        return $maskedUser . '@' . $domain;
    }

    protected function maskPhone(?string $phone): string
    {
        if (empty($phone) || $phone === '-') {
            return '-';
        }

        $clean = preg_replace('/[^\d+]/', '', $phone);
        $len = strlen($clean);

        if ($len <= 4) {
            return $clean;
        }

        if ($len <= 8) {
            return substr($clean, 0, 2) . str_repeat('*', $len - 4) . substr($clean, -2);
        }

        return substr($clean, 0, 4) . str_repeat('*', max(4, $len - 7)) . substr($clean, -3);
    }

    public function render()
    {
        $layout = $this->isPublic ? 'layouts.kiosk' : 'layouts.app';
        return view('livewire.admin.checkin.rfid-tap')->layout($layout);
    }
}
