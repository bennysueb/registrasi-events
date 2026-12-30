<?php

namespace App\Livewire\Admin\MessageTemplate;

use App\Models\Event;
use App\Models\EventEmailTemplate;
use App\Models\MessageTemplateCategory;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

class Form extends Component
{
    use WithFileUploads;

    public Event $event;

    public ?int $templateId = null;
    public string $subject = '';
    public string $content = '';
    public string $whatsapp_content = '';

    #[Url]
    public string $category = 'transactional';
    public $banner;
    public ?string $existingBannerPath = null;
    public bool $isRawHtml = false;
    public string $type = 'both'; // 'email', 'whatsapp', 'both'

    public array $categoryOptions = [];

    public function mount(Event $event, $template = null)
    {
        $this->event = $event;
        $this->categoryOptions = MessageTemplateCategory::orderByRaw("CASE WHEN slug = 'others' THEN 1 ELSE 0 END ASC")
            ->orderBy('id', 'ASC')
            ->pluck('name', 'slug')
            ->toArray();
        // Capture category from URL if present (redundancy for #[Url])
        $queryCategory = request()->query('category');
        if ($queryCategory && in_array($queryCategory, ['transactional', 'auto_checkin', 'event_invoice'])) {
            $this->category = $queryCategory;
        }

        if ($template) {
            $model = EventEmailTemplate::findOrFail($template);

            // Security: Organizer can only edit their own templates and must belong to this event
            if (!auth()->user()->isSuperAdmin() && ($model->organizer_id !== auth()->user()->organizer_id || $model->event_id !== $event->id)) {
                abort(403);
            }

            $this->templateId          = $model->id;
            $this->subject             = $model->subject ?? '';
            $this->content             = $model->content ?? '';
            $this->whatsapp_content    = $model->whatsapp_content ?? '';
            $this->category            = $model->category ?? 'transactional';
            $this->existingBannerPath  = $model->banner_path;

            if ($this->content && $this->whatsapp_content) {
                $this->type = 'both';
            } elseif ($this->whatsapp_content) {
                $this->type = 'whatsapp';
            } else {
                $this->type = 'email';
            }
        }
    }

    public function save()
    {
        $this->validate([
            'subject'          => 'required|string|max:255',
            'content'          => 'nullable|string',
            'whatsapp_content' => 'nullable|string',
            'category'         => 'required|in:' . implode(',', array_keys($this->categoryOptions)),
            'banner'           => 'nullable|image|max:2048',
        ], [
            'subject.required'  => 'Template name / subject is required.',
            'category.required' => 'Please select a category.',
            'category.in'       => 'Invalid category selected.',
        ]);

        $data = [
            'event_id'         => $this->event->id,
            'subject'          => $this->subject,
            'content'          => $this->content,
            'whatsapp_content' => $this->whatsapp_content,
            'category'         => $this->category,
        ];

        // Assign organizer_id for non-super-admin
        if (!auth()->user()->isSuperAdmin()) {
            $data['organizer_id'] = auth()->user()->organizer_id;
        }

        if ($this->banner) {
            if ($this->templateId && $this->existingBannerPath) {
                Storage::disk('public')->delete($this->existingBannerPath);
            }
            $data['banner_path'] = $this->banner->store('email-banners', 'public');
        }

        EventEmailTemplate::updateOrCreate(['id' => $this->templateId], $data);

        session()->flash('message', $this->templateId
            ? 'Template updated successfully.'
            : 'New template created successfully.'
        );

        return redirect()->route('admin.events.message-templates.index', $this->event);
    }

    public function render()
    {
        $customFormTags = [];
        if ($this->event && $this->event->inquiryForm && !empty($this->event->inquiryForm->fields)) {
            foreach ($this->event->inquiryForm->fields as $field) {
                $fieldName = $field['name'] ?? '';
                $fieldLabel = $field['label'] ?? $fieldName;
                if (is_array($fieldLabel)) {
                    $fieldLabel = $fieldLabel[app()->getLocale()] ?? $fieldLabel['id'] ?? $fieldLabel['en'] ?? $fieldName;
                }
                $customFormTags[] = [
                    'code' => '{' . $fieldName . '}',
                    'label' => $fieldLabel
                ];
            }
        }

        return view('livewire.admin.message-template.form', compact('customFormTags'))
            ->layout('layouts.app');
    }
}
