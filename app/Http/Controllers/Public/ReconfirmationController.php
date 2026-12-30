<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Registration;
use App\Services\TenantService;
use Illuminate\Http\Request;

class ReconfirmationController extends Controller
{
    protected $tenantService;

    public function __construct(TenantService $tenantService)
    {
        $this->tenantService = $tenantService;
    }

    /**
     * Show the reconfirmation page.
     */
    public function show($uuid)
    {
        $registration = Registration::withoutGlobalScope('organizer')->where('uuid', $uuid)->firstOrFail();
        $event = $registration->event()->withoutGlobalScope('organizer')->firstOrFail();

        // Bind tenant organizer context
        $this->tenantService->setOrganizer($event->organizer);

        return view('public.reconfirm', compact('registration', 'event'));
    }

    /**
     * Submit reconfirmation.
     */
    public function store(Request $request, $uuid)
    {
        $registration = Registration::withoutGlobalScope('organizer')->where('uuid', $uuid)->firstOrFail();
        $event = $registration->event()->withoutGlobalScope('organizer')->firstOrFail();

        // Bind tenant organizer context
        $this->tenantService->setOrganizer($event->organizer);

        $request->validate([
            'status' => 'required|in:attending,unable',
            'switch_to_online' => 'nullable|in:0,1'
        ]);

        $status = $request->status;
        $switchToOnline = (bool)$request->switch_to_online;

        $updateData = [
            'reconfirmation_status' => $status
        ];

        $didSwitch = false;
        if ($status === 'attending' && $switchToOnline && $event->type === 'hybrid' && $registration->attendance_type === 'offline') {
            $updateData['attendance_type'] = 'online';
            $didSwitch = true;
        }

        $registration->update($updateData);

        if ($didSwitch) {
            // Re-send e-ticket via Email
            $templateId = $event->confirmation_template_id;
            $template = $templateId ? \App\Models\EventEmailTemplate::find($templateId) : null;

            if ($template) {
                try {
                    \Illuminate\Support\Facades\Mail::to($registration->email)->send(new \App\Mail\DynamicBroadcastMail($template, $registration));
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error('Reconfirm Online Switch Email Failed: ' . $e->getMessage());
                }
            }

            // Re-send e-ticket via WhatsApp
            if ($registration->phone_number) {
                try {
                    $whatsapp = new \App\Services\WhatsAppService($event->organizer_id);
                    if ($template && $template->whatsapp_content) {
                        $parser = app(\App\Services\MessageParserService::class);
                        $msg = $parser->parse($template->whatsapp_content, $registration, $template);
                    } else {
                        $ticketUrl = route('tickets.qrcode', $registration->uuid);
                        $msg = "🎟️ *Tiket Anda Sudah Diperbarui (Online)!*\n\n" . "Halo *{$registration->name}*, kehadiran Anda untuk event *{$event->name}* telah dialihkan menjadi *Online*.\n\n" . "Detail Event:\n📅 Tanggal: " . \Carbon\Carbon::parse($event->start_date)->translatedFormat('d M Y') . "\n🎫 Link Tiket (QR Code):\n{$ticketUrl}\n\n" . "Sampai jumpa secara online!\n\n" . "_Note: Jika link tidak dapat diklik, pastikan nomor ini sudah disimpan di kontak Anda._";
                    }
                    $whatsapp->sendMessage($registration->phone_number, $msg);
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error('Reconfirm Online Switch WhatsApp Failed: ' . $e->getMessage());
                }
            }
        }

        return redirect()->route('registration.reconfirm', $uuid)->with('success', true);
    }
}
