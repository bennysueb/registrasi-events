<?php

namespace App\Livewire\Admin\Organizer;

use App\Models\Organizer;
use App\Services\TenantService;
use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Storage;

class Branding extends Component
{
    use WithFileUploads;

    public ?Organizer $organizer = null;

    public $name;
    public $description;
    public $logo;
    public $favicon;
    public $primary_color;
    public $secondary_color;
    
    public $newLogo;
    public $newFavicon;
    public $fonnte_token;

    // Midtrans Keys
    public $midtrans_merchant_id;
    public $midtrans_client_key;
    public $midtrans_server_key;

    // SMTP Config
    public $mail_host;
    public $mail_port;
    public $mail_username;
    public $mail_password;
    public $mail_encryption;
    public $mail_from_address;
    public $mail_from_name;
    
    // Testing properties
    public $test_email;
    public $test_whatsapp;

    public $fonnteStatus = null;
    public $isCheckingFonnte = false;

    public function mount(TenantService $tenantService)
    {
        // Redirect Super Admin, as branding is specific to organizers
        if (auth()->user()->isSuperAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        $this->organizer = $tenantService->getOrganizer();

        if (!$this->organizer) {
            return redirect()->route('admin.dashboard')->with('error', 'Organizer context not found.');
        }

        $this->name = $this->organizer->name;
        $this->description = $this->organizer->description;
        $this->primary_color = $this->organizer->primary_color ?? '#3b82f6';
        $this->secondary_color = $this->organizer->secondary_color ?? '#1e293b';
        $this->logo = $this->organizer->logo_path;
        $this->favicon = $this->organizer->favicon_path;

        // Load Fonnte (Isolated)
        $this->fonnte_token = \App\Models\Setting::withoutGlobalScopes()->where('organizer_id', $this->organizer->id)->where('key', 'fonnte_token')->first()?->value;

        if ($this->fonnte_token) {
            $this->checkFonnteStatus();
        }

        // Load Midtrans
        $this->midtrans_merchant_id = \App\Models\Setting::withoutGlobalScopes()->where('organizer_id', $this->organizer->id)->where('key', 'midtrans_merchant_id')->first()?->value;
        $this->midtrans_client_key = \App\Models\Setting::withoutGlobalScopes()->where('organizer_id', $this->organizer->id)->where('key', 'midtrans_client_key')->first()?->value;
        $this->midtrans_server_key = \App\Models\Setting::withoutGlobalScopes()->where('organizer_id', $this->organizer->id)->where('key', 'midtrans_server_key')->first()?->value;

        // Load SMTP
        $this->mail_host = \App\Models\Setting::withoutGlobalScopes()->where('organizer_id', $this->organizer->id)->where('key', 'mail_host')->first()?->value;
        $this->mail_port = \App\Models\Setting::withoutGlobalScopes()->where('organizer_id', $this->organizer->id)->where('key', 'mail_port')->first()?->value;
        $this->mail_username = \App\Models\Setting::withoutGlobalScopes()->where('organizer_id', $this->organizer->id)->where('key', 'mail_username')->first()?->value;
        $this->mail_password = \App\Models\Setting::withoutGlobalScopes()->where('organizer_id', $this->organizer->id)->where('key', 'mail_password')->first()?->value;
        $this->mail_encryption = \App\Models\Setting::withoutGlobalScopes()->where('organizer_id', $this->organizer->id)->where('key', 'mail_encryption')->first()?->value;
        $this->mail_from_address = \App\Models\Setting::withoutGlobalScopes()->where('organizer_id', $this->organizer->id)->where('key', 'mail_from_address')->first()?->value;
        $this->mail_from_name = \App\Models\Setting::withoutGlobalScopes()->where('organizer_id', $this->organizer->id)->where('key', 'mail_from_name')->first()?->value;
    }

    public function save()
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'primary_color' => 'required|string|max:7',
            'secondary_color' => 'required|string|max:7',
            'newLogo' => 'nullable|image|max:2048',
            'newFavicon' => 'nullable|image|max:1024',
            'fonnte_token' => 'nullable|string|max:255',
            'midtrans_merchant_id' => 'nullable|string|max:255',
            'midtrans_client_key' => 'nullable|string|max:255',
            'midtrans_server_key' => 'nullable|string|max:255',
            'mail_host' => 'nullable|string|max:255',
            'mail_port' => 'nullable|numeric',
            'mail_username' => 'nullable|string|max:255',
            'mail_password' => 'nullable|string|max:255',
            'mail_encryption' => 'nullable|string|max:10',
            'mail_from_address' => 'nullable|email|max:255',
            'mail_from_name' => 'nullable|string|max:255',
        ]);

        $data = [
            'name' => $this->name,
            'description' => $this->description,
            'primary_color' => $this->primary_color,
            'secondary_color' => $this->secondary_color,
        ];

        if ($this->newLogo) {
            if ($this->organizer->logo_path) {
                Storage::disk('public')->delete($this->organizer->logo_path);
            }
            $data['logo_path'] = $this->newLogo->store('organizers/logos', 'public');
        }

        if ($this->newFavicon) {
            if ($this->organizer->favicon_path) {
                Storage::disk('public')->delete($this->organizer->favicon_path);
            }
            $data['favicon_path'] = $this->newFavicon->store('organizers/favicons', 'public');
        }

        $this->organizer->update($data);
        $this->organizer->refresh(); // Refresh to get latest paths

        // Simpan Bulk Settings
        $settings = [
            'fonnte_token' => $this->fonnte_token,
            'midtrans_merchant_id' => $this->midtrans_merchant_id,
            'midtrans_client_key' => $this->midtrans_client_key,
            'midtrans_server_key' => $this->midtrans_server_key,
            'mail_host' => $this->mail_host,
            'mail_port' => $this->mail_port,
            'mail_username' => $this->mail_username,
            'mail_password' => $this->mail_password,
            'mail_encryption' => $this->mail_encryption,
            'mail_from_address' => $this->mail_from_address,
            'mail_from_name' => $this->mail_from_name,
        ];

        foreach ($settings as $key => $value) {
            \App\Models\Setting::withoutGlobalScopes()->updateOrCreate(
                ['key' => $key, 'organizer_id' => $this->organizer->id],
                ['value' => $value]
            );
        }

        $this->logo = $this->organizer->logo_path;
        $this->favicon = $this->organizer->favicon_path;
        $this->newLogo = null;
        $this->newFavicon = null;

        session()->flash('notify', 'Branding updated successfully!');
        $this->dispatch('notify', 'Branding updated successfully!');
    }

    public function sendTestWhatsApp()
    {
        $this->validate([
            'test_whatsapp' => 'required',
            'fonnte_token' => 'required',
        ], [
            'test_whatsapp.required' => 'Nomor WhatsApp tujuan wajib diisi.',
            'fonnte_token.required' => 'Token Fonnte wajib diisi (dan simpan dulu) sebelum testing.',
        ]);

        try {
            $service = new \App\Services\WhatsAppService($this->organizer->id);
            
            // Override token dengan yang ada di form (untuk keperluan testing sebelum simpan)
            if ($this->fonnte_token) {
                // Gunakan Reflection atau tambahkan method di service jika perlu, 
                // tapi karena kita ingin test yang ada di form:
                $testToken = $this->fonnte_token;
            } else {
                $testToken = config('fonnte.token');
            }

            $maskedToken = $testToken ? (substr($testToken, 0, 5) . '...' . substr($testToken, -5)) : 'NOT SET';
            $message = "Halo! 🌟\n\nIni adalah pesan percobaan dari Dashboard Branding *{$this->name}*.\n\n" .
                       "--- DIAGNOSTIC INFO ---\n" .
                       "Status: " . ($this->fonnte_token ? "Custom Organizer Token" : "System Default Fallback") . "\n" .
                       "Token: {$maskedToken}\n" .
                       "Target: {$this->test_whatsapp}\n" .
                       "Timestamp: " . now()->toDateTimeString() . "\n" .
                       "------------------------\n\n" .
                       "Jika Anda menerima pesan ini, berarti konfigurasi WhatsApp Anda sudah AKTIF dan BENAR.\n\nSelamat berpesta! 🚀";
            
            // Kita perlu cara untuk mengirim dengan token spesifik tanpa simpan ke DB
            // Karena WhatsAppService mengambil dari DB, kita buat manual request atau modifikasi service
            // Untuk simple-nya, kita gunakan Http langsung di sini agar bisa test token "on-the-fly"
            $response = \Illuminate\Support\Facades\Http::withHeaders([
                'Authorization' => $testToken,
            ])->asForm()->post(config('fonnte.base_url') . '/send', [
                'target' => $service->formatPhoneNumber($this->test_whatsapp),
                'message' => $message,
                'delay' => '2',
                'countryCode' => '62',
            ])->json();

            if ($response && ($response['status'] ?? false)) {
                $this->dispatch('notify', 'Test WhatsApp sent successfully!');
            } else {
                throw new \Exception($response['detail'] ?? 'Unknown Error from Fonnte');
            }
        } catch (\Exception $e) {
            $this->dispatch('notify', 'Error: ' . $e->getMessage());
        }
    }

    public function sendTestEmail()
    {
        $this->validate([
            'test_email' => 'required|email',
        ], [
            'test_email.required' => 'Email tujuan wajib diisi.',
        ]);

        try {
            // 1. Bersihkan instansi mailer
            \Illuminate\Support\Facades\Mail::purge('smtp');

            // 2. Set konfigurasi secara runtime
            $newConfig = [
                'transport' => 'smtp',
                'host' => $this->mail_host ?: config('mail.mailers.smtp.host'),
                'port' => $this->mail_port ?: config('mail.mailers.smtp.port'),
                'encryption' => $this->mail_encryption ?: config('mail.mailers.smtp.encryption'),
                'username' => $this->mail_username ?: config('mail.mailers.smtp.username'),
                'password' => $this->mail_password ?: config('mail.mailers.smtp.password'),
                'timeout' => 30,
                'stream' => [
                    'ssl' => [
                        'allow_self_signed' => true,
                        'verify_peer' => false,
                        'verify_peer_name' => false,
                    ],
                ],
            ];

            config(['mail.mailers.smtp' => array_merge(config('mail.mailers.smtp'), $newConfig)]);
            config(['mail.from.address' => $this->mail_from_address ?: $this->mail_username]);
            config(['mail.from.name' => $this->mail_from_name ?: $this->organizer->name]);

            // 3. Paksa refresh mailer manager
            \Illuminate\Support\Facades\Mail::purge('smtp');

            // 4. Prepare Body with Diagnostic Info
            $body = "Hi! This is a test email for ORGANIZER Branding: " . $this->organizer->name . "\n\n" .
                    "--- SMTP DIAGNOSTIC INFO ---\n" .
                    "Host: " . ($this->mail_host ?: config('mail.mailers.smtp.host')) . "\n" .
                    "Port: " . ($this->mail_port ?: config('mail.mailers.smtp.port')) . "\n" .
                    "User: " . ($this->mail_username ?: config('mail.mailers.smtp.username')) . "\n" .
                    "Encryption: " . ($this->mail_encryption ?: config('mail.mailers.smtp.encryption') ?: 'none') . "\n" .
                    "From Address: " . ($this->mail_from_address ?: $this->mail_username ?: config('mail.from.address')) . "\n" .
                    "Timestamp: " . now()->toDateTimeString() . "\n" .
                    "----------------------------\n\n" .
                    "If you receive this, your SMTP configuration is correct. 🚀";

            // Kirim email pengetesan dengan Mail::raw
            \Illuminate\Support\Facades\Mail::raw($body, function ($message) {
                $message->to($this->test_email)->subject('Branding SMTP Verification');
            });

            $this->dispatch('notify', 'Test Email sent successfully! Check your inbox.');
        } catch (\Exception $e) {
            $this->dispatch('notify', 'SMTP Error: ' . $e->getMessage());
        }
    }

    public function checkFonnteStatus()
    {
        $this->isCheckingFonnte = true;
        
        try {
            $service = new \App\Services\WhatsAppService($this->organizer->id);
            $this->fonnteStatus = $service->getDeviceStatus();
        } catch (\Exception $e) {
            $this->fonnteStatus = [
                'connected' => false,
                'status_text' => 'Error: ' . $e->getMessage()
            ];
        }
        
        $this->isCheckingFonnte = false;
    }

    public function render()
    {
        return view('livewire.admin.organizer.branding')->layout('layouts.app');
    }
}
