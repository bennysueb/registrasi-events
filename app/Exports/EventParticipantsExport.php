<?php

namespace App\Exports;

use App\Models\Event;
use App\Models\Registration;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class EventParticipantsExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    protected $event;
    protected $customFields;
    protected $sessionGroups = [];

    public function __construct($eventId)
    {
        $this->event = Event::with(['inquiryForm', 'sessionGroups'])->findOrFail($eventId);
        $this->customFields = $this->event->inquiryForm ? $this->event->inquiryForm->fields : [];
        $this->sessionGroups = $this->event->sessions()->count() > 0 ? $this->event->sessionGroups : [];
    }

    public function collection()
    {
        return Registration::where('event_id', $this->event->id)
            ->with(['submission', 'ticketTier', 'sessions.group', 'checkinLogs.session'])
            ->get();
    }

    public function headings(): array
    {
        $headings = [
            'Nama',
            'Email',
            'No. WhatsApp',
            'Sumber',
            'Tipe Kehadiran',
            'Ticket Tier',
            'Status Pembayaran',
        ];

        // Standard Optional Fields
        if ($this->event->field_config['nama_instansi']['active'] ?? false) {
            $headings[] = 'Nama Instansi';
        }
        if ($this->event->field_config['tipe_instansi']['active'] ?? false) {
            $headings[] = 'Tipe Instansi';
        }
        if ($this->event->field_config['jabatan']['active'] ?? false) {
            $headings[] = 'Jabatan';
        }
        if ($this->event->field_config['alamat']['active'] ?? false) {
            $headings[] = 'Alamat';
        }
        if ($this->event->field_config['tanda_tangan']['active'] ?? false) {
            $headings[] = 'Tanda Tangan';
        }

        foreach ($this->customFields as $field) {
            $headings[] = is_array($field['label']) ? ($field['label']['id'] ?? $field['label']['en'] ?? '') : $field['label'];
        }

        foreach ($this->sessionGroups as $group) {
            $headings[] = 'Session: ' . $group->name;
        }

        $headings[] = 'Check-in Logs';
        $headings[] = 'Waktu Daftar';

        return $headings;
    }

    public function map($registration): array
    {
        $isInvitation = $registration->submission && $registration->submission->invitation_id;
        $submissionData = $registration->submission ? $registration->submission->data : ($registration->data ?: []);

        $row = [
            $registration->name,
            $registration->email,
            $registration->phone_number,
            $isInvitation ? 'Undangan' : 'Publik',
            $registration->attendance_type ?: 'In-Person',
            $registration->ticketTier ? $registration->ticketTier->name : 'General Admission',
            strtoupper($registration->payment_status ?: 'paid'),
        ];

        // Standard Optional Fields
        if ($this->event->field_config['nama_instansi']['active'] ?? false) {
            $row[] = $submissionData['nama_instansi'] ?? $registration->company;
        }
        if ($this->event->field_config['tipe_instansi']['active'] ?? false) {
            $tipeInst = $submissionData['tipe_instansi'] ?? '-';
            if ($tipeInst === 'others' && !empty($submissionData['tipe_instansi_other'])) {
                $tipeInst = $submissionData['tipe_instansi_other'];
            }
            $row[] = $tipeInst;
        }
        if ($this->event->field_config['jabatan']['active'] ?? false) {
            $row[] = $submissionData['jabatan'] ?? $registration->job_title;
        }
        if ($this->event->field_config['alamat']['active'] ?? false) {
            $row[] = $submissionData['alamat'] ?? '-';
        }
        if ($this->event->field_config['tanda_tangan']['active'] ?? false) {
            $sigVal = $submissionData['tanda_tangan'] ?? null;
            $isSig = $sigVal === '[Digital Signature Attached]';
            $sigUrl = '-';
            if ($isSig && $registration->submission) {
                $sigMedia = $registration->submission->getMedia('attachments')->first(function($m) {
                    return str_contains(strtolower($m->name), 'signature_tanda_tangan') || 
                           str_contains(strtolower($m->file_name), 'signature_tanda_tangan');
                });
                $sigUrl = $sigMedia ? $sigMedia->getUrl() : '-';
            }
            $row[] = $sigUrl;
        }

        foreach ($this->customFields as $field) {
            $fieldName = $field['name'];
            $val = $submissionData[$fieldName] ?? '-';

            // Resolve option label if this is a selection field
            if (!empty($field['options']) && is_array($field['options']) && $val !== '-') {
                $locale = app()->getLocale();
                if (is_array($val)) {
                    $val = array_map(function($v) use ($field, $locale) {
                        foreach ($field['options'] as $opt) {
                            if (isset($opt['value']) && $opt['value'] === $v) {
                                return is_array($opt['label']) ? ($opt['label'][$locale] ?? $opt['label']['id'] ?? $opt['label']['en'] ?? $v) : $opt['label'];
                            }
                        }
                        return $v;
                    }, $val);
                } else {
                    foreach ($field['options'] as $opt) {
                        if (isset($opt['value']) && $opt['value'] === $val) {
                            $val = is_array($opt['label']) ? ($opt['label'][$locale] ?? $opt['label']['id'] ?? $opt['label']['en'] ?? $val) : $opt['label'];
                            break;
                        }
                    }
                }
            }
            
            // Logika Media (Signature/Image/File)
            if ($registration->submission && (
                $field['type'] === 'signature' || 
                $field['type'] === 'image' || 
                $field['type'] === 'file' || 
                $val === '[Digital Signature Attached]' || 
                $val === '[File Attached]'
            )) {
                $media = $registration->submission->getMedia('attachments')->first(function($m) use ($fieldName, $field) {
                    $search = strtolower($fieldName);
                    $mName = strtolower($m->name);
                    $fName = strtolower($m->file_name);
                    
                    // Match by name
                    if (str_contains($mName, $search) || str_contains($fName, $search)) return true;
                    
                    // Fallback by type
                    if ($field['type'] === 'signature' && str_contains($mName, 'signature')) return true;
                    if ($field['type'] === 'image' && str_contains($m->mime_type, 'image')) return true;
                    if ($field['type'] === 'file' && !str_contains($m->mime_type, 'image')) return true;

                    return false;
                });

                if ($media) {
                    $val = $media->getUrl();
                }
            }

            if (is_array($val)) {
                $val = array_map(function($v) use ($submissionData, $fieldName) {
                    if (is_string($v) && strtolower($v) === 'others') {
                        $otherVal = $submissionData[$fieldName . '_other'] ?? null;
                        return $otherVal ?: $v;
                    }
                    return $v;
                }, $val);
            } else {
                if (is_string($val) && strtolower($val) === 'others') {
                    $otherVal = $submissionData[$fieldName . '_other'] ?? null;
                    if ($otherVal) {
                        $val = $otherVal;
                    }
                }
            }

            if (is_array($val)) {
                $val = implode(', ', $val);
            }
            $row[] = $val;
        }

        foreach ($this->sessionGroups as $group) {
            $session = $registration->sessions->first(function($s) use ($group) {
                return $s->event_session_group_id === $group->id;
            });
            $row[] = $session ? $session->getTranslation('title', app()->getLocale()) : '-';
        }

        $logsText = $registration->checkinLogs->map(function($log) {
            $time = \Carbon\Carbon::parse($log->checkin_time)->format('d/m/Y H:i');
            $session = $log->session ? $log->session->getTranslation('title', app()->getLocale()) : 'Main Event';
            if ($log->status === 'rejected') {
                $notes = $log->notes ? " - {$log->notes}" : '';
                return "{$time} [DITOLAK] (Coba: {$session}{$notes})";
            }
            return "{$time} ({$session})";
        })->implode('; ');

        $row[] = $logsText ?: 'Belum Check-in';

        $row[] = $registration->created_at->format('Y-m-d H:i:s');

        return $row;
    }
}
