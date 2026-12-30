<?php

namespace App\Services;

use App\Models\Registration;
use App\Models\Event;
use App\Models\EventEmailTemplate;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

class MessageParserService
{
    /**
     * Parse content specifically for WhatsApp (Plain text + Attachment URL)
     */
    public function parseForWhatsApp(string $content, Registration $registration, ?EventEmailTemplate $template = null): array
    {
        $qrUrl = 'https://quickchart.io/qr?text=' . urlencode(route('checkin.scan', $registration->uuid)) . '&size=250&margin=1';
        $ticketPageUrl = route('tickets.qrcode', $registration->uuid);

        // 1. Check if QR code tag exists
        $hasQrCode = str_contains($content, '{ticket_qrcode}');

        // 2. Temporarily replace {ticket_qrcode} with empty string for the message body
        $cleanContent = str_replace('{ticket_qrcode}', '', $content);

        // 3. Parse other tags normally (explicitly set as non-HTML for WhatsApp)
        $parsedMessage = $this->parse($cleanContent, $registration, $template, false);

        // 4. Clean up any leftover HTML tags (WhatsApp is plain text)
        $parsedMessage = strip_tags($parsedMessage);
        // Convert some HTML entities if any
        $parsedMessage = html_entity_decode($parsedMessage);

        return [
            'message' => trim($parsedMessage),
            'attachment_url' => $hasQrCode ? $qrUrl : null,
            'fallback_url' => $hasQrCode ? $ticketPageUrl : null
        ];
    }

