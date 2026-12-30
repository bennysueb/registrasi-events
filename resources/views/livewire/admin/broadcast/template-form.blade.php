<div class="max-w-none mx-auto pb-12 px-2">
    {{-- Modern Header Studio --}}
    <div class="mb-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div>
            <div class="flex items-center gap-3 mb-2">
                <a href="{{ route('admin.global-broadcast') }}" wire:navigate class="w-10 h-10 flex items-center justify-center bg-white rounded-2xl shadow-sm hover:shadow-md transition-all text-gray-400 hover:text-indigo-600 group border border-gray-100">
                    <i class="fas fa-arrow-left group-hover:-translate-x-1 transition-transform"></i>
                </a>
                <div class="h-8 w-[2px] bg-gray-200"></div>
                <span class="px-3 py-1 bg-indigo-50 text-indigo-600 text-[10px] font-black uppercase tracking-widest rounded-lg">Template Architecture Studio</span>
            </div>
            <h1 class="text-3xl font-black text-[#1a1235] uppercase tracking-tighter">
                {{ $templateId ? 'Refine' : 'Orchestrate' }} <span class="text-indigo-600">Broadcast Template</span>
            </h1>
            <p class="text-gray-400 text-sm font-medium mt-1 uppercase tracking-widest text-[10px]">Curation of transmission protocols and digital reach</p>
        </div>

        <button wire:click="save" class="flex items-center gap-3 px-10 py-4 bg-[#1a1235] text-white rounded-2xl shadow-xl shadow-indigo-100 hover:bg-indigo-700 transition-all active:scale-95 group border border-indigo-500 italic">
            <i class="fas fa-check-double text-xs group-hover:scale-110 transition-transform"></i>
            <span class="text-[11px] font-black uppercase tracking-widest">Commit Synthesis</span>
        </button>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-4 gap-10">
        {{-- Main Configuration Panel --}}
        <div class="lg:col-span-3 space-y-8">
            <div class="bg-white rounded-3xl p-10 shadow-sm border border-gray-100">
                <div class="space-y-10">
                    {{-- Category Selection --}}
                    <div>
                        <label class="block text-[10px] font-black text-gray-400 uppercase tracking-[0.2em] mb-4">Template Purpose Archetype</label>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <label @class([
                                'flex items-center gap-4 p-5 rounded-2xl border-2 transition-all cursor-pointer group',
                                'border-indigo-600 bg-indigo-50/50 shadow-sm' => $category === 'broadcast',
                                'border-gray-50 bg-gray-50/50 hover:border-gray-100' => $category !== 'broadcast'
                            ])>
                                <div @class([
                                    'w-10 h-10 rounded-xl flex items-center justify-center transition-all',
                                    'bg-indigo-600 text-white shadow-lg shadow-indigo-100' => $category === 'broadcast',
                                    'bg-white text-gray-300' => $category !== 'broadcast'
                                ])>
                                    <i class="fas fa-bullhorn text-xs"></i>
                                </div>
                                <div>
                                    <span @class([
                                        'block text-[10px] font-black uppercase tracking-widest',
                                        'text-indigo-900' => $category === 'broadcast',
                                        'text-gray-400' => $category !== 'broadcast'
                                    ])>Mass Broadcast</span>
                                    <span class="text-[8px] font-bold text-gray-400 uppercase tracking-tight">General announcements & reaches</span>
                                </div>
                                <input type="radio" wire:model.live="category" value="broadcast" class="hidden">
                            </label>

                            <label @class([
                                'flex items-center gap-4 p-5 rounded-2xl border-2 transition-all cursor-pointer group',
                                'border-[#1a1235] bg-gray-50 shadow-sm' => $category === 'transactional',
                                'border-gray-50 bg-gray-50/50 hover:border-gray-100' => $category !== 'transactional'
                            ])>
                                <div @class([
                                    'w-10 h-10 rounded-xl flex items-center justify-center transition-all',
                                    'bg-[#1a1235] text-white shadow-lg' => $category === 'transactional',
                                    'bg-white text-gray-300' => $category !== 'transactional'
                                ])>
                                    <i class="fas fa-microchip text-xs"></i>
                                </div>
                                <div>
                                    <span @class([
                                        'block text-[10px] font-black uppercase tracking-widest',
                                        'text-[#1a1235]' => $category === 'transactional',
                                        'text-gray-400' => $category !== 'transactional'
                                    ])>Transactional Only</span>
                                    <span class="text-[8px] font-bold text-gray-400 uppercase tracking-tight">System triggers & event confirmations</span>
                                </div>
                                <input type="radio" wire:model.live="category" value="transactional" class="hidden">
                            </label>

                            <label @class([
                                'flex items-center gap-4 p-5 rounded-2xl border-2 transition-all cursor-pointer group',
                                'border-emerald-600 bg-emerald-50/50 shadow-sm' => $category === 'auto_checkin',
                                'border-gray-50 bg-gray-50/50 hover:border-gray-100' => $category !== 'auto_checkin'
                            ])>
                                <div @class([
                                    'w-10 h-10 rounded-xl flex items-center justify-center transition-all',
                                    'bg-emerald-600 text-white shadow-lg shadow-emerald-100' => $category === 'auto_checkin',
                                    'bg-white text-gray-300' => $category !== 'auto_checkin'
                                ])>
                                    <i class="fas fa-bolt text-xs"></i>
                                </div>
                                <div class="flex-1">
                                    <span @class([
                                        'block text-[10px] font-black uppercase tracking-widest',
                                        'text-emerald-900' => $category === 'auto_checkin',
                                        'text-gray-400' => $category !== 'auto_checkin'
                                    ])>Auto Check-in</span>
                                    <span class="text-[8px] font-bold text-gray-400 uppercase tracking-tight italic">Instant welcome message on arrival</span>
                                </div>
                                <input type="radio" wire:model.live="category" value="auto_checkin" class="hidden">
                            </label>

                            <label @class([
                                'flex items-center gap-4 p-5 rounded-2xl border-2 transition-all cursor-pointer group',
                                'border-rose-600 bg-rose-50/50 shadow-sm' => $category === 'event_cancellation',
                                'border-gray-50 bg-gray-50/50 hover:border-gray-100' => $category !== 'event_cancellation'
                            ])>
                                <div @class([
                                    'w-10 h-10 rounded-xl flex items-center justify-center transition-all',
                                    'bg-rose-600 text-white shadow-lg shadow-rose-100' => $category === 'event_cancellation',
                                    'bg-white text-gray-300' => $category !== 'event_cancellation'
                                ])>
                                    <i class="fas fa-ban text-xs"></i>
                                </div>
                                <div class="flex-1">
                                    <span @class([
                                        'block text-[10px] font-black uppercase tracking-widest',
                                        'text-rose-900' => $category === 'event_cancellation',
                                        'text-gray-400' => $category !== 'event_cancellation'
                                    ])>Event Cancellation</span>
                                    <span class="text-[8px] font-bold text-gray-400 uppercase tracking-tight italic">Automated protocol for cancelled events</span>
                                </div>
                                <input type="radio" wire:model.live="category" value="event_cancellation" class="hidden">
                            </label>

                            <label @class([
                                'flex items-center gap-4 p-5 rounded-2xl border-2 transition-all cursor-pointer group',
                                'border-violet-600 bg-violet-50/50 shadow-sm' => $category === 'event_invoice',
                                'border-gray-50 bg-gray-50/50 hover:border-gray-100' => $category !== 'event_invoice'
                            ])>
                                <div @class([
                                    'w-10 h-10 rounded-xl flex items-center justify-center transition-all',
                                    'bg-violet-600 text-white shadow-lg shadow-violet-100' => $category === 'event_invoice',
                                    'bg-white text-gray-300' => $category !== 'event_invoice'
                                ])>
                                    <i class="fas fa-receipt text-xs"></i>
                                </div>
                                <div class="flex-1">
                                    <span @class([
                                        'block text-[10px] font-black uppercase tracking-widest',
                                        'text-violet-900' => $category === 'event_invoice',
                                        'text-gray-400' => $category !== 'event_invoice'
                                    ])>Event Invoice</span>
                                    <span class="text-[8px] font-bold text-gray-400 uppercase tracking-tight italic">Dynamic billing & payment instructions</span>
                                </div>
                                <input type="radio" wire:model.live="category" value="event_invoice" class="hidden">
                            </label>
                        </div>
                        @error('category') <span class="text-red-500 text-[9px] font-black mt-2 block uppercase tracking-widest animate-pulse">{{ $message }}</span>@enderror
                    </div>

                    {{-- Subject Line --}}
                    <div>
                        <label class="block text-[10px] font-black text-gray-400 uppercase tracking-[0.2em] mb-4">Email Subject Node</label>
                        <input type="text" wire:model.blur="subject" class="block w-full px-5 py-4 bg-gray-50 border-none rounded-2xl text-sm font-medium text-[#1a1235] focus:ring-2 focus:ring-indigo-500 transition-all placeholder-gray-300" placeholder="Enter transmission subject...">
                        @error('subject') <span class="text-red-500 text-[9px] font-black mt-2 block uppercase tracking-widest animate-pulse">{{ $message }}</span>@enderror
                    </div>

                    {{-- Content Editor --}}
                    <div>
                        <div wire:ignore x-data="{ content: @entangle('content') }" x-init="
                            if (typeof ClassicEditor !== 'undefined') {
                                ClassicEditor.create($refs.editor_content)
                                    .then(editor => {
                                        if (content) { editor.setData(content); }
                                        editor.model.document.on('change:data', () => { content = editor.getData(); });
                                        $wire.on('set-content', (event) => { editor.setData(event.content); });
                                    })
                                    .catch(error => console.error(error));
                            }
                        " class="space-y-4">
                            <label class="block text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">Email Transmission Payload (Content)</label>
                            <div class="rounded-2xl overflow-hidden border border-gray-100 bg-gray-50">
                                <textarea x-ref="editor_content" class="hidden">{{ $content }}</textarea>
                            </div>
                        </div>
                        @error('content') <span class="text-red-500 text-[9px] font-black mt-2 block uppercase tracking-widest animate-pulse">{{ $message }}</span>@enderror
                    </div>

                    {{-- WhatsApp Content --}}
                    <div class="pt-8 border-t border-gray-50">
                        <label class="block text-[10px] font-black text-emerald-600 uppercase tracking-[0.2em] mb-4 flex items-center gap-2">
                             <i class="fab fa-whatsapp"></i> WhatsApp Payload (Personal Message)
                        </label>
                        <textarea wire:model.defer="whatsapp_content" rows="6" class="block w-full px-5 py-4 bg-emerald-50/30 border-none rounded-2xl text-sm font-medium text-[#1a1235] focus:ring-2 focus:ring-emerald-500 transition-all placeholder-emerald-300" placeholder="Enter WhatsApp message..."></textarea>
                        <p class="mt-3 text-[9px] text-gray-400 font-medium uppercase tracking-widest leading-relaxed italic">Leave empty to auto-convert from email content (not recommended for complex layouts).</p>
                        @error('whatsapp_content') <span class="text-red-500 text-[9px] font-black mt-2 block uppercase tracking-widest animate-pulse">{{ $message }}</span>@enderror
                    </div>
                </div>
            </div>

            {{-- Placeholder Intel --}}
            <div class="bg-indigo-50 rounded-3xl p-8 border border-indigo-100 flex items-start gap-6">
                <div class="w-12 h-12 bg-white rounded-2xl flex items-center justify-center text-indigo-500 shadow-sm shrink-0">
                    <i class="fas fa-info-circle"></i>
                </div>
                <div>
                    <h4 class="text-[10px] font-black text-indigo-900 uppercase tracking-widest mb-2">Placeholder Intelligence</h4>
                    <p class="text-[10px] text-indigo-600/70 font-medium leading-relaxed mb-4 uppercase tracking-widest">Utilize these dynamic nodes to personalize your broadcast for each participant.</p>
                    <div class="flex flex-wrap gap-2">
                        <span class="bg-white px-3 py-1.5 rounded-xl text-[9px] font-mono font-black text-indigo-700 shadow-sm border border-indigo-100">{name}</span>
                        <span class="bg-white px-3 py-1.5 rounded-xl text-[9px] font-mono font-black text-indigo-700 shadow-sm border border-indigo-100">{jabatan}</span>
                        <span class="bg-white px-3 py-1.5 rounded-xl text-[9px] font-mono font-black text-indigo-700 shadow-sm border border-indigo-100">{company}</span>
                        <span class="bg-white px-3 py-1.5 rounded-xl text-[9px] font-mono font-black text-indigo-700 shadow-sm border border-indigo-100">{event_name}</span>
                        <span class="bg-white px-3 py-1.5 rounded-xl text-[9px] font-mono font-black text-indigo-700 shadow-sm border border-indigo-100">{link_ticket}</span>
                        <span class="bg-white px-3 py-1.5 rounded-xl text-[9px] font-mono font-black text-indigo-700 shadow-sm border border-indigo-100">{app_name}</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Side Perception Panel --}}
        <div class="space-y-8">
            {{-- Visual Banner --}}
            <div class="bg-white rounded-3xl p-8 shadow-sm border border-gray-100">
                <label class="block text-[10px] font-black text-gray-400 uppercase tracking-[0.2em] mb-6 text-center">Visual Identity Header</label>
                <div class="relative aspect-square bg-gray-50 rounded-2xl border-2 border-dashed border-gray-200 flex items-center justify-center overflow-hidden hover:border-indigo-300 transition-all group cursor-pointer shadow-inner">
                    @if($banner)
                        <img src="{{ $banner->temporaryUrl() }}" class="w-full h-full object-cover">
                        <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                            <span class="bg-white text-[#1a1235] text-[9px] font-black uppercase tracking-widest px-4 py-2 rounded-xl">Replace Asset</span>
                        </div>
                    @elseif($existingBannerPath)
                        <img src="{{ asset('storage/' . $existingBannerPath) }}" class="w-full h-full object-cover">
                        <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                            <span class="bg-white text-[#1a1235] text-[9px] font-black uppercase tracking-widest px-4 py-2 rounded-xl">Update Asset</span>
                        </div>
                    @else
                        <div class="text-center p-6">
                            <div class="w-16 h-16 bg-white rounded-2xl flex items-center justify-center text-gray-200 mx-auto mb-4 shadow-sm">
                                <i class="fas fa-image text-3xl"></i>
                            </div>
                            <p class="text-[9px] font-black text-gray-300 uppercase tracking-widest">Deploy Visual Asset</p>
                        </div>
                    @endif
                    <input type="file" wire:model="banner" class="absolute inset-0 opacity-0 cursor-pointer">
                </div>
                <div class="mt-4">
                    <p class="text-[8px] font-medium text-gray-400 uppercase tracking-widest text-center leading-relaxed">Recommended 1200x630px. Max 2MB.</p>
                </div>
                @error('banner') <span class="text-red-500 text-[9px] font-black mt-4 block text-center uppercase tracking-widest">{{ $message }}</span>@enderror
            </div>

            {{-- Validation Stats --}}
            <div class="bg-[#1a1235] rounded-3xl p-8 text-white relative overflow-hidden">
                <div class="absolute -bottom-10 -left-10 w-32 h-32 bg-indigo-500/10 rounded-full blur-2xl"></div>
                <div class="relative z-10 space-y-6">
                    <div class="flex items-center gap-3">
                        <div class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></div>
                        <span class="text-[9px] font-black uppercase tracking-[0.2em] text-indigo-300">Operational Integrity</span>
                    </div>
                    <div>
                        <p class="text-[9px] text-white/50 font-medium uppercase tracking-[0.1em] mb-1">Target Reached</p>
                        <h5 class="text-2xl font-black tracking-tighter">GLOBAL REACH</h5>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .ck-editor__editable {
            min-height: 400px !important;
            border: none !important;
            background: transparent !important;
            padding: 2rem !important;
            font-family: inherit !important;
            font-weight: 500 !important;
            color: #1a1235 !important;
        }
        .ck-toolbar {
            border: none !important;
            background: #f8fafc !important;
            padding: 0.75rem !important;
            border-bottom: 1px solid #f1f5f9 !important;
        }
    </style>
</div>
