<?php

namespace App\Jobs;

use App\Models\Registration;
use App\Models\Event;
use App\Models\EventEmailTemplate;
use App\Services\WhatsAppService;
use App\Services\MessageParserService;
use App\Mail\DynamicBroadcastMail;
use App\Mail\FeedbackInvitationMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class SendFeedbackNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $registration;
    protected $event;

    /**
     * Create a new job instance.
     */
    public function __construct(Registration $registration, Event $event)
    {
        $this->registration = $registration;
        $this->event = $event;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $template = null;
        if (!empty($this->event->feedback_template_id)) {
            $template = EventEmailTemplate::find($this->event->feedback_template_id);
        }

        $feedbackLink = route('feedback.show', ['event' => $this->event->slug, 'registration' => $this->registration->uuid]);

        // --- KIRIM WHATSAPP ---
        if ($this->registration->phone_number) {
            try {
                $whatsapp = app(WhatsAppService::class);
                if ($template && !empty($template->whatsapp_content)) {
                    $parser = app(MessageParserService::class);
                    $msg = $parser->parse($template->whatsapp_content, $this->registration, $template);
                } else {
                    $msg = "Halo *{$this->registration->name}*,\n\nTerima kasih atas partisipasi Anda di acara *{$this->event->name}*.\n\nMohon luangkan waktu sebentar untuk memberikan feedback/ulasan melalui link berikut:\n{$feedbackLink}\n\nTerima kasih!";
                }
                $whatsapp->sendMessage($this->registration->phone_number, $msg);
            } catch (\Exception $e) {
                Log::error('Auto Feedback WA Queue Error: ' . $e->getMessage());
            }
        }

        // --- KIRIM EMAIL ---
        if ($this->registration->email) {
            try {
                if ($template) {
                    Mail::to($this->registration->email)->send(new DynamicBroadcastMail($template, $this->registration));
                } else {
                    Mail::to($this->registration->email)->send(new FeedbackInvitationMail($this->event, $this->registration));
                }
            } catch (\Exception $e) {
                Log::error('Auto Feedback Email Queue Error: ' . $e->getMessage());
            }
        }
    }
}
