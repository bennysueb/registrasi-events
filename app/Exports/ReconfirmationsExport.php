<?php

namespace App\Exports;

use App\Models\Event;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ReconfirmationsExport implements FromCollection, WithHeadings, WithMapping
{
    protected Event $event;

    public function __construct(Event $event)
    {
        $this->event = $event;
    }

    public function collection()
    {
        return $this->event->registrations()->with('user', 'submission')->get();
    }

    public function headings(): array
    {
        return [
            'Full Name',
            'Email Address',
            'Phone Number',
            'Company Name',
            'Job Title',
            'Tipe Kehadiran',
            'Status Konfirmasi Kehadiran',
            'Link Konfirmasi Kehadiran'
        ];
    }

    public function map($registration): array
    {
        $status = match ($registration->reconfirmation_status) {
            'attending' => 'Hadir',
            'unable' => 'Berhalangan',
            default => 'Belum Konfirmasi'
        };

        $attendanceType = match ($registration->attendance_type) {
            'online' => 'Online',
            'offline' => 'Offline',
            default => 'Offline'
        };

        return [
            $registration->name,
            $registration->email,
            $registration->phone_number,
            $registration->company,
            $registration->job_title,
            $attendanceType,
            $status,
            $registration->reconfirmation_link
        ];
    }
}