    public function parse(string $content, Registration $registration, ?EventEmailTemplate $template = null, ?bool $isHtml = null): string
    {
        if ($isHtml === null) {
            // Auto-detect: if template exists and content is identical to whatsapp_content, it is for WhatsApp (Plain text)
            $isHtml = !($template && $content === $template->whatsapp_content);
        }

        $event = $registration->event;
        $organizer = $event->organizer;

        $placeholders = [
            // Peserta
            '{name}'             => $registration->name,
            '{{ nama_peserta }}' => $registration->name,
            '{email}'            => $registration->email,
            '{phone}'            => $registration->phone_number,
            '{{ tipe_kehadiran }}' => ucfirst($registration->attendance_type ?? $event->type),
            '{participant_type}' => ucfirst($registration->attendance_type ?? $event->type),
            '{attendance_type}'  => ucfirst($registration->attendance_type ?? $event->type),
            '{{ total_bayar }}'  => 'Rp ' . number_format($registration->total_price, 0, ',', '.'),

            // Event Details
            '{event_name}'       => $event->name,
            '{{ nama_acara }}'   => $event->name,
            '{event_type}'       => match ($event->type) {
                'offline' => 'Physical (Offline)',
                'online'  => 'Virtual (Online)',
                'hybrid'  => 'Hybrid (Offline & Online)',
                default   => ucfirst($event->type)
            },
            '{venue}'            => $event->venue ?? 'N/A',
            '{platform}'         => $event->platform ?? 'Zoom/Google Meet',
            '{meeting_link}'     => $event->meeting_link ?? '#',

            // Smart Instruction based on attendee's choice
            '{event_instruction}' => call_user_func(function () use ($registration, $event, $isHtml) {
                $attendanceType = $registration->attendance_type ?? $event->type;
                
                if ($isHtml) {
                    // HTML Email format (Formal & Info)
                    if ($attendanceType === 'offline') {
                        $ticketUrl = route('tickets.qrcode', $registration->uuid);
                        $instruction = "Silakan hadir langsung di lokasi acara berikut:<br><b>" . ($event->venue ?? 'Lokasi segera dikonfirmasi') . "</b><br><br>Tunjukkan E-Tiket Anda saat memasuki area acara:<br><a href='{$ticketUrl}' style='color: #10b981; font-weight: bold; text-decoration: underline;'>Lihat E-Tiket & QR Code</a>";
                        
                        $sessions = $registration->sessions()->get();
                        $sessionBlocks = [];
                        $isId = app()->getLocale() === 'id';
                        foreach ($sessions as $session) {
                            $sTitle = is_array($session->title) ? ($session->title[app()->getLocale()] ?? $session->title['id'] ?? $session->title['en'] ?? '') : $session->title;
                            $sTitleClean = trim($sTitle, '* ');
                            
                            $sDesc = $session->description ? (is_array($session->description) ? ($session->description['en'] ?? $session->description['id'] ?? '') : ($session->getTranslation('description', 'en') ?: $session->getTranslation('description', 'id'))) : '';
                            $descHtml = !empty($sDesc) ? "<div style='font-size: 11px; color: #475569; font-style: italic; font-family: sans-serif; margin-bottom: 6px;'>{$sDesc}</div>" : "";

                            $details = [];
                            if (!empty($session->room_name)) {
                                $details[] = "📍 " . $session->room_name;
                            }
                            if ($session->start_time && $session->end_time) {
                                $details[] = "🕒 " . $session->start_time->translatedFormat('d M Y, H:i') . " - " . $session->end_time->format('H:i') . " " . ($event->timezone ?? 'WIB');
                            }
                            $detailStr = !empty($details) ? implode(" | ", $details) : "";

                            $sessionBlocks[] = "
                            <div style='background: white; border: 1px solid #e2e8f0; border-radius: 12px; padding: 15px; margin-bottom: 12px; text-align: left;'>
                                <div style='font-weight: bold; font-size: 13px; color: #0f172a; font-family: sans-serif; margin-bottom: 4px;'>{$sTitleClean}</div>
                                {$descHtml}
                                " . (!empty($detailStr) ? "<div style='font-size: 11px; color: #64748b; font-family: sans-serif;'>{$detailStr}</div>" : "") . "
                            </div>";
                        }

                        if (!empty($sessionBlocks)) {
                            $label = $isId ? '📚 Sesi Kelas Pilihan Anda' : '📚 Your Selected Sessions';
                            $instruction .= "
                            <div style='background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 16px; padding: 20px; margin-top: 20px; text-align: left;'>
                                <h4 style='margin: 0 0 12px 0; color: #14532d; font-size: 14px; font-weight: bold; font-family: sans-serif;'>{$label}</h4>
                                " . implode('', $sessionBlocks) . "
                            </div>";
                        }

                        return $instruction;
                    }

                    $isId = app()->getLocale() === 'id';
                    
                    // 1. Build Main Link Card (Zoom Opening Ceremony)
                    $platformName = $event->platform ?? 'Zoom Meeting';
                    $mainTitle = $isId ? "🎥 Tautan Utama / Opening Ceremony" : "🎥 Main Link / Opening Ceremony";
                    $mainDesc = $isId 
                        ? "Silakan bergabung secara virtual melalui {$platformName} berikut untuk mengikuti sesi pembukaan (Opening Ceremony):"
                        : "Please join virtually via the following {$platformName} to attend the opening ceremony:";
                    $mainBtnText = $isId ? "Gabung Zoom Meeting" : "Join Zoom Meeting";
                    
                    // Gunakan Zoom Info Helper
                    $mainZoomInfo = null;
                    if ($event->platform === 'Zoom Meeting' || str_contains(strtolower($event->platform), 'zoom') || str_contains(strtolower($event->meeting_link ?? ''), 'zoom.us')) {
                        if (!empty($event->meeting_info)) {
                            $mainZoomInfo = $event->meeting_info;
                        } else {
                            $mainZoomInfo = $this->extractZoomInfo($event->meeting_link);
                        }
                    }
                    $meetingInfoHtml = $this->getZoomInfoHtml($mainZoomInfo);

                    $instruction = "
                    <div style='background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 16px; padding: 20px; margin-bottom: 20px; text-align: left;'>
                        <h4 style='margin: 0 0 8px 0; color: #0f172a; font-size: 14px; font-weight: bold; font-family: sans-serif;'>{$mainTitle}</h4>
                        <p style='margin: 0 0 16px 0; color: #475569; font-size: 12px; line-height: 1.6; font-family: sans-serif;'>{$mainDesc}</p>
                        {$meetingInfoHtml}
                        <a href='" . ($event->meeting_link ?? '#') . "' style='display: inline-block; background-color: #10b981; color: white; padding: 10px 20px; text-decoration: none; border-radius: 8px; font-weight: bold; font-size: 12px; font-family: sans-serif; box-shadow: 0 4px 10px rgba(16, 185, 129, 0.15);'>{$mainBtnText}</a>
                    </div>";

                    // 2. Build Selected Sessions Card
                    $sessions = $registration->sessions()->get();
                    $sessionBlocks = [];
                    foreach ($sessions as $session) {
                        $hasAccess = !empty($session->meeting_link) || ($attendanceType !== 'online' && !empty($session->room_name));
                        if ($hasAccess) {
                            $sTitle = is_array($session->title) ? ($session->title[app()->getLocale()] ?? $session->title['id'] ?? $session->title['en'] ?? '') : $session->title;
                            $sTitleClean = trim($sTitle, '* ');
                            
                            $sDesc = $session->description ? (is_array($session->description) ? ($session->description['en'] ?? $session->description['id'] ?? '') : ($session->getTranslation('description', 'en') ?: $session->getTranslation('description', 'id'))) : '';
                            $descHtml = !empty($sDesc) ? "<div style='font-size: 11px; color: #475569; font-style: italic; font-family: sans-serif; margin-bottom: 6px;'>{$sDesc}</div>" : "";

                            $details = [];
                            if ($attendanceType !== 'online' && !empty($session->room_name)) {
                                $details[] = "📍 " . $session->room_name;
                            }
                            if ($session->start_time && $session->end_time) {
                                $details[] = "🕒 " . $session->start_time->translatedFormat('d M Y, H:i') . " - " . $session->end_time->format('H:i') . " " . ($event->timezone ?? 'WIB');
                            }
                            $detailStr = !empty($details) ? implode(" | ", $details) : "";

                            if ($attendanceType === 'online' && !empty($session->meeting_link)) {
                                $sPlatform = $session->platform ?? 'Zoom Meeting';
                                $btnText = $isId ? "Masuk Sesi Kelas" : "Join Session";
                                
                                // Coba dapatkan info Zoom untuk sesi (prioritaskan input manual, fallback ke ekstrak link)
                                $sessionZoomInfo = null;
                                if ($sPlatform === 'Zoom Meeting' || str_contains(strtolower($sPlatform), 'zoom') || str_contains(strtolower($session->meeting_link), 'zoom.us')) {
                                    if (!empty($session->meeting_info) && !empty($session->meeting_info['meeting_id'])) {
                                        $sessionZoomInfo = $session->meeting_info;
                                    } else {
                                        $sessionZoomInfo = $this->extractZoomInfo($session->meeting_link);
                                    }
                                }
                                $sessionZoomInfoHtml = $this->getZoomInfoHtml($sessionZoomInfo);

                                $sessionBlocks[] = "
                                <div style='background: white; border: 1px solid #e2e8f0; border-radius: 12px; padding: 15px; margin-bottom: 12px; text-align: left;'>
                                    <div style='font-weight: bold; font-size: 13px; color: #0f172a; font-family: sans-serif; margin-bottom: 4px;'>{$sTitleClean}</div>
                                    {$descHtml}
                                    " . (!empty($detailStr) ? "<div style='font-size: 11px; color: #64748b; font-family: sans-serif; margin-bottom: 10px;'>{$detailStr}</div>" : "") . "
                                    {$sessionZoomInfoHtml}
                                    <a href='{$session->meeting_link}' style='display: inline-block; background-color: #4f46e5; color: white; padding: 8px 16px; text-decoration: none; border-radius: 6px; font-weight: bold; font-size: 11px; font-family: sans-serif; box-shadow: 0 3px 6px rgba(79, 70, 229, 0.15);'>{$btnText}</a>
                                </div>";
                            } else {
                                $sessionBlocks[] = "
                                <div style='background: white; border: 1px solid #e2e8f0; border-radius: 12px; padding: 15px; margin-bottom: 12px; text-align: left;'>
                                    <div style='font-weight: bold; font-size: 13px; color: #0f172a; font-family: sans-serif; margin-bottom: 4px;'>{$sTitleClean}</div>
                                    {$descHtml}
                                    " . (!empty($detailStr) ? "<div style='font-size: 11px; color: #64748b; font-family: sans-serif;'>{$detailStr}</div>" : "") . "
                                </div>";
                            }
                        }
                    }

                    if (!empty($sessionBlocks)) {
                        $label = $isId ? '📚 Akses Sesi Kelas Pilihan Anda' : '📚 Access to Your Selected Sessions';
                        $instruction .= "
                        <div style='background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 16px; padding: 20px; margin-top: 10px; text-align: left;'>
                            <h4 style='margin: 0 0 12px 0; color: #14532d; font-size: 14px; font-weight: bold; font-family: sans-serif;'>{$label}</h4>
                            " . implode('', $sessionBlocks) . "
                        </div>";
                    }

                    return $instruction;
                } else {
                    // Plain Text WhatsApp format (Markdown optimized, no HTML)
                    if ($attendanceType === 'offline') {
                        $ticketUrl = route('tickets.qrcode', $registration->uuid);
                        $instruction = "Silakan hadir langsung di lokasi acara berikut:\n*" . ($event->venue ?? 'Lokasi segera dikonfirmasi') . "*\n\nTunjukkan E-Tiket Anda saat memasuki area acara:\n" . $ticketUrl;

                        $sessions = $registration->sessions()->get();
                        $customSessionLinks = [];
                        $isId = app()->getLocale() === 'id';
                        foreach ($sessions as $session) {
                            $sTitle = is_array($session->title) ? ($session->title[app()->getLocale()] ?? $session->title['id'] ?? $session->title['en'] ?? '') : $session->title;
                            
                            $sDesc = $session->description ? (is_array($session->description) ? ($session->description['en'] ?? $session->description['id'] ?? '') : ($session->getTranslation('description', 'en') ?: $session->getTranslation('description', 'id'))) : '';
                            $descText = !empty($sDesc) ? "\n  _" . trim($sDesc) . "_" : "";

                            $details = [];
                            if (!empty($session->room_name)) {
                                $details[] = "📍 " . $session->room_name;
                            }
                            if ($session->start_time && $session->end_time) {
                                $details[] = "🕒 " . $session->start_time->translatedFormat('d M Y, H:i') . " - " . $session->end_time->format('H:i') . " " . ($event->timezone ?? 'WIB');
                            }
                            $detailStr = !empty($details) ? implode(" | ", $details) : "";

                            $sTitleClean = trim($sTitle, '* ');
                            $customSessionLinks[] = "• *" . $sTitleClean . "*" . $descText . "\n  (" . $detailStr . ")";
                        }

                        if (!empty($customSessionLinks)) {
                            $label = $isId ? 'Sesi Kelas Pilihan Anda:' : 'Your Selected Sessions:';
                            $instruction .= "\n\n*" . $label . "*\n" . implode("\n\n", $customSessionLinks);
                        }

                        return $instruction;
                    }

                    $sessions = $registration->sessions()->get();
                    $customSessionLinks = [];
                    foreach ($sessions as $session) {
                        $hasAccess = !empty($session->meeting_link) || ($attendanceType !== 'online' && !empty($session->room_name));
                        if ($hasAccess) {
                            $sTitle = is_array($session->title) ? ($session->title[app()->getLocale()] ?? $session->title['id'] ?? $session->title['en'] ?? '') : $session->title;
                            
                            $sDesc = $session->description ? (is_array($session->description) ? ($session->description['en'] ?? $session->description['id'] ?? '') : ($session->getTranslation('description', 'en') ?: $session->getTranslation('description', 'id'))) : '';
                            $descText = !empty($sDesc) ? "\n  _" . trim($sDesc) . "_" : "";

                            $details = [];
                            if ($attendanceType !== 'online' && !empty($session->room_name)) {
                                $details[] = "📍 " . $session->room_name;
                            }
                            if ($session->start_time && $session->end_time) {
                                $details[] = "🕒 " . $session->start_time->translatedFormat('d M Y, H:i') . " - " . $session->end_time->format('H:i') . " " . ($event->timezone ?? 'WIB');
                            }
                            $detailStr = !empty($details) ? implode(" | ", $details) : "";

                            $sTitleClean = trim($sTitle, '* ');

                            if ($attendanceType === 'online' && !empty($session->meeting_link)) {
                                $sPlatform = $session->platform ?? 'Zoom Meeting';
                                
                                $sessionZoomInfo = null;
                                if ($sPlatform === 'Zoom Meeting' || str_contains(strtolower($sPlatform), 'zoom') || str_contains(strtolower($session->meeting_link), 'zoom.us')) {
                                    if (!empty($session->meeting_info) && !empty($session->meeting_info['meeting_id'])) {
                                        $sessionZoomInfo = $session->meeting_info;
                                    } else {
                                        $sessionZoomInfo = $this->extractZoomInfo($session->meeting_link);
                                    }
                                }
                                
                                $sZoomText = "";
                                if ($sessionZoomInfo && !empty($sessionZoomInfo['meeting_id'])) {
                                    $sZoomText .= "\n  Meeting ID: " . $sessionZoomInfo['meeting_id'];
                                    if (!empty($sessionZoomInfo['passcode'])) {
                                        $sZoomText .= "\n  Passcode: " . $sessionZoomInfo['passcode'];
                                    }
                                }

                                $customSessionLinks[] = "• *" . $sTitleClean . "*" . $descText . "\n  (" . $detailStr . ")\n  Link: " . $session->meeting_link . $sZoomText;
                            } else {
                                $customSessionLinks[] = "• *" . $sTitleClean . "*" . $descText . "\n  (" . $detailStr . ")";
                            }
                        }
                    }

                    $isId = app()->getLocale() === 'id';
                    $mainTitle = $isId ? "*Tautan Utama / Opening Ceremony*" : "*Main Link / Opening Ceremony*";
                    
                    $mainZoomInfo = null;
                    if ($event->platform === 'Zoom Meeting' || str_contains(strtolower($event->platform), 'zoom') || str_contains(strtolower($event->meeting_link ?? ''), 'zoom.us')) {
                        if (!empty($event->meeting_info)) {
                            $mainZoomInfo = $event->meeting_info;
                        } else {
                            $mainZoomInfo = $this->extractZoomInfo($event->meeting_link);
                        }
                    }

                    $zoomText = "";
                    if ($mainZoomInfo && !empty($mainZoomInfo['meeting_id'])) {
                        $zoomText .= "\nMeeting ID: " . $mainZoomInfo['meeting_id'];
                        if (!empty($mainZoomInfo['passcode'])) {
                            $zoomText .= "\nPasscode: " . $mainZoomInfo['passcode'];
                        }
                    }

                    $instruction = "Silakan bergabung secara virtual melalui {$mainTitle} berikut:\nLink: " . ($event->meeting_link ?? '-') . $zoomText;

                    if (!empty($customSessionLinks)) {
                        $label = $isId ? 'Akses Sesi Kelas Pilihan Anda:' : 'Access to Your Selected Sessions:';
                        $instruction .= "\n\n*" . $label . "*\n" . implode("\n\n", $customSessionLinks);
                    }

                    return $instruction;
                }
            }),

            '{date}'             => Carbon::parse($event->start_date)->translatedFormat('d M Y'),
            '{time}'             => Carbon::parse($event->start_date)->format('H:i') . ' ' . ($event->timezone ?? 'WIB'),
            '{checkin_time}'     => $registration->checked_in_at ? Carbon::parse($registration->checked_in_at)->format('H:i') : now()->format('H:i'),
            '{location}'         => $event->venue ?? 'Online / Virtual',

            // Links & Codes
            '{link_ticket}'      => route('tickets.qrcode', $registration->uuid),
            '{link_invoice}'     => route('invoice.show', $registration->uuid),
            '{payment_link}'     => route('invoice.show', $registration->uuid),
            '{link_certificate}' => ($registration->checked_in_at || $registration->checkinLogs()->count() > 0) ? route('public.certificate.show', $registration->uuid) : '-',
            '[link_sertifikat]'  => ($registration->checked_in_at || $registration->checkinLogs()->count() > 0) ? route('public.certificate.show', $registration->uuid) : '-',
            '{link_feedback}'    => $event->is_feedback_active ? route('feedback.show', ['event' => $event, 'registration' => $registration->uuid]) : '#',
            '[link_feedback]'    => $event->is_feedback_active ? route('feedback.show', ['event' => $event, 'registration' => $registration->uuid]) : '#',
            '{reconfirmation_link}' => route('registration.reconfirm', $registration->uuid),
            '[link_konfirmasi_ulang]' => route('registration.reconfirm', $registration->uuid),
            '{ticket_code}'      => strtoupper(substr($registration->uuid, 0, 8)),
            '{ticket_qrcode}'    => '<img src="https://quickchart.io/qr?text=' . urlencode(route('checkin.scan', $registration->uuid)) . '&size=200&margin=1" style="width: 180px; height: 180px; display: block; margin: 20px auto; border: 10px solid white; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);" alt="QR Code">',

            // Financial (For Invoices)
            '{total_bayar}'      => 'Rp ' . number_format($registration->total_price, 0, ',', '.'),
            '{ticket_tier}'      => $registration->ticketTier->name ?? 'Standard',

            // Global
            '{app_name}'         => config('app.name'),
            '{{ app_name }}'     => config('app.name'),
            '{organizer}'        => $organizer->name ?? config('app.name'),

            // New: Jabatan & Company for Registration Context (Deep Search)
            '{jabatan}'          => $this->extractFromRegistration($registration, ['jabatan', 'job_title', 'category', 'position', 'profesi']),
            '{company}'          => $this->extractFromRegistration($registration, ['company', 'instansi', 'perusahaan', 'organisasi', 'institute', 'organization', 'instansi_perusahaan', 'nama_instansi']),

            // Dynamic Green Event Notice (Bilingual / Hybrid)
            '{green_event_notice}' => call_user_func(function () use ($isHtml) {
                $text = "Sebagai bagian dari komitmen kami terhadap Green Event, mari bersama-sama menjaga kelestarian lingkungan. Bagi peserta yang hadir secara offline di lokasi, kami mengajak Anda membawa tumbler pribadi dan menggunakan transportasi umum. Bagi peserta yang bergabung secara online, mari kita dukung efisiensi energi digital bersama. Kami menantikan partisipasi Anda!";
                
                if ($isHtml) {
                    return '<div style="background: #f0fdf4; border-radius: 16px; padding: 15px; margin: 20px 0; text-align: left; font-size: 12px; line-height: 1.5; color: #166534; font-style: italic;">🌿 <b>Green Event Notice:</b> ' . $text . '</div>';
                } else {
                    return "🌿 *Green Event Notice:* " . $text;
                }
            }),
        ];

        // Inject Custom Form placeholders dynamically if connected to the Event
        if ($event && $event->inquiryForm && !empty($event->inquiryForm->fields)) {
            foreach ($event->inquiryForm->fields as $field) {
                $fieldName = $field['name'] ?? '';
                if ($fieldName) {
                    $placeholder1 = '{' . $fieldName . '}';
                    $placeholder2 = '{custom_' . $fieldName . '}';
                    
                    $val = '-';
                    if ($registration->submission && isset($registration->submission->data[$fieldName])) {
                        $val = $registration->submission->data[$fieldName];
                    } elseif (isset($registration->data[$fieldName])) {
                        $val = $registration->data[$fieldName];
                    }
                    
                    if (is_array($val)) {
                        $val = implode(', ', $val);
                    }
                    
                    $placeholders[$placeholder1] = $val;
                    $placeholders[$placeholder2] = $val;
                }
            }
        }

        // Banner Placeholder
        if ($template && $template->banner_path) {
            $bannerUrl = Storage::disk('public')->url($template->banner_path);
            $placeholders['{banner}'] = '<img src="' . $bannerUrl . '" style="width: 100%; height: auto; display: block; border-radius: 12px; margin-bottom: 20px;" alt="Banner">';
        } else {
            $placeholders['{banner}'] = '';
        }

        return str_replace(
            array_keys($placeholders),
            array_values($placeholders),
            $content
        );
    }

