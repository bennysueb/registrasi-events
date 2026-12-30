@php
    $settings = \App\Models\Setting::withoutGlobalScopes()
        ->whereNull('organizer_id')
        ->whereIn('key', ['app_logo', 'app_name', 'contact_email', 'footer_whatsapp', 'app_favicon'])
        ->get()
        ->keyBy('key');

    $logo = $settings['app_logo']->value ?? null;
    $appName = $settings['app_name']->value ?? 'Registrasi Events';
    $email = $settings['contact_email']->value ?? null;
    $whatsapp = $settings['footer_whatsapp']->value ?? null;
    $favicon = $settings['app_favicon']->value ?? null;

    // Bersihkan nomor whatsapp dari karakter non-numerik untuk link wa.me
    $cleanWhatsapp = $whatsapp ? preg_replace('/[^0-9]/', '', $whatsapp) : null;
    // Jika wa diawali 0, ganti dengan 62
    if ($cleanWhatsapp && str_starts_with($cleanWhatsapp, '0')) {
        $cleanWhatsapp = '62' . substr($cleanWhatsapp, 1);
    }
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maintenance Mode - {{ $appName }}</title>
    
    @if($favicon)
        <link rel="icon" type="image/png" href="{{ asset('storage/' . $favicon) }}">
    @endif

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
    
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Outfit', 'sans-serif'],
                        poppins: ['Poppins', 'sans-serif'],
                    },
                    colors: {
                        'primary': '#322365',
                        'accent': '#725BC2',
                        'soft-bg': '#FFF9F9',
                    }
                }
            }
        }
    </script>

    <style>
        body {
            font-family: 'Outfit', sans-serif;
            background-color: #FFF9F9;
        }
        .glow-pulse {
            box-shadow: 0 0 20px rgba(114, 91, 194, 0.15);
            animation: pulse-glow 2s infinite alternate;
        }
        @keyframes pulse-glow {
            0% {
                box-shadow: 0 0 10px rgba(114, 91, 194, 0.1);
                transform: scale(1);
            }
            100% {
                box-shadow: 0 0 25px rgba(114, 91, 194, 0.25);
                transform: scale(1.03);
            }
        }
    </style>
</head>
<body class="min-h-screen flex flex-col items-center justify-center p-6 text-[#322365] relative overflow-hidden">
    
    <!-- Background Accents (matching guest template look) -->
    <div class="absolute top-[-10%] left-[-10%] w-[450px] h-[450px] rounded-full bg-[#725BC2]/5 blur-[80px] pointer-events-none"></div>
    <div class="absolute bottom-[-10%] right-[-10%] w-[450px] h-[450px] rounded-full bg-[#322365]/5 blur-[80px] pointer-events-none"></div>

    <div class="w-full max-w-xl text-center relative z-10 space-y-8">
        
        <!-- Logo / App Name -->
        <div class="flex justify-center animate-fade-in-down">
            @if($logo)
                <img src="{{ asset('storage/' . $logo) }}" alt="{{ $appName }}" class="h-16 object-contain drop-shadow-sm">
            @else
                <h1 class="text-3xl font-extrabold uppercase tracking-wider text-primary">
                    {{ $appName }}
                </h1>
            @endif
        </div>

        <!-- Main Card -->
        <div class="bg-white border border-gray-100 rounded-[2.5rem] p-8 md:p-12 shadow-2xl shadow-[#322365]/5 space-y-8">
            
            <!-- Animated Icon -->
            <div class="flex justify-center">
                <div class="w-24 h-24 rounded-[2rem] bg-[#322365]/5 flex items-center justify-center border border-[#322365]/10 glow-pulse">
                    <i class="fas fa-tools text-primary text-4xl"></i>
                </div>
            </div>

            <!-- Content Header -->
            <div class="space-y-3">
                <span class="px-4 py-1.5 bg-[#322365]/5 text-primary text-[10px] font-black uppercase tracking-[0.2em] rounded-full border border-[#322365]/10 inline-block">
                    System Maintenance
                </span>
                <h2 class="text-2xl md:text-3xl font-black tracking-tight text-primary uppercase mt-2">
                    Kami Akan Segera <span class="text-accent">Kembali!</span>
                </h2>
            </div>

            <!-- Message -->
            <p class="text-gray-500 text-sm md:text-base font-medium leading-relaxed max-w-md mx-auto">
                {{ $message }}
            </p>

            <div class="h-px bg-gray-100 w-full my-6"></div>

            <!-- Support / Contact Section -->
            <div class="space-y-4">
                <p class="text-gray-400 text-[10px] font-bold uppercase tracking-widest">
                    Butuh Bantuan Mendesak?
                </p>
                <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
                    @if($cleanWhatsapp)
                        <a href="https://wa.me/{{ $cleanWhatsapp }}" target="_blank" class="w-full sm:w-auto px-8 py-4 bg-emerald-600 hover:bg-emerald-700 text-white rounded-2xl text-xs font-black uppercase tracking-wider transition-all flex items-center justify-center gap-3 active:scale-95 shadow-lg shadow-emerald-600/10 leading-none">
                            <i class="fab fa-whatsapp text-sm"></i> WhatsApp Support
                        </a>
                    @endif

                    @if($email)
                        <a href="mailto:{{ $email }}" class="w-full sm:w-auto px-8 py-4 bg-primary hover:bg-[#251a4b] text-white rounded-2xl text-xs font-black uppercase tracking-wider transition-all flex items-center justify-center gap-3 active:scale-95 leading-none shadow-lg shadow-[#322365]/10">
                            <i class="far fa-envelope text-sm"></i> Email Support
                        </a>
                    @endif
                </div>
            </div>

        </div>

        <!-- Footer Note -->
        <p class="text-gray-400 text-[9px] font-semibold uppercase tracking-widest">
            &copy; {{ date('Y') }} {{ $appName }}. All rights reserved.
        </p>

    </div>

</body>
</html>
