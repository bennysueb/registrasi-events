<?php

namespace App\Jobs;

use App\Models\Registration;
use App\Models\Event;
use App\Models\EventEmailTemplate;
use App\Services\WhatsAppService;
use App\Services\MessageParserService;
use App\Mail\DynamicBroadcastMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class SendCheckinNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $registration;
    protected $event;
    protected $templateId;

    /**
     * Create a new job instance.
     */
    public function __construct(Registration $registration, Event $event, $templateId)
    {
        $this->registration = $registration;
        $this->event = $event;
        $this->templateId = $templateId;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $template = EventEmailTemplate::find($this->templateId);
        if (!$template) {
            return;
        }

        // --- KIRIM WHATSAPP ---
        if ($this->registration->phone_number && !empty($template->whatsapp_content)) {
            try {
                $whatsapp = app(WhatsAppService::class);
                $parser = app(MessageParserService::class);
                
                $msg = $parser->parse($template->whatsapp_content, $this->registration, $template);
                $whatsapp->sendMessage($this->registration->phone_number, $msg);
            } catch (\Exception $e) {
                Log::error('Auto Checkin WA Queue Error: ' . $e->getMessage());
            }
        }

        // --- KIRIM EMAIL ---
        if ($this->registration->email) {
            try {
                Mail::to($this->registration->email)->send(new DynamicBroadcastMail($template, $this->registration));
            } catch (\Exception $e) {
                Log::error('Auto Checkin Email Queue Error: ' . $e->getMessage());
            }
        }
    }
}