    /**
     * Parse invitation content with invitation and event data.
     */
    public function parseInvitation(string $content, \App\Models\Invitation $invitation): string
    {
        $event = $invitation->event;
        $organizer = $event->organizer;

        $placeholders = [
            '{name}'            => $invitation->name,
            '{company}'         => $invitation->company ?? 'Instansi',
            '{jabatan}'         => $invitation->category ?? 'Personal',
            '{category}'        => $invitation->category ?? 'Guest',
            '{event_name}'      => $event->getTranslation('name', 'en'),
            '{date}'            => Carbon::parse($event->start_date)->translatedFormat('d M Y'),
            '{venue}'           => $event->getTranslation('venue', 'en') ?? 'N/A',
            '{link_surat}'      => route('invitation.letter', $invitation->uuid),
            '{link_konfirmasi}' => route('invitation.confirm', $invitation->uuid),
            '{btn_surat}'       => '<a href="' . route('invitation.letter', $invitation->uuid) . '" style="display: inline-block; padding: 14px 28px; background-color: #1a1235; color: #ffffff; text-decoration: none; border-radius: 12px; font-weight: 800; font-family: sans-serif; text-transform: uppercase; letter-spacing: 1px; font-size: 11px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">Lihat Surat Undangan</a>',
            '{btn_konfirmasi}'  => '<a href="' . route('invitation.confirm', $invitation->uuid) . '" style="display: inline-block; padding: 14px 28px; background-color: #4f46e5; color: #ffffff; text-decoration: none; border-radius: 12px; font-weight: 800; font-family: sans-serif; text-transform: uppercase; letter-spacing: 1px; font-size: 11px; box-shadow: 0 4px 6px rgba(49, 46, 129, 0.2);">Konfirmasi Kehadiran</a>',
            '{organizer}'       => $organizer->name ?? config('app.name'),
        ];

        // Handle Digital Attachments (Lampiran)
        $attachmentLinks = '';
        if ($event->invitation_files && is_array($event->invitation_files)) {
            $links = [];
            foreach ($event->invitation_files as $path) {
                $links[] = asset('storage/' . $path);
            }
            $attachmentLinks = implode("\n", $links);
        }
        $placeholders['{link_lampiran}'] = $attachmentLinks;

        // Handle Button Attachments (Lampiran dalam bentuk Tombol untuk Email)
        $attachmentButtons = '';
        if ($event->invitation_files && is_array($event->invitation_files)) {
            $btns = [];
            foreach ($event->invitation_files as $path) {
                $filename = basename($path);
                $url = asset('storage/' . $path);
                $btns[] = '<a href="' . $url . '" style="display: inline-block; padding: 10px 20px; background-color: #6366f1; color: #ffffff; text-decoration: none; border-radius: 10px; font-weight: 800; font-family: sans-serif; text-transform: uppercase; letter-spacing: 0.5px; font-size: 10px; margin: 5px; box-shadow: 0 2px 4px rgba(99, 102, 241, 0.2);">Download: ' . $filename . '</a>';
            }
            $attachmentButtons = '<div style="margin: 20px 0; text-align: center;">' . implode(' ', $btns) . '</div>';
        }
        $placeholders['{btn_lampiran}'] = $attachmentButtons;

        $content = str_replace(
            array_keys($placeholders),
            array_values($placeholders),
            $content
        );

        // Final Touch: Convert Quill alignment classes to inline styles for Email compatibility
        $content = str_replace('class="ql-align-justify"', 'style="text-align: justify;"', $content);
        $content = str_replace('class="ql-align-center"', 'style="text-align: center;"', $content);
        $content = str_replace('class="ql-align-right"', 'style="text-align: right;"', $content);

        return $content;
    }

