<?php
// File: app/Exports/RegistrantsExport.php

namespace App\Exports;

use App\Models\Event;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class RegistrantsExport implements FromCollection, WithHeadings, WithMapping
{
    protected Event $event;
    protected array $columns;
    protected array $customFields = [];

    /**
     * Constructor sekarang menerima objek Event dan array kolom yang dipilih.
     */
    public function __construct(Event $event, array $columns = [])
    {
        $this->event = $event;
        $this->columns = $columns ?: ['name', 'email', 'phone_number', 'registered_at', 'status'];
        $this->customFields = $this->event->inquiryForm ? $this->event->inquiryForm->fields : [];
    }

    /**
     * Mengambil koleksi data pendaftar.
     */
    public function collection()
    {
        return $this->event->registrations()->with('user', 'checkinLogs', 'sessions.group')->get();
    }

    /**
     * Membuat header kolom secara dinamis berdasarkan pilihan user.
     */
    public function headings(): array
    {
        return collect($this->columns)->map(function ($columnKey) {
            if (str_starts_with($columnKey, 'session_group_')) {
                $groupId = (int) str_replace('session_group_', '', $columnKey);
                $group = $this->event->sessionGroups->firstWhere('id', $groupId);
                return $group ? 'Session: ' . $group->name : 'Session Group';
            }
            return Str::title(str_replace('_', ' ', $columnKey));
        })->toArray();
    }

    /**
     * Memetakan data setiap baris sesuai dengan kolom yang dipilih.
     */
    public function map($registration): array
    {
        $row = [];

        // Siapkan data check-in untuk efisiensi
        $checkinDates = $registration->checkinLogs
            ->pluck('checkin_time')
            ->map(fn($time) => \Carbon\Carbon::parse($time)->format('Y-md'))
            ->unique()
            ->sort();

        // Loop melalui setiap kolom yang dipilih oleh user
        foreach ($this->columns as $column) {
            $value = ''; // Nilai default
            switch ($column) {
                case 'name':
                    $value = $registration->name;
                    break;
                case 'email':
                    $value = $registration->email;
                    break;
                case 'phone_number':
                    $value = $registration->phone_number;
                    break;
                case 'checked_in_at':
                    $value = $registration->checked_in_at;
                    break;
                case 'registered_at':
                    $value = $registration->created_at->format('d M Y, H:i');
                    break;

                case 'status':
                    // Cek di dalam JSON data, apakah source-nya dari Invitation System
                    $source = $registration->data['source'] ?? null;
                    $value = ($source === 'Invitation System') ? 'Invited / VIP' : 'Regular';
                    break;

                case 'rfid_registered_at':
                    $value = $registration->rfid_registered_at
                        ? \Carbon\Carbon::parse($registration->rfid_registered_at)->format('d M Y H:i')
                        : '-';
                    break;
                // Anda bisa menambahkan kolom khusus lain di sini jika ada
                // Contoh dari file lama Anda:
                case 'total_days_attended':
                    $value = $checkinDates->count();
                    break;
                case 'checkin_dates':
                    $value = $checkinDates->implode(', ');
                    break;
                default:
                    if (str_starts_with($column, 'session_group_')) {
                        $groupId = (int) str_replace('session_group_', '', $column);
                        $session = $registration->sessions->first(function($s) use ($groupId) {
                            return $s->event_session_group_id === $groupId;
                        });
                        $value = $session ? $session->getTranslation('title', app()->getLocale()) : '-';
                        break;
                    }

                    // Mencari nilai di data formulir, lalu di data profil user
                    $val = data_get($registration, 'data.' . $column, data_get($registration, 'user.profile_data.' . $column, ''));
                    
                    // Resolve option label if this is a selection field
                    $matchingField = collect($this->customFields)->firstWhere('name', $column);
                    if ($matchingField && !empty($matchingField['options']) && is_array($matchingField['options']) && $val !== '') {
                        $locale = app()->getLocale();
                        if (is_array($val)) {
                            $val = array_map(function($v) use ($matchingField, $locale) {
                                foreach ($matchingField['options'] as $opt) {
                                    if (isset($opt['value']) && $opt['value'] === $v) {
                                        return is_array($opt['label']) ? ($opt['label'][$locale] ?? $opt['label']['id'] ?? $opt['label']['en'] ?? $v) : $opt['label'];
                                    }
                                }
                                return $v;
                            }, $val);
                        } else {
                            foreach ($matchingField['options'] as $opt) {
                                if (isset($opt['value']) && $opt['value'] === $val) {
                                    $val = is_array($opt['label']) ? ($opt['label'][$locale] ?? $opt['label']['id'] ?? $opt['label']['en'] ?? $val) : $opt['label'];
                                    break;
                                }
                            }
                        }
                    }

                    if (is_array($val)) {
                        $val = array_map(function($v) use ($registration, $column) {
                            if (is_string($v) && strtolower($v) === 'others') {
                                $otherVal = data_get($registration, 'data.' . $column . '_other', data_get($registration, 'user.profile_data.' . $column . '_other'));
                                return $otherVal ?: $v;
                            }
                            return $v;
                        }, $val);
                        $value = $val;
                    } else {
                        if (is_string($val) && strtolower($val) === 'others') {
                            $otherVal = data_get($registration, 'data.' . $column . '_other', data_get($registration, 'user.profile_data.' . $column . '_other'));
                            $value = $otherVal ?: $val;
                        } else {
                            $value = $val;
                        }
                    }
                    break;
            }
            $row[] = is_array($value) ? implode(', ', $value) : $value;
        }
        return $row;
    }
}
