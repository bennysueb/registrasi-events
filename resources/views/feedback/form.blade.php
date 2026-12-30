<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback Hub | {{ $event->name }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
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
        
        /* Interactive Star Rating */
        .rating { display: flex; flex-direction: row-reverse; gap: 0.5rem; justify-content: flex-end; }
        .rating input { display: none; }
        .rating label { cursor: pointer; transition: all 0.3s ease; color: #e2e8f0; font-size: 2.25rem; }
        .rating label:hover, .rating label:hover ~ label, .rating input:checked ~ label { color: #f59e0b; transform: scale(1.15); text-shadow: 0 0 10px rgba(245, 158, 11, 0.2); }
        .rating label:active { transform: scale(0.9); }
    </style>
</head>
<body class="bg-[#100b26] min-h-screen relative overflow-x-hidden selection:bg-indigo-500 selection:text-white">
    
    <!-- Background Decor -->
    <div class="fixed top-0 left-0 w-full h-full overflow-hidden pointer-events-none -z-10">
        <div class="absolute top-[-10%] right-[-10%] w-[60%] h-[60%] bg-indigo-600/15 rounded-full blur-[140px]"></div>
        <div class="absolute bottom-[-10%] left-[-10%] w-[60%] h-[60%] bg-purple-600/15 rounded-full blur-[140px]"></div>
        <div class="absolute top-[30%] left-[20%] w-[30%] h-[30%] bg-teal-500/5 rounded-full blur-[100px]"></div>
    </div>

    <div class="container mx-auto px-4 py-12 md:py-20">
        <div class="max-w-5xl mx-auto">
            
            <!-- Event Banner Branding -->
            @if($event->hasMedia('default'))
            <div class="w-full mb-10 rounded-[2rem] overflow-hidden shadow-2xl border border-white/10 animate-fade-in">
                <img src="{{ $event->getFirstMediaUrl('default') }}" alt="{{ $event->name }}" class="w-full h-auto mx-auto block">
            </div>
            @endif

            <div class="max-w-3xl mx-auto">
                <!-- Event Brand Header -->
                <div class="text-center mb-10 animate-fade-in">
                @if($registration)
                    <!-- Private / Authenticated -->
                    <div class="inline-flex items-center gap-2 px-4 py-2 bg-emerald-500/10 backdrop-blur-xl rounded-full border border-emerald-500/20 mb-6">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span class="text-[9px] font-black text-emerald-400 uppercase tracking-[0.25em]">Authenticated Attendee</span>
                    </div>
                    <h1 class="text-4xl md:text-5xl font-black text-white uppercase tracking-tighter mb-4 leading-none">
                        Feedback <span class="text-emerald-400">Hub</span>
                    </h1>
                    <p class="text-gray-300 font-semibold text-xs md:text-sm uppercase tracking-wider mb-2">Halo, <span class="text-emerald-400 font-extrabold">{{ $registration->name }}</span></p>
                @else
                    <!-- Public / General -->
                    <div class="inline-flex items-center gap-2 px-4 py-2 bg-amber-500/10 backdrop-blur-xl rounded-full border border-amber-500/20 mb-6">
                        <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                        <span class="text-[9px] font-black text-amber-400 uppercase tracking-[0.25em]">General Public</span>
                    </div>
                    <h1 class="text-4xl md:text-5xl font-black text-white uppercase tracking-tighter mb-4 leading-none">
                        Feedback <span class="text-amber-400">Hub</span>
                    </h1>
                    <p class="text-gray-400 font-medium text-xs md:text-sm uppercase tracking-widest">Share Your Voice & Thoughts</p>
                @endif
                <p class="text-gray-500 font-bold text-[10px] uppercase tracking-[0.25em] mt-3">{{ $event->name }}</p>
            </div>

            <!-- Form Card -->
            <div class="glass-card rounded-[2.5rem] p-8 md:p-12 shadow-2xl animate-fade-in shadow-indigo-950/30 border border-white/10">
                <form action="{{ $actionUrl }}" method="POST" class="space-y-10">
                    @csrf
                    
                    <div class="space-y-8">
                        @foreach($formFields as $field)
                        @if($field['type'] === 'section')
                            <div class="pt-8 pb-3 border-b border-gray-100 mb-2 first:pt-0">
                                <h3 class="text-lg font-bold text-[#100b26] flex items-center gap-2">
                                    <span class="w-1.5 h-4 bg-indigo-600 rounded-full"></span>
                                    {{ $field['label'] }}
                                </h3>
                                @if(!empty($field['description']))
                                    <p class="text-gray-500 text-xs mt-1.5">{{ $field['description'] }}</p>
                                @endif
                            </div>
                        @else
                        <div class="space-y-3 group">
                            <label class="block text-xs font-semibold text-[#100b26] ml-1">
                                {{ $field['label'] }}
                                @if(!empty($field['required'])) <span class="text-rose-500">*</span> @endif
                            </label>

                            <div class="relative">
                                @if($field['type'] === 'textarea')
                                    <textarea name="{{ $field['name'] }}" rows="4" 
                                        class="w-full px-6 py-4 bg-gray-50/50 border-2 border-gray-100 rounded-2xl text-xs font-medium text-[#100b26] focus:bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/5 transition-all outline-none placeholder-gray-300"
                                        placeholder="Type your response here..."
                                        @if(!empty($field['required'])) required @endif>{{ old($field['name']) }}</textarea>

                                @elseif($field['type'] === 'select')
                                    <div class="relative">
                                        <select name="{{ $field['name'] }}" 
                                            class="w-full px-6 py-4 bg-gray-50/50 border-2 border-gray-100 rounded-2xl text-xs font-semibold text-[#100b26] focus:bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/5 transition-all outline-none appearance-none cursor-pointer"
                                            @if(!empty($field['required'])) required @endif>
                                            <option value="">Select Option</option>
                                            @if(!empty($field['options']) && is_array($field['options']))
                                                @foreach($field['options'] as $option)
                                                    <option value="{{ $option }}" {{ old($field['name']) == $option ? 'selected' : '' }}>{{ $option }}</option>
                                                @endforeach
                                            @endif
                                        </select>
                                        <div class="absolute right-6 top-1/2 -translate-y-1/2 pointer-events-none text-gray-450">
                                            <i class="fas fa-chevron-down text-xs"></i>
                                        </div>
                                    </div>

                                @elseif($field['type'] === 'checkbox')
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                        @if(!empty($field['options']) && is_array($field['options']))
                                            @foreach($field['options'] as $option)
                                            <label class="relative flex items-center justify-start gap-4 p-4 bg-gray-50/50 border-2 border-gray-100 rounded-2xl cursor-pointer hover:bg-white hover:border-indigo-100 hover:shadow-sm transition-all has-[:checked]:bg-indigo-50/50 has-[:checked]:border-indigo-500 has-[:checked]:ring-4 has-[:checked]:ring-indigo-500/5">
                                                <input type="checkbox" name="{{ $field['name'] }}[]" value="{{ $option }}" class="w-5 h-5 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer" {{ is_array(old($field['name'])) && in_array($option, old($field['name'])) ? 'checked' : '' }}>
                                                <span class="text-xs font-medium text-gray-600 group-has-[:checked]:text-indigo-600 transition-colors">{{ $option }}</span>
                                            </label>
                                            @endforeach
                                        @endif
                                    </div>

                                @elseif($field['type'] === 'rating')
                                    <div class="rating py-2">
                                        @for ($i = 5; $i >= 1; $i--)
                                        <input type="radio" id="star-{{ $field['name'] }}-{{ $i }}" name="{{ $field['name'] }}" value="{{ $i }}" {{ old($field['name']) == $i ? 'checked' : '' }} @if(!empty($field['required'])) required @endif>
                                        <label for="star-{{ $field['name'] }}-{{ $i }}">
                                            <i class="fas fa-star"></i>
                                        </label>
                                        @endfor
                                    </div>

                                @elseif($field['type'] === 'radio')
                                    <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                                        @if(!empty($field['options']) && is_array($field['options']))
                                            @foreach($field['options'] as $option)
                                            <label class="relative flex items-center justify-center p-4 bg-gray-50/50 border-2 border-gray-100 rounded-2xl cursor-pointer hover:bg-white hover:border-indigo-100 hover:shadow-sm transition-all has-[:checked]:bg-indigo-50/50 has-[:checked]:border-indigo-500 has-[:checked]:ring-4 has-[:checked]:ring-indigo-500/5">
                                                <input type="radio" name="{{ $field['name'] }}" value="{{ $option }}" class="sr-only" {{ old($field['name']) == $option ? 'checked' : '' }} @if(!empty($field['required'])) required @endif>
                                                <span class="text-xs font-medium text-gray-600 group-has-[:checked]:text-indigo-600 transition-colors">{{ $option }}</span>
                                            </label>
                                            @endforeach
                                        @endif
                                    </div>

                                @else
                                    <input type="{{ $field['type'] }}" name="{{ $field['name'] }}" value="{{ old($field['name']) }}"
                                        class="w-full px-6 py-4 bg-gray-50/50 border-2 border-gray-100 rounded-2xl text-xs font-medium text-[#100b26] focus:bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/5 transition-all outline-none placeholder-gray-300"
                                        placeholder="Enter response..."
                                        @if(!empty($field['required'])) required @endif>
                                @endif
                            </div>
                            @error($field['name']) 
                                <p class="text-rose-500 text-[10px] font-black uppercase tracking-widest mt-2 ml-1">
                                    <i class="fas fa-exclamation-circle mr-1"></i> {{ $message }}
                                </p> 
                            @enderror
                        </div>
                        @endif
                        @endforeach
                    </div>

                    <!-- Footer Action -->
                    <div class="pt-8 border-t border-gray-100">
                        <button type="submit" class="w-full py-6 bg-indigo-600 text-white rounded-[2rem] text-sm font-black uppercase tracking-[0.3em] hover:bg-indigo-700 hover:scale-[1.01] active:scale-[0.99] transition-all shadow-2xl shadow-indigo-100">
                            Submit Feedback <i class="fas fa-paper-plane ml-3"></i>
                        </button>
                        <p class="text-center text-[9px] font-bold text-gray-400 mt-6 uppercase tracking-widest">
                            Powered by Registrasi.Events Ecosystem • Secure Protocol
                        </p>
                    </div>
                </form>
            </div>
        </div>

            <!-- Global Footer -->
            <div class="mt-12 text-center animate-fade-in" style="animation-delay: 0.3s">
                <p class="text-gray-500 text-[9px] font-black uppercase tracking-[0.25em]">
                    © 2026 Registrasi.Events. All Rights Reserved.
                </p>
            </div>

        </div>
    </div>

</body>
</html>