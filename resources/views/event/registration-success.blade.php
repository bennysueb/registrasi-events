<x-guest-layout 
    :title="$event->name" 
    :description="'Registration successful for ' . $event->name"
    :ogImage="$event->hasMedia('og_image') ? $event->getFirstMediaUrl('og_image') : ($event->hasMedia('default') ? $event->getFirstMediaUrl('default', 'card-banner') : null)"
>
    @php
        $hasFilledFeedback = isset($registration) ? $registration->feedbackSubmission()->exists() : false;
        $isFeedbackRequired = (bool)($event->feedback_required ?? false);
        $showModal = $event->show_feedback_popup_on_success && $event->feedback_form_id && !$hasFilledFeedback;
    @endphp

    @if(session('feedback_success'))
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                Swal.fire({
                    title: '{{ app()->getLocale() === "id" ? "Berhasil!" : "Success!" }}',
                    text: "{{ session('feedback_success') }}",
                    icon: 'success',
                    confirmButtonColor: '#4f46e5'
                });
            });
        </script>
    @endif

    @if($showModal)
    <!-- Feedback Invitation Modal -->
    <div x-data="{ open: true }" x-show="open" class="fixed inset-0 z-[9999] flex items-center justify-center p-4" x-transition style="display: none;">
        <!-- Backdrop Blur -->
        <div class="fixed inset-0 bg-slate-950/60 backdrop-blur-md transition-opacity" @if(!$isFeedbackRequired) @click="open = false" @endif></div>
        
        <!-- Modal Content Card -->
        <div class="relative bg-white rounded-[2.5rem] p-8 md:p-12 max-w-md w-full text-center shadow-2xl border border-gray-100 animate-bounce-in z-10">
            @if(!$isFeedbackRequired)
            <!-- Close Button -->
            <button @click="open = false" class="absolute top-6 right-6 text-gray-300 hover:text-gray-500 transition-colors">
                <i class="fas fa-times text-lg"></i>
            </button>
            @endif

            <!-- Glowing Icon -->
            <div class="w-20 h-20 bg-indigo-50 text-indigo-600 rounded-[2rem] flex items-center justify-center mx-auto mb-8 shadow-inner">
                <i class="fas fa-comment-dots text-4xl"></i>
            </div>

            <!-- Header & Text -->
            <div class="space-y-4 mb-10 text-center">
                <h3 class="text-2xl font-black text-[#1a1235] uppercase tracking-tighter leading-tight">
                    {{ app()->getLocale() === 'id' ? 'Bantu Kami Meningkatkan Kualitas Acara' : 'Help Us Improve Future Events' }}
                </h3>
                <p class="text-xs text-gray-500 font-medium leading-relaxed px-2">
                    {{ app()->getLocale() === 'id' ? 'Mohon luangkan waktu 1-2 menit untuk mengisi ulasan/feedback singkat mengenai proses pendaftaran Anda.' : 'Please take 1-2 minutes to fill in a short review/feedback about your registration experience.' }}
                </p>
            </div>

            <!-- Action Buttons -->
            <div class="flex flex-col sm:flex-row gap-3">
                @if(!$isFeedbackRequired)
                <button @click="open = false" class="flex-1 py-4 bg-gray-50 text-gray-400 rounded-2xl text-[9px] font-black uppercase tracking-widest hover:bg-gray-100 hover:text-gray-600 transition-all active:scale-95">
                    {{ app()->getLocale() === 'id' ? 'Nanti Saja' : 'Maybe Later' }}
                </button>
                @endif
                <a href="{{ route('feedback.show', ['event' => $event->slug, 'registration' => $registration->uuid]) }}" 
                   class="flex-1 py-4 bg-indigo-600 text-white rounded-2xl text-[9px] font-black uppercase tracking-widest hover:bg-indigo-700 transition-all shadow-lg shadow-indigo-100 active:scale-95 flex items-center justify-center gap-2 {{ $isFeedbackRequired ? 'w-full' : '' }}">
                    {{ app()->getLocale() === 'id' ? 'Isi Feedback Sekarang' : 'Fill Feedback' }} <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>
    @endif

    {{-- High-End Clean Aesthetic for Success Page --}}
    <div class="min-h-[80vh] flex items-center justify-center px-4 py-16 {{ ($isFeedbackRequired && !$hasFilledFeedback) ? 'filter blur-md pointer-events-none select-none' : '' }}">
        <div class="max-w-xl w-full">
            {{-- Success Badge / Card --}}
            <div class="bg-white rounded-[3rem] shadow-[0_10px_50px_rgba(0,0,0,0.04)] border border-gray-50 overflow-hidden">
                <div class="p-10 md:p-14 text-center">
                    
                    {{-- Minimalist Checkmark --}}
                    <div class="mb-8 flex justify-center">
                        <div class="w-20 h-20 bg-emerald-50 rounded-full flex items-center justify-center animate-bounce-in">
                            <i class="fas fa-check text-3xl text-emerald-500"></i>
                        </div>
                    </div>

                    <div class="space-y-4 mb-12">
                        <h2 class="text-3xl font-black text-[#1a1235] tracking-tight">
                            {{ __('messages.registration_successful') }}
                        </h2>
                        <p class="text-gray-400 font-medium leading-relaxed">
                            {{ __('messages.thank_you_for_registering', ['eventName' => $event->name]) }}
                        </p>
                    </div>

                    {{-- Conditional Details --}}
                    <div class="mb-12">
                        @if($registration->attendance_type == 'offline')
                            <div class="inline-flex items-center gap-3 px-6 py-3 bg-indigo-50 rounded-2xl border border-indigo-100/50">
                                <i class="fas fa-envelope-open-text text-indigo-500 text-sm"></i>
                                <span class="text-[10px] font-black text-indigo-700 uppercase tracking-widest">E-Ticket sent to your email</span>
                            </div>
                        @else
                            <div class="inline-flex items-center gap-3 px-6 py-3 bg-emerald-50 rounded-2xl border border-emerald-100/50">
                                <i class="fas fa-video text-emerald-500 text-sm"></i>
                                <span class="text-[10px] font-black text-emerald-700 uppercase tracking-widest">Virtual access details sent</span>
                            </div>
                        @endif
                    </div>

                    {{-- Feedback Automation Banner --}}
                    @if($event->show_feedback_popup_on_success && $event->feedback_form_id)
                    <div class="mb-10 p-8 bg-indigo-50 border-2 border-dashed border-indigo-100 rounded-3xl text-left animate-bounce-in relative overflow-hidden">
                        <div class="absolute -right-8 -top-8 w-24 h-24 bg-indigo-200/20 rounded-full blur-2xl pointer-events-none"></div>
                        <div class="flex items-start gap-4">
                            <div class="w-12 h-12 rounded-2xl bg-indigo-600 text-white flex items-center justify-center text-lg shrink-0 shadow-lg shadow-indigo-200">
                                <i class="fas fa-comment-alt"></i>
                            </div>
                            <div class="space-y-1">
                                <h4 class="text-xs font-black text-indigo-950 uppercase tracking-widest">{{ app()->getLocale() === 'id' ? 'Bantu Kami Meningkatkan Kualitas Acara' : 'Help Us Improve Future Events' }}</h4>
                                <p class="text-[10px] text-gray-500 font-medium leading-relaxed mb-4">
                                    {{ app()->getLocale() === 'id' ? 'Mohon luangkan waktu 1-2 menit untuk mengisi ulasan/feedback singkat mengenai pendaftaran Anda.' : 'Please take 1-2 minutes to fill in a short review/feedback about your registration experience.' }}
                                </p>
                                <a href="{{ route('feedback.show', ['event' => $event->slug, 'registration' => $registration->uuid]) }}"
                                   class="inline-flex items-center gap-2 bg-indigo-600 text-white py-3 px-6 rounded-xl text-[9px] font-black uppercase tracking-widest hover:bg-indigo-700 hover:scale-[1.02] active:scale-[0.98] transition-all shadow-md shadow-indigo-100 mt-2">
                                    {{ app()->getLocale() === 'id' ? 'Isi Feedback Sekarang' : 'Fill Feedback Now' }} <i class="fas fa-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                    @endif

                    @php
                        $recommendedEvents = [];
                        if (!empty($event->recommended_event_ids)) {
                            $recommendedEvents = \App\Models\Event::whereIn('id', $event->recommended_event_ids)
                                ->where('is_active', true)
                                ->get();
                        }
                    @endphp

                    @if(count($recommendedEvents) > 0)
                    {{-- Highlighted Recommended Events inside the Card --}}
                    <div class="mb-10 p-6 bg-gradient-to-r from-indigo-50/90 via-violet-50/50 to-indigo-50/90 border border-indigo-100/80 rounded-3xl text-left relative overflow-hidden animate-bounce-in">
                        <div class="absolute -right-8 -top-8 w-20 h-20 bg-indigo-200/20 rounded-full blur-2xl pointer-events-none"></div>
                        <h4 class="text-[9px] font-black text-indigo-950 uppercase tracking-[0.2em] mb-4 flex items-center gap-2">
                            <i class="fas fa-sparkles text-indigo-500"></i> {{ app()->getLocale() === 'id' ? 'Rekomendasi Event Untuk Anda' : 'Recommended Events For You' }}
                        </h4>
                        <div class="space-y-4">
                            @foreach($recommendedEvents as $recEvent)
                                <div class="flex flex-col bg-white/95 backdrop-blur-sm rounded-3xl border border-indigo-100/50 hover:border-indigo-300 hover:shadow-md transition-all overflow-hidden">
                                    {{-- Event Thumbnail --}}
                                    @if($recEvent->hasMedia('default'))
                                        <div class="w-full overflow-hidden shadow-inner">
                                            <img src="{{ $recEvent->getFirstMediaUrl('default', 'card-banner') }}" alt="{{ $recEvent->name }}" class="w-full h-auto object-contain">
                                        </div>
                                    @else
                                        <div class="w-full aspect-[2/1] bg-[#1a1235] text-white/40 flex items-center justify-center">
                                            <i class="fas fa-calendar-alt text-3xl"></i>
                                        </div>
                                    @endif
                                    
                                    {{-- Card Content --}}
                                    <div class="p-5 flex flex-col gap-4 text-center">
                                        {{-- Event Name & Date --}}
                                        <div class="space-y-1">
                                            <h5 class="text-xs font-black text-[#1a1235] uppercase tracking-wide leading-snug">{{ $recEvent->name }}</h5>
                                            <p class="text-[9px] font-bold text-gray-400 uppercase tracking-widest"><i class="far fa-clock mr-1"></i> {{ \Carbon\Carbon::parse($recEvent->start_date)->translatedFormat('d M Y') }}</p>
                                        </div>
                                        
                                        {{-- Action Button --}}
                                        <a href="{{ route('events.show', $recEvent->slug) }}" class="w-full py-3.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-[9px] font-black uppercase tracking-widest transition-all active:scale-95 shadow-md shadow-indigo-100 block">
                                            {{ app()->getLocale() === 'id' ? 'Daftar' : 'Register' }}
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    @endif

                    {{-- Primary Actions --}}
                    <div class="grid grid-cols-1 gap-4 mb-8">
                        @if($registration->attendance_type == 'offline')
                            <a href="{{ route('tickets.qrcode', $registration->uuid) }}" target="_blank"
                               class="flex items-center justify-center gap-3 bg-[#1a1235] text-white py-5 px-8 rounded-2xl text-[11px] font-black uppercase tracking-[0.2em] hover:bg-indigo-600 transition-all shadow-xl shadow-indigo-100">
                                <i class="fas fa-qrcode text-lg"></i>
                                {{ app()->getLocale() === 'id' ? 'Lihat E-Tiket' : 'View E-Ticket' }}
                            </a>
                        @else
                            <a href="{{ route('tickets.qrcode', $registration->uuid) }}" target="_blank"
                               class="flex items-center justify-center gap-3 bg-[#1a1235] text-white py-5 px-8 rounded-2xl text-[11px] font-black uppercase tracking-[0.2em] hover:bg-indigo-600 transition-all shadow-xl shadow-indigo-100">
                                <i class="fas fa-laptop-house text-lg"></i>
                                {{ app()->getLocale() === 'id' ? 'Akses Sesi Kelas & Virtual' : 'Virtual Access & Session Links' }}
                            </a>
                        @endif

                        @if($event->is_paid_event)
                            <a href="{{ url('/invoice/' . $registration->uuid) }}" target="_blank"
                               class="flex items-center justify-center gap-3 bg-gray-50 text-gray-400 py-5 px-8 rounded-2xl text-[11px] font-black uppercase tracking-[0.2em] hover:bg-indigo-50 hover:text-indigo-600 transition-all">
                                <i class="fas fa-file-invoice-dollar text-lg"></i>
                                View Invoice Details
                            </a>
                        @endif

                        {{-- WhatsApp Shortcut --}}
                        @php
                            $waNumber = config('fonnte.sender');
                            $waText = "TICKET_" . $registration->uuid;
                            $waUrl = "https://wa.me/" . preg_replace('/[^0-9]/', '', $waNumber) . "?text=" . urlencode($waText);
                        @endphp
                        @if($waNumber)
                            <a href="{{ $waUrl }}" target="_blank"
                               class="flex items-center justify-center gap-3 text-emerald-600 py-5 px-8 rounded-2xl text-[10px] font-black uppercase tracking-[0.2em] border-2 border-transparent hover:bg-emerald-50 transition-all">
                                <i class="fab fa-whatsapp text-xl"></i>
                                Send to WhatsApp
                            </a>
                        @endif
                    </div>

                    {{-- NEW: Add to Calendar Section --}}
                    <div class="mt-8 pt-8 border-t border-gray-50">
                        <p class="text-[9px] font-black text-gray-400 uppercase tracking-[0.3em] mb-6">Add to your calendar</p>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <a href="{{ \App\Http\Controllers\Public\CalendarController::getGoogleLink($event) }}" target="_blank"
                               class="flex items-center justify-center gap-2 py-3 px-4 bg-white border border-gray-100 rounded-2xl text-[9px] font-black uppercase tracking-widest hover:bg-indigo-50 hover:border-indigo-100 transition-all shadow-sm">
                                <img src="https://www.gstatic.com/calendar/images/dynamiclogo_2020q4/calendar_31_2x.png" class="w-4 h-4">
                                Google
                            </a>
                            <a href="{{ \App\Http\Controllers\Public\CalendarController::getOutlookLink($event) }}" target="_blank"
                               class="flex items-center justify-center gap-2 py-3 px-4 bg-white border border-gray-100 rounded-2xl text-[9px] font-black uppercase tracking-widest hover:bg-indigo-50 hover:border-indigo-100 transition-all shadow-sm">
                                <i class="fab fa-microsoft text-blue-500"></i>
                                Outlook
                            </a>
                            <a href="{{ route('calendar.ics', $event->slug) }}"
                               class="flex items-center justify-center gap-2 py-3 px-4 bg-white border border-gray-100 rounded-2xl text-[9px] font-black uppercase tracking-widest hover:bg-indigo-50 hover:border-indigo-100 transition-all shadow-sm">
                                <i class="fas fa-apple-alt text-gray-800"></i>
                                iCal / Apple
                            </a>
                        </div>
                    </div>

                    {{-- NEW: Share to Social Section --}}
                    <div class="mt-8 pt-8 border-t border-gray-50">
                        <p class="text-[9px] font-black text-gray-300 uppercase tracking-[0.3em] mb-6 whitespace-nowrap">Invite your colleagues</p>
                        
                        @php
                            $eventUrl = route('events.show', $event->slug);
                            $shareText = "I'm attending '{$event->name}'! Check it out here: ";
                            $shareLinks = [
                                'whatsapp' => "https://wa.me/?text=" . urlencode($shareText . $eventUrl),
                                'twitter'  => "https://twitter.com/intent/tweet?text=" . urlencode($shareText) . "&url=" . urlencode($eventUrl),
                                'facebook' => "https://www.facebook.com/sharer/sharer.php?u=" . urlencode($eventUrl),
                            ];
                        @endphp

                        <div class="flex justify-center items-center gap-4">
                            <a href="{{ $shareLinks['whatsapp'] }}" target="_blank" class="w-12 h-12 flex items-center justify-center bg-gray-50 text-emerald-500 rounded-xl hover:bg-emerald-500 hover:text-white transition-all shadow-sm">
                                <i class="fab fa-whatsapp"></i>
                            </a>
                            <a href="{{ $shareLinks['twitter'] }}" target="_blank" class="w-12 h-12 flex items-center justify-center bg-gray-50 text-black rounded-xl hover:bg-black hover:text-white transition-all shadow-sm">
                                <i class="fab fa-x-twitter"></i>
                            </a>
                            <a href="{{ $shareLinks['facebook'] }}" target="_blank" class="w-12 h-12 flex items-center justify-center bg-gray-50 text-blue-600 rounded-xl hover:bg-[#1877F2] hover:text-white transition-all shadow-sm">
                                <i class="fab fa-facebook-f"></i>
                            </a>
                        </div>
                    </div>

                    {{-- Navigation --}}
                    <div class="mt-12 flex justify-center gap-8 border-t border-gray-50 pt-10">
                        <a href="{{ route('events.show', $event->slug) }}" class="text-[10px] font-black text-indigo-600 uppercase tracking-widest hover:underline">Event Info</a>
                        <a href="{{ route('events.index') }}" class="text-[10px] font-black text-gray-400 uppercase tracking-widest hover:text-[#1a1235] transition-colors">More Events</a>
                    </div>
                </div>
            </div>

            {{-- Support Footer --}}
            <div class="mt-12 text-center opacity-40 hover:opacity-100 transition-opacity">
                 <p class="text-[9px] font-bold text-gray-400 uppercase tracking-widest">© 2026 {{ config('app.name') }} • Support: support@registrasi.events</p>
            </div>
        </div>

    <style>
        .animate-bounce-in {
            animation: bounceIn 0.8s cubic-bezier(0.68, -0.55, 0.265, 1.55) forwards;
        }
        @keyframes bounceIn {
            0% { opacity: 0; transform: scale(0.3); }
            50% { opacity: 1; transform: scale(1.05); }
            70% { transform: scale(0.9); }
            100% { transform: scale(1); }
        }
    </style>
</x-guest-layout>