    /**
     * Extract Zoom Meeting ID and Passcode from Zoom URL.
     */
    public function extractZoomInfo(?string $url): ?array
    {
        if (empty($url)) return null;
        
        $info = [
            'meeting_id' => null,
            'passcode' => null
        ];
        
        // Extract Meeting ID
        if (preg_match('/\/j\/([0-9a-zA-Z]+)/', $url, $matches)) {
            $rawId = $matches[1];
            if (strlen($rawId) == 11) {
                $info['meeting_id'] = substr($rawId, 0, 3) . ' ' . substr($rawId, 3, 4) . ' ' . substr($rawId, 7, 4);
            } elseif (strlen($rawId) == 10) {
                $info['meeting_id'] = substr($rawId, 0, 3) . ' ' . substr($rawId, 3, 3) . ' ' . substr($rawId, 6, 4);
            } else {
                $info['meeting_id'] = $rawId;
            }
        }
        
        // Extract Passcode (pwd)
        $parsedUrl = parse_url($url);
        if (!empty($parsedUrl['query'])) {
            parse_str($parsedUrl['query'], $queryParams);
            if (isset($queryParams['pwd'])) {
                $info['passcode'] = $queryParams['pwd'];
            }
        }
        
        if ($info['meeting_id'] || $info['passcode']) {
            return $info;
        }
        
        return null;
    }

