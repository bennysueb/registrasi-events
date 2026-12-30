<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Konfirmasi Kehadiran - {{ $event->name }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    
    @php
        $tenantService = app(\App\Services\TenantService::class);
        $organizer = $tenantService->getOrganizer();

        if (!$organizer && isset($event) && $event instanceof \App\Models\Event) {
            $organizer = $event->organizer;
        }

        $primaryColor = $organizer->primary_color ?? '#322365';
        $secondaryColor = $organizer->secondary_color ?? '#725BC2';
    @endphp

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles

    <style>
        :root {
            --primary-color: {{ $primaryColor }};
            --secondary-color: {{ $secondaryColor }};
            --accent-color: #c2b3f8ff;
            --soft-bg: #e9e4ffff;
        }
        body {
            background-color: #1a1235;
            background-image: radial-gradient(circle at 10% 20%, rgba(99, 102, 241, 0.15) 0%, transparent 40%),
                              radial-gradient(circle at 90% 80%, rgba(20, 184, 166, 0.1) 0%, transparent 40%);
            background-attachment: fixed;
        }
    </style>
</head>
<body class="min-h-screen flex flex-col antialiased" x-data="{ 
    showOnlinePrompt: false,
    loading: false,
    hasOnlineSwitch: {{ ($event->type === 'hybrid' && ($event->field_config['switch_to_online_on_unable'] ?? false) && ($registration->attendance_type === 'offline')) ? 'true' : 'false' }},
    submitStatus(status) {
        if (status === 'unable' && this.hasOnlineSwitch) {
            this.showOnlinePrompt = true;
            return;
        }
        this.submitForm(status, false);
    },
    submitForm(status, switchToOnline) {
        this.loading = true;
        document.getElementById('status-input').value = status;
        document.getElementById('switch-to-online-input').value = switchToOnline ? '1' : '0';
        document.getElementById('reconfirm-form').submit();
    }
}">
    <!-- Navigation Bar -->
    <livewire:layout.navigation />

    <!-- Loading Overlay -->
    <div x-show="loading" class="fixed inset-0 z-[100] flex flex-col items-center justify-center bg-black/80 backdrop-blur-md" style="display: none;" x-transition>
        <div class="flex flex-col items-center space-y-4">
            <div class="w-16 h-16 border-4 border-teal-500/20 border-t-teal-500 rounded-full animate-spin"></div>
            <p class="text-white text-xs font-black uppercase tracking-[0.2em] animate-pulse">
                {{ app()->getLocale() === 'id' ? 'Memproses...' : 'Processing...' }}
            </p>
        </div>
    </div>

    <!-- Centered Card Container -->
    <div class="flex-1 flex items-center justify-center p-6 mt-20 md:mt-24">
        <div class="w-full max-w-lg bg-[#251b4b]/80 backdrop-blur-xl rounded-[2.5rem] border border-white/5 shadow-2xl p-8 md:p-12 relative overflow-hidden transition-all duration-300">
            <!-- Background light blur -->
            <div class="absolute -top-24 -left-24 w-48 h-48 bg-indigo-500/10 rounded-full blur-3xl"></div>
        <div class="absolute -bottom-24 -right-24 w-48 h-48 bg-teal-500/10 rounded-full blur-3xl"></div>

        <div class="relative z-10">
            <!-- Header/Logo/Icon -->
            <div class="text-center mb-8">
                <div class="w-20 h-20 bg-gradient-to-br from-indigo-500 to-teal-500 rounded-3xl flex items-center justify-center text-white text-3xl shadow-lg mx-auto mb-6 transform hover:rotate-6 transition-transform duration-300">
                    <i class="fa-solid fa-calendar-check"></i>
                </div>
                <h3 class="text-[10px] font-black text-teal-400 uppercase tracking-[0.2em] mb-2">Re-Confirmation System</h3>
                <h1 class="text-2xl md:text-3xl font-[900] text-white tracking-tight leading-tight">
                    {{ app()->getLocale() === 'id' ? 'Konfirmasi Kehadiran' : 'Attendance Re-Confirmation' }}
                </h1>
            </div>

            <!-- Event & Attendee Info Card -->
            <div class="bg-white/5 rounded-3xl border border-white/5 p-6 mb-8 text-white space-y-4">
                <div>
                    <span class="text-[9px] font-bold text-white/40 uppercase tracking-wider block mb-1">
                        {{ app()->getLocale() === 'id' ? 'Acara' : 'Event' }}
                    </span>
                    <h2 class="text-lg font-bold text-teal-300">{{ $event->name }}</h2>
                </div>
                
                <div class="pt-2 border-t border-white/5">
                    <div>
                        <span class="text-[9px] font-bold text-white/40 uppercase tracking-wider block mb-1">
                            {{ app()->getLocale() === 'id' ? 'Tanggal' : 'Date' }}
                        </span>
                        <p class="text-sm font-semibold text-white/90"><i class="fa-solid fa-calendar text-[11px] text-teal-400 mr-1.5"></i> {{ \Carbon\Carbon::parse($event->start_date)->translatedFormat('d M Y') }}</p>
                    </div>
                </div>

                <div class="pt-4 border-t border-white/5">
                    <span class="text-[9px] font-bold text-white/40 uppercase tracking-wider block mb-1">
                        {{ app()->getLocale() === 'id' ? 'Nama Pendaftar' : 'Registrant Name' }}
                    </span>
                    <p class="text-base font-bold text-white"><i class="fa-solid fa-user text-[12px] text-indigo-400 mr-2"></i> {{ $registration->name }}</p>
                </div>
            </div>

            @if(session('success') || $registration->reconfirmation_status !== 'unconfirmed')
                <!-- Success State -->
                <div class="text-center space-y-6">
                    <div class="w-16 h-16 {{ $registration->reconfirmation_status === 'attending' ? 'bg-emerald-500/10 text-emerald-400' : 'bg-red-500/10 text-red-400' }} rounded-full flex items-center justify-center text-2xl mx-auto border {{ $registration->reconfirmation_status === 'attending' ? 'border-emerald-500/20' : 'border-red-500/20' }}">
                        @if($registration->reconfirmation_status === 'attending')
                            <i class="fa-solid fa-circle-check"></i>
                        @else
                            <i class="fa-solid fa-circle-xmark"></i>
                        @endif
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-white">
                            {{ app()->getLocale() === 'id' ? 'Terima Kasih!' : 'Thank You!' }}
                        </h2>
                        <p class="text-sm text-white/60 mt-2">
                            {{ app()->getLocale() === 'id' ? 'Status kehadiran Anda telah berhasil dicatat sebagai:' : 'Your attendance status has been successfully recorded as:' }}
                            <span class="block mt-2 text-base font-black uppercase tracking-wider {{ $registration->reconfirmation_status === 'attending' ? 'text-emerald-400' : 'text-red-400' }}">
                                {{ $registration->reconfirmation_status === 'attending' ? (app()->getLocale() === 'id' ? 'Hadir' : 'Attending') : (app()->getLocale() === 'id' ? 'Berhalangan Hadir' : 'Unable to Attend') }}
                            </span>
                        </p>
                    </div>
                    @if($registration->reconfirmation_status === 'attending')
                        <div class="pt-4">
                            <a href="{{ route('tickets.qrcode', $registration->uuid) }}" class="inline-flex items-center gap-2 px-6 py-3.5 bg-indigo-600 hover:bg-indigo-50 text-white hover:text-indigo-900 font-bold text-xs uppercase tracking-widest rounded-2xl transition-all shadow-lg hover:shadow-indigo-500/10">
                                <i class="fa-solid fa-ticket"></i> {{ app()->getLocale() === 'id' ? 'Siapkan E-Tiket Anda' : 'Prepare Your E-Ticket' }}
                            </a>
                        </div>
                    @endif
                </div>
            @else
                <!-- Form State -->
                <form id="reconfirm-form" action="{{ route('registration.reconfirm.store', $registration->uuid) }}" method="POST" class="space-y-6">
                    @csrf
                    <input type="hidden" name="status" id="status-input">
                    <input type="hidden" name="switch_to_online" id="switch-to-online-input" value="0">

                    <p class="text-sm text-center text-white/70 mb-6">
                        {{ app()->getLocale() === 'id' ? 'Mohon konfirmasikan kembali apakah Anda dapat menghadiri acara ini dengan memilih salah satu opsi di bawah:' : 'Please re-confirm whether you can attend this event by choosing one of the options below:' }}
                    </p>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Opsi Hadir -->
                        <button type="button" @click="submitStatus('attending')" class="flex flex-col items-center justify-center p-6 bg-emerald-500/5 hover:bg-emerald-500/10 border border-emerald-500/20 hover:border-emerald-500 rounded-3xl text-white transition-all duration-300 group hover:-translate-y-1">
                            <div class="w-12 h-12 bg-emerald-500/10 text-emerald-400 rounded-2xl flex items-center justify-center text-xl mb-4 group-hover:scale-110 transition-transform">
                                <i class="fa-solid fa-check"></i>
                            </div>
                            <span class="text-sm font-bold">{{ app()->getLocale() === 'id' ? 'Saya Hadir' : 'I will Attend' }}</span>
                            <span class="text-[9px] text-white/40 uppercase tracking-widest mt-1">Confirmed</span>
                        </button>

                        <!-- Opsi Berhalangan -->
                        <button type="button" @click="submitStatus('unable')" class="flex flex-col items-center justify-center p-6 bg-red-500/5 hover:bg-red-500/10 border border-red-500/20 hover:border-red-500 rounded-3xl text-white transition-all duration-300 group hover:-translate-y-1">
                            <div class="w-12 h-12 bg-red-500/10 text-red-400 rounded-2xl flex items-center justify-center text-xl mb-4 group-hover:scale-110 transition-transform">
                                <i class="fa-solid fa-xmark"></i>
                            </div>
                            <span class="text-sm font-bold">{{ app()->getLocale() === 'id' ? 'Berhalangan' : 'Unable to Attend' }}</span>
                            <span class="text-[9px] text-white/40 uppercase tracking-widest mt-1">Unable to Attend</span>
                        </button>
                    </div>
                </form>
            @endif

            <div class="text-center mt-12 pt-6 border-t border-white/5">
                <p class="text-[10px] text-white/30 uppercase tracking-widest font-semibold">&copy; {{ date('Y') }} {{ $event->organizer->name ?? config('app.name') }}. All rights reserved.</p>
            </div>
        </div>
        <!-- Online Switch Prompt Modal -->
        <div x-show="showOnlinePrompt" class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm" style="display: none;" x-transition>
            <div class="bg-[#251b4b] border border-white/10 rounded-[2.5rem] p-8 max-w-sm w-full text-center space-y-6 shadow-2xl relative">
                <div class="w-16 h-16 bg-indigo-500/10 text-indigo-400 rounded-2xl flex items-center justify-center text-2xl mx-auto border border-indigo-500/20">
                    <i class="fa-solid fa-globe animate-pulse"></i>
                </div>
                <div>
                    <h3 class="text-lg font-black text-white">
                        {{ app()->getLocale() === 'id' ? 'Ikuti Secara Online?' : 'Attend Online?' }}
                    </h3>
                    <p class="text-xs text-white/60 mt-2 leading-relaxed">
                        {{ app()->getLocale() === 'id' ? 'Anda terdaftar sebagai peserta Offline. Karena Anda berhalangan hadir secara fisik, apakah Anda bersedia mengalihkan kehadiran Anda untuk mengikuti acara secara Online?' : 'You are registered as an Offline attendee. Since you are unable to attend physically, would you like to switch your attendance to attend Online?' }}
                    </p>
                </div>
                <div class="flex flex-col gap-2 pt-2">
                    <button type="button" @click="submitForm('attending', true)" class="w-full py-3.5 bg-gradient-to-r from-indigo-500 to-teal-500 hover:from-indigo-600 hover:to-teal-600 text-white font-bold text-xs uppercase tracking-widest rounded-xl transition-all shadow-lg">
                        {{ app()->getLocale() === 'id' ? 'Ya, Ikuti Secara Online' : 'Yes, Attend Online' }}
                    </button>
                    <button type="button" @click="submitForm('unable', false)" class="w-full py-3.5 bg-white/5 hover:bg-white/10 text-white/70 font-bold text-xs uppercase tracking-widest rounded-xl transition-all border border-white/10">
                        {{ app()->getLocale() === 'id' ? 'Tidak, Tetap Berhalangan' : 'No, I am still unable' }}
                    </button>
                    <button type="button" @click="showOnlinePrompt = false" class="w-full py-2 text-[10px] text-white/40 uppercase tracking-widest hover:text-white/60 font-semibold transition-colors mt-2">
                        {{ app()->getLocale() === 'id' ? 'Kembali / Cancel' : 'Go Back / Cancel' }}
                    </button>
                </div>
            </div>
        </div>
    </div>
    @livewireScripts
</body>
</html>
