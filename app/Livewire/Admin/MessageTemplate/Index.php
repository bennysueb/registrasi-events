<?php

namespace App\Livewire\Admin\MessageTemplate;

use App\Models\Event;
use App\Models\EventEmailTemplate;
use App\Models\MessageTemplateCategory;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\On;

class Index extends Component
{
    use WithPagination;

    public Event $event;
    public string $search = '';
    public string $filterCategory = '';
    public bool $showTestModal = false;
    public ?int $testingTemplateId = null;
    public string $testPhone = '';
    public string $testEmail = '';
    public string $testMode = 'physical'; // physical or virtual
    public bool $showDeleteModal = false;
    public ?int $deletingTemplateId = null;

    public function mount(Event $event)
    {
        $this->event = $event;
    }

    public function openTestModal($id)
    {
        $this->testingTemplateId = $id;
        $this->testPhone = auth()->user()->phone ?? '';
        $this->testEmail = auth()->user()->email ?? '';
        $this->showTestModal = true;
    }

    public function sendTest(\App\Services\MessageParserService $parser, \App\Services\WhatsAppService $waService)
    {
        $this->validate([
            'testPhone' => 'required',
            'testEmail' => 'required|email',
        ]);

        $template = EventEmailTemplate::find($this->testingTemplateId);
        if (!$template) return;

        $targetAttendance = ($this->testMode === 'physical') ? 'offline' : 'online';

        // 1. Ambil data pendaftaran asli yang sesuai dengan attendance_type yang dipilih agar link dan sesi berfungsi
        $realRegistration = \App\Models\Registration::where('event_id', $this->event->id)
            ->where('attendance_type', $targetAttendance)
            ->with(['sessions', 'ticketTier', 'event.organizer'])
            ->latest()
            ->first() ?? \App\Models\Registration::where('event_id', $this->event->id)
            ->with(['sessions', 'ticketTier', 'event.organizer'])
            ->latest()
            ->first();

        if ($realRegistration) {
            $registration = clone $realRegistration;
            // Tetap gunakan email/phone pengetesan dan set tipe kehadiran sesuai simulasi
            $registration->email = $this->testEmail;
            $registration->phone_number = $this->testPhone;
            $registration->attendance_type = $targetAttendance;
        } else {
            // Fallback ke dummy jika database benar-benar kosong
            $registration = new \App\Models\Registration([
                'name' => auth()->user()->name ?? 'Demo User',
                'email' => $this->testEmail,
                'phone_number' => $this->testPhone,
                'attendance_type' => $targetAttendance,
                'total_price' => 150000,
            ]);
            $registration->id = rand(999, 9999);
            $registration->uuid = (string) \Illuminate\Support\Str::uuid();
        }

        // Set relasi event ke event yang sedang aktif agar data link rekonfirmasi dan detail event sesuai
        $registration->setRelation('event', $this->event);

        // 2. Parse Content & Subject
        $parsedSubject = $parser->parse($template->subject ?? '', $registration, $template, false);
        $parsedWA = $parser->parse($template->whatsapp_content ?? '', $registration, $template, false);
        $parsedEmail = $parser->parse($template->content ?? '', $registration, $template, true);

        try {
            // 3. Send Test WhatsApp
            if ($template->whatsapp_content) {
                $waService->sendMessage($this->testPhone, $parsedWA);
            }

            // 4. Send Test Email
            if ($template->content) {
                $fromAddress = config('mail.from.address');
                $fromName = config('mail.from.name') ?: $this->event->name;
                $organizer = $this->event->organizer;
                if ($organizer && $organizer->email) {
                    $fromAddress = $organizer->email;
                    $fromName = $organizer->name;
                }

                \Illuminate\Support\Facades\Mail::html($parsedEmail, function ($message) use ($parsedSubject, $fromAddress, $fromName) {
                    $message->to($this->testEmail)
                            ->subject('[TEST] ' . $parsedSubject);
                    if ($fromAddress) {
                        $message->from($fromAddress, $fromName);
                    }
                });
            }

            $this->dispatch('swal', [
                'icon' => 'success',
                'title' => 'Test Sent!',
                'text' => 'The test message has been dispatched to ' . $this->testPhone . ' and ' . $this->testEmail,
            ]);

            $this->showTestModal = false;
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Send Test Template Failed: ' . $e->getMessage(), [
                'exception' => $e,
                'template_id' => $this->testingTemplateId,
                'email' => $this->testEmail,
                'phone' => $this->testPhone
            ]);

            $this->dispatch('swal', [
                'icon' => 'error',
                'title' => 'Test Failed!',
                'text' => $e->getMessage(),
            ]);
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterCategory(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $templates = EventEmailTemplate::query()
            ->where('event_id', $this->event->id)
            ->when($this->search, fn($q) =>
                $q->where('subject', 'like', '%' . $this->search . '%')
            )
            ->when($this->filterCategory, fn($q) =>
                $q->where('category', $this->filterCategory)
            )
            ->latest()
            ->paginate(12);

        $categories = MessageTemplateCategory::orderByRaw("CASE WHEN slug = 'others' THEN 1 ELSE 0 END ASC")
            ->orderBy('id', 'ASC')
            ->get();

        return view('livewire.admin.message-template.index', compact('templates', 'categories'))
            ->layout('layouts.app');
    }

    public function confirmDelete($id)
    {
        $this->deletingTemplateId = $id;
        $this->showDeleteModal = true;
    }

    public function delete()
    {
        if ($this->deletingTemplateId) {
            $template = EventEmailTemplate::where('event_id', $this->event->id)->find($this->deletingTemplateId);
            if ($template) {
                $template->delete();
                $this->dispatch('swal', [
                    'icon' => 'success',
                    'title' => 'Template Deleted!',
                    'text' => 'The message template has been successfully obliterated.',
                ]);
            }
            $this->showDeleteModal = false;
            $this->deletingTemplateId = null;
        }
    }

    #[On('delete-template')]
    public function destroy($templateId)
    {
        $template = EventEmailTemplate::where('event_id', $this->event->id)->find($templateId);

        if (!$template) {
            $this->dispatch('delete-failed', message: 'Template not found.');
            return;
        }

        $template->delete();
        $this->dispatch('template-deleted', message: 'Template deleted successfully.');
    }
}
