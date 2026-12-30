<?php

namespace App\Traits;

use App\Models\Invitation;
use App\Models\CheckinLog;
use Illuminate\Support\Facades\DB;

trait HandlesEventReporting
{
    public $totalRegistrations;
    public $totalOfflineRegistrations = 0;
    public $totalOnlineRegistrations = 0;
    public $uniqueAttendees;
    public $offlineAttendees = 0;
    public $onlineAttendees = 0;
    public $dailyBreakdown = [];
    public $chartSeries = [];
    public $chartCategories = [];
    
    public $invitationStats = [
        'total' => 0,
        'sent' => 0,
        'confirmed' => 0,
        'represented' => 0,
        'declined' => 0,
        'pending' => 0,
        'response_rate' => 0,
    ];

    public $reconfirmationStats = [
        'total' => 0,
        'attending' => 0,
        'unable' => 0,
        'unconfirmed' => 0,
        'response_rate' => 0,
    ];

    public $ticketDistribution = [];
    public $hourlyAttendance = [];
    public $conversionMetrics = [];
    public $attendanceTypeDistribution = [];
    public $customFormStats = [];

    public function calculateStats()
    {
        // Check if event has ended during live session
        if (property_exists($this, 'isLiveMode') && $this->isLiveMode && $this->event->end_date && $this->event->end_date->isPast()) {
            $this->isLiveMode = false;
        }

        // 1. Total Pendaftar (Active)
        $this->totalRegistrations = $this->event->registrations()
            ->whereNotIn('status', ['cancelled', 'rejected', 'expired'])
            ->count();

        // 1b. Breakdown Offline & Online Registered
        $this->totalOfflineRegistrations = $this->event->registrations()
            ->where(function($q) {
                $q->where('attendance_type', 'offline')
                  ->orWhereNull('attendance_type');
            })
            ->whereNotIn('status', ['cancelled', 'rejected', 'expired'])
            ->count();

        $this->totalOnlineRegistrations = $this->event->registrations()
            ->where('attendance_type', 'online')
            ->whereNotIn('status', ['cancelled', 'rejected', 'expired'])
            ->count();

        // 2. Total Hadir (Unik)
        $this->uniqueAttendees = $this->event->checkinLogs()
            ->where('checkin_logs.status', '!=', 'rejected')
            ->distinct()
            ->count('registration_id');

        // 2b. Breakdown Offline & Online Attendees
        $this->offlineAttendees = $this->event->checkinLogs()
            ->where('checkin_logs.status', '!=', 'rejected')
            ->whereHas('registration', function($q) {
                $q->where(function($sub) {
                    $sub->where('attendance_type', 'offline')
                        ->orWhereNull('attendance_type');
                });
            })
            ->distinct()
            ->count('registration_id');

        $this->onlineAttendees = $this->event->checkinLogs()
            ->where('checkin_logs.status', '!=', 'rejected')
            ->whereHas('registration', function($q) {
                $q->where('attendance_type', 'online');
            })
            ->distinct()
            ->count('registration_id');

        // 3. Rincian Harian
        $this->dailyBreakdown = $this->event->checkinLogs()
            ->where('checkin_logs.status', '!=', 'rejected')
            ->selectRaw('DATE(checkin_time) as checkin_date, COUNT(*) as count')
            ->groupByRaw('DATE(checkin_time), registrations.event_id')
            ->orderBy('checkin_date', 'asc')
            ->get();

        $this->chartCategories = $this->dailyBreakdown->map(function ($item) {
            return \Carbon\Carbon::parse($item->checkin_date)->format('d M');
        })->all();

        $this->chartSeries = $this->dailyBreakdown->map(function ($item) {
            return $item->count;
        })->all();

        // 4. Statistik Undangan
        $invitations = Invitation::where('event_id', $this->event->id)->get();

        $this->invitationStats['total']       = $invitations->count();
        $this->invitationStats['sent']        = $invitations->where(fn($i) => $i->is_sent_email || $i->is_sent_whatsapp)->count();
        $this->invitationStats['confirmed']   = $invitations->where('status', 'confirmed')->count();
        $this->invitationStats['represented'] = $invitations->where('status', 'represented')->count();
        $this->invitationStats['declined']    = $invitations->where('status', 'declined')->count();
        $this->invitationStats['pending']     = $invitations->where('status', 'pending')->count();

        $totalResponded = $this->invitationStats['confirmed'] + $this->invitationStats['represented'] + $this->invitationStats['declined'];
        $this->invitationStats['response_rate'] = $this->invitationStats['total'] > 0
            ? round(($totalResponded / $this->invitationStats['total']) * 100, 1)
            : 0;

        // 5. Ticket Tier Distribution
        $this->ticketDistribution = $this->event->registrations()
            ->select('ticket_tier_id', DB::raw('count(*) as total'))
            ->groupBy('ticket_tier_id', 'registrations.event_id')
            ->with('ticketTier')
            ->get()
            ->map(function ($item) {
                return [
                    'name' => $item->ticketTier ? $item->ticketTier->name : 'General Admission',
                    'total' => $item->total,
                    'percentage' => $this->totalRegistrations > 0 ? round(($item->total / $this->totalRegistrations) * 100, 1) : 0
                ];
            });

        // 6. Hourly Attendance Trend
        $this->hourlyAttendance = $this->event->checkinLogs()
            ->where('checkin_logs.status', '!=', 'rejected')
            ->select(DB::raw('HOUR(checkin_time) as hour'), DB::raw('COUNT(*) as total'))
            ->groupBy(DB::raw('HOUR(checkin_time)'), 'registrations.event_id')
            ->orderBy('hour')
            ->get()
            ->mapWithKeys(fn($item) => [$item->hour => $item->total])
            ->toArray();

        // 7. Conversion Metrics
        $this->conversionMetrics = [
            'invited' => $this->invitationStats['total'],
            'registered' => $this->totalRegistrations,
            'registered_offline' => $this->totalOfflineRegistrations,
            'registered_online' => $this->totalOnlineRegistrations,
            'attended' => $this->uniqueAttendees,
            'attended_offline' => $this->offlineAttendees,
            'attended_online' => $this->onlineAttendees,
            'conversion_rate' => $this->totalRegistrations > 0 
                ? round(($this->uniqueAttendees / $this->totalRegistrations) * 100, 1) 
                : 0
        ];

        // 8. Attendance Type Distribution
        $this->attendanceTypeDistribution = $this->event->registrations()
            ->select('attendance_type', DB::raw('count(*) as total'))
            ->groupBy('attendance_type', 'registrations.event_id')
            ->get()
            ->map(function ($item) {
                return [
                    'name' => $item->attendance_type ?: 'In-Person',
                    'total' => $item->total,
                    'percentage' => $this->totalRegistrations > 0 ? round(($item->total / $this->totalRegistrations) * 100, 1) : 0
                ];
            });

        // 9. Re-confirmation Stats
        $registrations = $this->event->registrations()->get();
        $this->reconfirmationStats['total'] = $registrations->count();
        $this->reconfirmationStats['attending'] = $registrations->where('reconfirmation_status', 'attending')->count();
        $this->reconfirmationStats['unable'] = $registrations->where('reconfirmation_status', 'unable')->count();
        $this->reconfirmationStats['unconfirmed'] = $registrations->where('reconfirmation_status', 'unconfirmed')->count();
        
        $totalResponded = $this->reconfirmationStats['attending'] + $this->reconfirmationStats['unable'];
        $this->reconfirmationStats['response_rate'] = $this->reconfirmationStats['total'] > 0
            ? round(($totalResponded / $this->reconfirmationStats['total']) * 100, 1)
            : 0;

        // 10. Custom Forms Stats Aggregation
        $this->customFormStats = [];
        $customFields = $this->event->inquiryForm ? ($this->event->inquiryForm->fields ?? []) : [];
        if ($this->event->inquiryForm && count($customFields) > 0) {
            $submissions = $this->event->registrations()
                ->whereHas('submission')
                ->with('submission')
                ->get()
                ->pluck('submission');

            foreach ($customFields as $field) {
                $fieldName = $field['name'];
                $fieldType = $field['type'];

                if (in_array($fieldType, ['heading', 'paragraph'])) {
                    continue;
                }

                $stats = [
                    'name' => $fieldName,
                    'type' => $fieldType,
                    'label' => $field['label'],
                    'options' => [],
                    'entries' => [],
                    'total_responses' => 0,
                    'accepted' => 0,
                ];

                if (in_array($fieldType, ['select', 'radio', 'checkbox-multiple', 'checkbox'])) {
                    $options = [];
                    if (isset($field['options']) && is_array($field['options'])) {
                        foreach ($field['options'] as $opt) {
                            $optVal = is_array($opt) ? ($opt['value'] ?? '') : $opt;
                            $optLabel = is_array($opt) ? ($opt['label'] ?? '') : $opt;
                            $options[$optVal] = [
                                'label' => $optLabel,
                                'count' => 0,
                            ];
                        }
                    }

                    $totalResponded = 0;
                    foreach ($submissions as $sub) {
                        $val = $sub->data[$fieldName] ?? null;
                        if ($val !== null && $val !== '') {
                            if (is_array($val)) {
                                foreach ($val as $v) {
                                    $vStr = (string)$v;
                                    if (isset($options[$vStr])) {
                                        $options[$vStr]['count']++;
                                    } else {
                                        $options[$vStr] = ['label' => $vStr, 'count' => 1];
                                    }
                                    $totalResponded++;
                                }
                            } else {
                                $valStr = (string)$val;
                                if (isset($options[$valStr])) {
                                    $options[$valStr]['count']++;
                                } else {
                                    $options[$valStr] = ['label' => $valStr, 'count' => 1];
                                }
                                $totalResponded++;
                            }
                        }
                    }

                    $stats['options'] = $options;
                    $stats['total_responses'] = $totalResponded;
                } elseif (in_array($fieldType, ['text', 'textarea', 'email', 'number', 'tel'])) {
                    $entries = [];
                    foreach ($submissions as $sub) {
                        $val = $sub->data[$fieldName] ?? null;
                        if ($val !== null && $val !== '' && $val !== '-') {
                            $entries[] = [
                                'value' => $val,
                                'guest_name' => $sub->registration->name ?? 'Guest',
                            ];
                        }
                    }
                    $stats['entries'] = array_slice(array_reverse($entries), 0, 10);
                    $stats['total_responses'] = count($entries);
                } elseif ($fieldType === 'terms_agreement') {
                    $accepted = 0;
                    foreach ($submissions as $sub) {
                        $val = $sub->data[$fieldName] ?? null;
                        if ($val == 1 || $val == '1' || $val == true || $val === 'accepted' || $val === 'yes') {
                            $accepted++;
                        }
                    }
                    $stats['accepted'] = $accepted;
                    $stats['total_responses'] = $submissions->count();
                }

                $this->customFormStats[$fieldName] = $stats;
            }
        }

        $showTiers = $this->event->is_paid_event || count($this->ticketDistribution) > 1;
        $distData = $showTiers ? $this->ticketDistribution : $this->attendanceTypeDistribution;

        $this->dispatch('statsUpdated', [
            'hourlyAttendance' => $this->hourlyAttendance,
            'distribution' => $distData,
        ]);
    }

