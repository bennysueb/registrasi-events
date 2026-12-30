<?php

namespace App\Traits;

use App\Models\Registration;
use App\Models\Event;
use App\Models\EventEmailTemplate;
use App\Services\WhatsAppService;
use App\Mail\DynamicBroadcastMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

trait HandlesCheckin
{
    /**
     * Memproses check-in peserta dan mengirimkan notifikasi jika template tersedia.
     */
    public function performCheckIn(Registration $registration, Event $event, $sessionId = null)
    {
        // 1. Cek apakah check-in untuk sesi atau event utama
        if ($sessionId) {
            $targetSession = \App\Models\EventSession::find($sessionId);
            $targetSessionDetail = $targetSession ? $this->formatSessionDetail($targetSession) : "Sesi #{$sessionId}";

            // Cek apakah peserta terdaftar di sesi tersebut
            $isRegisteredForSession = $registration->sessions()->where('event_sessions.id', $sessionId)->exists();
            if (!$isRegisteredForSession) {
                // Ambil daftar seluruh sesi yang didaftari peserta
                $registeredSessions = $registration->sessions()->get();
                $registeredSessionDetails = $registeredSessions->map(function($s) {
                    return $this->formatSessionDetail($s);
                })->all();

                $registeredListText = count($registeredSessionDetails) > 0 
                    ? implode("\n• ", $registeredSessionDetails) 
                    : 'Tidak memilih sesi';

                $registeredNotesText = count($registeredSessionDetails) > 0 
                    ? implode(', ', $registeredSessionDetails) 
                    : 'Tidak memilih sesi';

                // Catat riwayat percobaan yang ditolak ke checkin_logs
                $registration->checkinLogs()->create([
                    'organizer_id' => $event->organizer_id ?? $registration->organizer_id,
                    'event_session_id' => $sessionId,
                    'checkin_time' => now(),
                    'status' => 'rejected',
                    'notes' => "Percobaan akses ditolak di {$targetSessionDetail}. Sesi terdaftar: {$registeredNotesText}",
                ]);

                throw new \Exception("Peserta tidak terdaftar di sesi:\n{$targetSessionDetail}\n\nSesi Terdaftar Peserta:\n• {$registeredListText}");
            }

            $hasCheckedInToday = $registration->checkinLogs()
                ->where('event_session_id', $sessionId)
                ->where('status', 'success')
                ->whereBetween('checkin_time', [today()->startOfDay(), today()->endOfDay()])
                ->exists();
            
            if (!$hasCheckedInToday) {
                $registration->checkinLogs()->create([
                    'organizer_id' => $event->organizer_id ?? $registration->organizer_id,
                    'event_session_id' => $sessionId,
                    'checkin_time' => now(),
                    'status' => 'success'
                ]);
                return true;
            }
            return false;
        }

        // Default event-wide check-in
        $hasCheckedInToday = $registration->checkinLogs()
            ->whereNull('event_session_id')
            ->where('status', 'success')
            ->whereBetween('checkin_time', [today()->startOfDay(), today()->endOfDay()])
            ->exists();
        
        if (!$hasCheckedInToday) {
            // 2. Buat log check-in dan update timestamp utama
            $registration->checkinLogs()->create([
                'organizer_id' => $event->organizer_id ?? $registration->organizer_id,
                'checkin_time' => now(),
                'status' => 'success',
            ]);
            $registration->update(['checked_in_at' => now()]);
            
            // 3. Kirim Notifikasi (Hanya jika template dikonfigurasi)
            $this->sendCheckinNotifications($registration, $event);

            // 4. Kirim Feedback Otomatis (jika diaktifkan)
            if ($event->send_feedback_on_checkin && $event->feedback_form_id) {
                \App\Jobs\SendFeedbackNotificationJob::dispatch($registration, $event);
            }
            
            return true;
        }

        return false;
    }

    /**
     * Memformat detail sesi lengkap dengan nama ruangan dan jam.
     */
    protected function formatSessionDetail(\App\Models\EventSession $session): string
    {
        $title = $session->getTranslation('title', app()->getLocale()) ?: $session->title;
        $details = [];
        if (!empty($session->room_name)) {
            $details[] = "Ruang: {$session->room_name}";
        }
        if ($session->start_time && $session->end_time) {
            $start = \Carbon\Carbon::parse($session->start_time)->format('H:i');
            $end = \Carbon\Carbon::parse($session->end_time)->format('H:i');
            $details[] = "{$start} - {$end}";
        } elseif ($session->start_time) {
            $start = \Carbon\Carbon::parse($session->start_time)->format('H:i');
            $details[] = "Pukul {$start}";
        }
        
        if (count($details) > 0) {
            return "{$title} (" . implode(' | ', $details) . ")";
        }
        return $title;
    }

    /**
     * Mencari template auto_checkin dan mengirimkannya via WA/Email.
     * Tidak ada pengiriman jika template tidak ditemukan.
     */
    protected function sendCheckinNotifications(Registration $registration, Event $event)
    {
        $template = null;

        // PRIORITAS 1: Gunakan template yang dipilih secara manual di Settings Event (jika ada)
        if (!empty($event->checkin_template_id)) {
            $template = EventEmailTemplate::find($event->checkin_template_id);
        }

        // PRIORITAS 2: Jika tidak ada pilihan manual, cari template dengan kategori auto_checkin
        if (!$template) {
            $template = EventEmailTemplate::where('category', 'auto_checkin')
                ->where(function($q) use ($event) {
                    $q->where('event_id', $event->id)
                      ->orWhereNull('event_id');
                })
                ->orderBy('event_id', 'desc') // Prioritaskan template spesifik event
                ->first();
        }

        // Jika tetap tidak ada template, biarkan proses check-in berlanjut tanpa pengiriman
        if (!$template) {
            return;
        }

        // --- DISPATCH JOB KE BACKGROUND QUEUE ---
        // Kita pindahkan proses pengiriman yang berat ke background agar scanner tidak lambat
        \App\Jobs\SendCheckinNotificationJob::dispatch($registration, $event, $template->id);
    }
}
