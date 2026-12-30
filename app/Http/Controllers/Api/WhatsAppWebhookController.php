<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Registration;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WhatsAppWebhookController extends Controller
{
    protected $whatsapp;

    public function __construct(WhatsAppService $whatsapp)
    {
        $this->whatsapp = $whatsapp;
    }

    public function handle(Request $request)
    {
        // Fonnte sends data via POST. Common fields: sender, message, name, etc.
        $sender = $request->input('sender');
        $rawMessage = trim($request->input('message'));
        $messageUpper = strtoupper($rawMessage);

        Log::info('WhatsApp Webhook Received', $request->all());

        if (str_starts_with($messageUpper, 'TICKET_')) {
            $uuid = substr($rawMessage, 7); // Extract suffix preserving case
            $this->replyWithTicket($sender, $uuid);
        }

        return response()->json(['status' => 'success']);
    }

    protected function replyWithTicket($sender, $uuid)
    {
        $registration = Registration::where('uuid', $uuid)->first();

        if ($registration) {
            $name = $registration->name;
            $event = $registration->event->name;
            $ticketUrl = route('invoice.show', $registration->uuid); // Or a specific ticket route

            $reply = "Halo *{$name}*!\n\n";
            $reply .= "Berikut adalah link tiket Anda untuk event *{$event}*:\n";
            $reply .= "{$ticketUrl}\n\n";
            $reply .= "Silakan klik link di atas untuk melihat detail pendaftaran dan QR Code Anda.";

            $this->whatsapp->sendMessage($sender, $reply);
        } else {
            $this->whatsapp->sendMessage($sender, "Maaf, pendaftaran dengan ID tersebut tidak ditemukan. Silakan cek kembali link Anda.");
        }
    }
}