    public function calculateSessionFormStats($registrations)
    {
        $sessionFormStats = [];
        $customFields = $this->event->inquiryForm ? ($this->event->inquiryForm->fields ?? []) : [];
        if ($this->event->inquiryForm && count($customFields) > 0) {
            $submissions = $registrations->pluck('submission')->filter();

            foreach ($customFields as $field) {
                $fieldName = $field['name'];
                $fieldType = $field['type'];

                if (!in_array($fieldType, ['select', 'radio', 'checkbox-multiple', 'checkbox'])) {
                    continue;
                }

                $stats = [
                    'name' => $fieldName,
                    'type' => $fieldType,
                    'label' => $field['label'],
                    'options' => [],
                    'total_responses' => 0,
                ];

                $options = [];
                if (isset($field['options']) && is_array($field['options'])) {
                    foreach ($field['options'] as $opt) {
                        $optVal = is_array($opt) ? ($opt['value'] ?? '') : $opt;
                        $optLabel = is_array($opt) ? ($opt['label'] ?? '') : $opt;
                        $options[$optVal] = [
                            'label' => $optLabel,
                            'count' => 0,
                        ];
                    }
                }

                $totalResponded = 0;
                foreach ($submissions as $sub) {
                    $val = $sub->data[$fieldName] ?? null;
                    if ($val !== null && $val !== '') {
                        if (is_array($val)) {
                            foreach ($val as $v) {
                                $vStr = (string)$v;
                                if (isset($options[$vStr])) {
                                    $options[$vStr]['count']++;
                                } else {
                                    $options[$vStr] = ['label' => $vStr, 'count' => 1];
                                }
                                $totalResponded++;
                            }
                        } else {
                            $valStr = (string)$val;
                            if (isset($options[$valStr])) {
                                $options[$valStr]['count']++;
                            } else {
                                $options[$valStr] = ['label' => $valStr, 'count' => 1];
                            }
                            $totalResponded++;
                        }
                    }
                }

                $stats['options'] = $options;
                $stats['total_responses'] = $totalResponded;
                $sessionFormStats[$fieldName] = $stats;
            }
        }
        return $sessionFormStats;
    }

    public function downloadPdfReport()
    {
        $this->calculateStats();
        
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.event-report', [
            'event' => $this->event,
            'conversionMetrics' => $this->conversionMetrics,
            'invitationStats' => $this->invitationStats,
            'reconfirmationStats' => $this->reconfirmationStats,
            'attendanceTypeDistribution' => $this->attendanceTypeDistribution,
            'ticketDistribution' => $this->ticketDistribution,
            'chartCategories' => $this->chartCategories,
            'chartSeries' => $this->chartSeries,
        ]);

        $pdf->setPaper('a4', 'portrait');
        $pdf->setOptions(['isRemoteEnabled' => true]);

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->output();
        }, "report-{$this->event->slug}.pdf");
    }
}
