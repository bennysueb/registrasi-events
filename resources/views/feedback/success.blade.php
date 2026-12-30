<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback Submitted | {{ $event->name }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
    <style>
        body { font-family: 'Outfit', sans-serif; }
        .glass-card {
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(25px);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        .animate-fade-in { animation: fadeIn 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body class="bg-[#100b26] min-h-screen flex items-center justify-center p-6 relative overflow-hidden">
    
    <!-- Background Decor -->
    <div class="fixed top-0 left-0 w-full h-full overflow-hidden pointer-events-none -z-10">
        <div class="absolute top-[-10%] right-[-10%] w-[50%] h-[50%] bg-emerald-600/15 rounded-full blur-[140px]"></div>
        <div class="absolute bottom-[-10%] left-[-10%] w-[50%] h-[50%] bg-indigo-600/15 rounded-full blur-[140px]"></div>
    </div>

    <div class="max-w-md w-full glass-card rounded-[2.5rem] p-12 text-center shadow-2xl border border-white/10 animate-fade-in">
        <div class="w-20 h-20 bg-emerald-50 text-emerald-500 rounded-[2rem] flex items-center justify-center mx-auto mb-8 shadow-inner">
            <i class="fas fa-check-circle text-4xl animate-bounce"></i>
        </div>
        <h1 class="text-3xl font-black text-[#100b26] uppercase tracking-tighter mb-4">Thank You!</h1>
        <p class="text-xs text-gray-500 font-bold uppercase tracking-widest leading-relaxed mb-10 px-4">{{ $message }}</p>
        
        <div class="space-y-4">
            <a href="{{ route('events.show', $event->slug) }}" class="inline-flex items-center justify-center w-full py-5 bg-emerald-600 text-white rounded-2xl text-[10px] font-black uppercase tracking-[0.2em] hover:bg-emerald-700 transition-all shadow-xl shadow-emerald-100 active:scale-95">
                <i class="fas fa-calendar-alt mr-2"></i> Back to Event Page
            </a>
            <a href="{{ route('home') }}" class="inline-flex items-center justify-center w-full py-5 bg-gray-50 text-gray-400 rounded-2xl text-[10px] font-black uppercase tracking-[0.2em] hover:bg-gray-100 transition-all active:scale-95">
                 Return to Home
            </a>
        </div>
    </div>

</body>
</html>