    /**
     * Generate vertically stacked Meeting ID and Passcode block.
     */
    protected function getZoomInfoHtml(?array $zoomInfo): string
    {
        if (!$zoomInfo) return '';
        
        $infoId = $zoomInfo['meeting_id'] ?? '-';
        $infoPass = $zoomInfo['passcode'] ?? '-';
        
        return "
        <div style='margin-bottom: 16px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 12px 16px; display: inline-block; min-width: 140px; text-align: left;'>
            <div style='margin-bottom: 8px;'>
                <span style='font-size: 8px; color: #94a3b8; font-weight: bold; text-transform: uppercase; font-family: sans-serif; display: block; margin-bottom: 2px;'>Meeting ID</span>
                <span style='font-size: 11px; color: #4f46e5; font-weight: bold; font-family: sans-serif; letter-spacing: 0.5px;'>{$infoId}</span>
            </div>
            <div style='border-top: 1px solid #f1f5f9; padding-top: 8px;'>
                <span style='font-size: 8px; color: #94a3b8; font-weight: bold; text-transform: uppercase; font-family: sans-serif; display: block; margin-bottom: 2px;'>Passcode</span>
                <span style='font-size: 11px; color: #4f46e5; font-weight: bold; font-family: sans-serif;'>{$infoPass}</span>
            </div>
        </div><br>";
    }

    /**
     * Deep search for a field in registration data or submission data.
     */
    protected function extractFromRegistration(Registration $registration, array $keys): string
    {
        // 1. Check in primary registration data
        foreach ($keys as $key) {
            if (!empty($registration->data[$key])) {
                return $registration->data[$key];
            }
        }

        // 2. Check in linked inquiry submission data
        if ($registration->submission && !empty($registration->submission->data)) {
            foreach ($keys as $key) {
                if (!empty($registration->submission->data[$key])) {
                    return $registration->submission->data[$key];
                }
            }
        }

        // 3. FALLBACK: Check in original Invitation data (if this registration came from an invitation)
        // Note: We search for an invitation that matches the email and event
        $invitation = \App\Models\Invitation::where('event_id', $registration->event_id)
            ->where('email', $registration->email)
            ->first();

        if ($invitation) {
            // Check specific columns first
            if (in_array('company', $keys) && !empty($invitation->company)) {
                return $invitation->company;
            }
            if (in_array('jabatan', $keys) && !empty($invitation->category)) { // Invitation uses 'category' for jabatan
                return $invitation->category;
            }
        }

        return '-';
    }
}
