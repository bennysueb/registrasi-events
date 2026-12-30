<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use App\Models\FeedbackSubmission;
use App\Models\Registration;
use App\Models\BroadcastTemplate;
use App\Models\CheckinLog;
use App\Models\EventEmailTemplate;
use App\Models\TicketTier;
use App\Models\Voucher;


use App\Traits\BelongsToOrganizer;

class Event extends Model implements HasMedia
{
    use HasFactory, HasTranslations, InteractsWithMedia, BelongsToOrganizer;

    // Mendefinisikan kolom yang bisa diterjemahkan
    public $translatable = ['name', 'description', 'venue', 'theme', 'gallery_title', 'sponsors_title'];

    // Mendefinisikan kolom yang boleh diisi
    protected $fillable = [
        'name',
        'slug',
        'theme',
        'description',
        'start_date',
        'end_date',
        'timezone',
        'daily_schedules',
        'venue',
        'google_maps_iframe',
        'personnel',
        'sponsors',
        'sponsors_title',
        'gallery_title',
        'quota',
        'limit_online',
        'online_quota',
        'is_active',
        'status',
        'visibility',
        'inquiry_form_id',
        'field_config',
        'requires_account',
        'type',
        'platform',
        'meeting_link',
        'meeting_info',
        'feedback_form_id',
        'confirmation_template_id',
        'checkin_template_id',
        'youtube_recordings',
        'invitation_letter_body',
        'invitation_letter_header',
        'invitation_files',
        'invitation_wa_template',
        'invitation_email_subject',
        'invitation_email_body',
        'is_paid_event',
        'external_registration_link',
        'partnership_link',
        'certificate_config',
        'invoice_template_id',
        'reminder_template_id',
        'certificate_template_id',
        'feedback_template_id',
        'organizer_id',
        'invitation_confirm_greeting',
        'invitation_email_banner',
        'is_feedback_active',
        'send_feedback_on_checkin',
        'show_feedback_popup_on_success',
        'feedback_required',
        'recommended_event_ids',
        'hybrid_auto_switch',
        'fee_payer',
        'payment_expiry_duration',
        'show_quota',
        'show_online_quota',
    ];

    protected $attributes = [
        'visibility' => 'public',
    ];

    protected $dates = ['start_date', 'end_date'];

    // Mengubah tipe data kolom secara otomatis
    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'is_active' => 'boolean',
        'theme' => 'array',
        'personnel' => 'array',
        'sponsors' => 'array',
        'field_config' => 'array',
        'meeting_info' => 'array',
        'type' => 'string',
        'platform' => 'string',
        'confirmation_template_id' => 'integer',
        'checkin_template_id' => 'integer',
        'invoice_template_id' => 'integer',
        'send_feedback_on_checkin' => 'boolean',
        'show_feedback_popup_on_success' => 'boolean',
        'feedback_required' => 'boolean',
        'recommended_event_ids' => 'array',
        'hybrid_auto_switch' => 'boolean',
        'reminder_template_id' => 'integer',
        'certificate_template_id' => 'integer',
        'feedback_template_id' => 'integer',
        'feedback_form_id' => 'integer',
        'inquiry_form_id' => 'integer',
        'daily_schedules' => 'array',
        'requires_account' => 'boolean',
        'youtube_recordings' => 'array',
        'limit_online' => 'boolean',
        'online_quota' => 'integer',
        'visibility' => 'string',
        'invitation_files' => 'array',
        'is_paid_event' => 'boolean',
        'certificate_config' => 'array',
        'show_quota' => 'boolean',
        'show_online_quota' => 'boolean',
    ];

    public function registrations()
    {
        return $this->hasMany(Registration::class);
    }

    protected function remainingQuota(): Attribute
    {
        return Attribute::make(
            get: fn() => $this->quota - $this->registrations()->where('attendance_type', 'offline')->where('payment_status', 'paid')->count(),
        );
    }

    protected function remainingOnlineQuota(): Attribute
    {
        return Attribute::make(
            get: fn() => $this->limit_online ? max(0, $this->online_quota - $this->registrations()->where('attendance_type', 'online')->where('payment_status', 'paid')->count()) : 999999,
        );
    }

    public function isSoldOut(): bool
    {
        if ($this->type === 'online') {
            return $this->limit_online && $this->remaining_online_quota <= 0;
        }

        if ($this->type === 'offline') {
            return $this->quota > 0 && $this->remaining_quota <= 0;
        }

        if ($this->type === 'hybrid') {
            $offlineFull = $this->quota > 0 && $this->remaining_quota <= 0;
            $onlineFull = $this->limit_online && $this->remaining_online_quota <= 0;
            
            if (!$this->limit_online) {
                return false; 
            }
            
            return $offlineFull && $onlineFull;
        }

        return false;
    }

    public function inquiryForm()
    {
        return $this->belongsTo(InquiryForm::class);
    }

    public function registerMediaConversions(Media $media = null): void
    {
        $this->addMediaConversion('card-banner')
            ->width(400)
            ->height(250)
            ->sharpen(10);

        $this->addMediaConversion('page-banner')
            ->width(1200)
            ->height(400)
            ->sharpen(10);
    }
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('default')
            ->useDisk('public')
            ->singleFile();

        $this->addMediaCollection('og_image')
            ->useDisk('public')
            ->singleFile();

        $this->addMediaCollection('gallery')
            ->useDisk('public');
    }

    public function feedbackForm()
    {
        return $this->belongsTo(FeedbackForm::class, 'feedback_form_id');
    }

    public function confirmationTemplate()
    {
        return $this->belongsTo(EventEmailTemplate::class, 'confirmation_template_id');
    }

    public function reminderTemplate()
    {
        return $this->belongsTo(EventEmailTemplate::class, 'reminder_template_id');
    }

    public function certificateTemplate()
    {
        return $this->belongsTo(EventEmailTemplate::class, 'certificate_template_id');
    }

    public function feedbackTemplate()
    {
        return $this->belongsTo(EventEmailTemplate::class, 'feedback_template_id');
    }

    public function feedbackSubmissions()
    {
        return $this->hasManyThrough(FeedbackSubmission::class, Registration::class);
    }

    public function broadcastTemplates()
    {
        return $this->hasMany(BroadcastTemplate::class);
    }

    public function emailTemplates()
    {
        return $this->hasMany(EventEmailTemplate::class);
    }

    public function checkinLogs()
    {
        return $this->hasManyThrough(CheckinLog::class, Registration::class);
    }

    // Jenis Tiket (Multi-tier)
    public function ticketTiers(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(TicketTier::class);
    }

    // Voucher khusus Event ini
    public function vouchers(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Voucher::class);
    }

    public function sessionGroups(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(EventSessionGroup::class)->orderBy('id', 'asc');
    }

    public function sessions(): \Illuminate\Database\Eloquent\Relations\HasManyThrough
    {
        return $this->hasManyThrough(EventSession::class, EventSessionGroup::class);
    }

    public function agendas(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(EventAgenda::class, 'event_agenda_event');
    }
}
