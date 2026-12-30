<?php

namespace App\Livewire\Admin\Event;

use App\Models\Event;
use App\Models\Registration;
use App\Exports\ReconfirmationsExport;
use Livewire\Component;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;
use Livewire\Attributes\Layout;

#[Layout('layouts.app')]
class Reconfirmations extends Component
{
    use WithPagination;

    public Event $event;
    public $search = '';
    public $statusFilter = 'all'; // 'all', 'unconfirmed', 'attending', 'unable'
    public $checkinFilter = 'all'; // 'all', 'checked_in', 'not_checked_in'
    public $attendanceFilter = 'all'; // 'all', 'offline', 'online'

    public function mount(Event $event)
    {
        $this->event = $event;
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingStatusFilter()
    {
        $this->resetPage();
    }

    public function updatingCheckinFilter()
    {
        $this->resetPage();
    }

    public function updatingAttendanceFilter()
    {
        $this->resetPage();
    }

    public function export()
    {
        return Excel::download(new ReconfirmationsExport($this->event), "reconfirmations-{$this->event->slug}.xlsx");
    }

    public function render()
    {
        $query = $this->event->registrations()
            ->with(['submission', 'user'])
            ->latest();

        if (!empty($this->search)) {
            $query->where(function($q) {
                $q->where('name', 'like', '%' . $this->search . '%')
                  ->orWhere('email', 'like', '%' . $this->search . '%')
                  ->orWhere('phone_number', 'like', '%' . $this->search . '%');
            });
        }

        if ($this->statusFilter !== 'all') {
            $query->where('reconfirmation_status', $this->statusFilter);
        }

        if ($this->checkinFilter === 'checked_in') {
            $query->whereNotNull('checked_in_at');
        } elseif ($this->checkinFilter === 'not_checked_in') {
            $query->whereNull('checked_in_at');
        }

        if ($this->attendanceFilter !== 'all') {
            $query->where('attendance_type', $this->attendanceFilter);
        }

        $registrants = $query->paginate(15);

        return view('livewire.admin.event.reconfirmations', compact('registrants'));
    }
}
