<?php

namespace App\Livewire\Admin\Broadcast;

use App\Models\EventEmailTemplate;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

class TemplateForm extends Component
{
    use WithFileUploads;

    public $templateId;
    public $subject;
    public $content;
    public $category = 'broadcast';
    public $banner;
    public $existingBannerPath;
    public $whatsapp_content = '';

    // Validasi dipindahkan ke save() untuk konsistensi dan keamanan state

    public function mount($template = null)
    {
        if ($template) {
            $templateModel = EventEmailTemplate::findOrFail($template);
            $this->templateId = $templateModel->id;
            $this->subject = $templateModel->subject;
            $this->content = $templateModel->content;
            $this->whatsapp_content = $templateModel->whatsapp_content;
            $this->category = $templateModel->category ?? 'broadcast';
            $this->existingBannerPath = $templateModel->banner_path;
        }
    }

    public function save()
    {
        $this->validate([
            'subject' => 'required|string|max:255',
            'content' => 'required|string',
            'whatsapp_content' => 'nullable|string',
            'category' => 'required|in:broadcast,transactional,auto_checkin,event_cancellation',
            'banner' => 'nullable|image|max:2048',
        ]);

        $data = [
            'event_id' => null, // Global Template
            'subject' => $this->subject,
            'content' => $this->content,
            'whatsapp_content' => $this->whatsapp_content,
            'category' => $this->category,
        ];

        if ($this->banner) {
            if ($this->templateId && $this->existingBannerPath) {
                Storage::disk('public')->delete($this->existingBannerPath);
            }
            $data['banner_path'] = $this->banner->store('email-banners', 'public');
        }

        EventEmailTemplate::updateOrCreate(['id' => $this->templateId], $data);

        session()->flash('message', 'Template broadcast berhasil disimpan.');
        return redirect()->route('admin.global-broadcast');
    }

    public function render()
    {
        return view('livewire.admin.broadcast.template-form')->layout('layouts.app');
    }
}
