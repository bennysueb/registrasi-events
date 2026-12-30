<div class="max-w-none mx-auto pb-12">
    {{-- Header Section --}}
    <div class="bg-white rounded-2xl p-8 shadow-sm border border-gray-100 mb-8">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div>
                <h1 class="text-3xl font-black text-[#1a1235] uppercase tracking-tighter">Communication Center</h1>
                <p class="text-gray-400 text-sm font-medium mt-1 uppercase tracking-widest text-[10px]">Manage global email templates and broadcast campaigns</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.global-broadcast.template.create') }}" wire:navigate class="px-8 py-4 bg-[#1a1235] text-white rounded-2xl font-black text-[10px] uppercase tracking-widest hover:bg-indigo-700 transition-all shadow-xl shadow-indigo-100 active:scale-95 leading-none border border-indigo-500 italic">
                    <i class="fas fa-plus mr-2"></i> Create Template
                </a>
            </div>
        </div>
    </div>

    @if (session()->has('message'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)" class="bg-[#1a1235] text-white px-8 py-4 rounded-2xl shadow-lg mb-8 flex items-center animate-bounce-in border border-indigo-500">
        <i class="fas fa-check-circle mr-3 text-xl text-emerald-400"></i>
        <span class="font-black uppercase tracking-widest text-[10px]">{{ session('message') }}</span>
    </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        {{-- Left Column: Template Management --}}
        <div class="lg:col-span-2 space-y-6">
            <div class="flex items-center justify-between mb-2 px-2">
                <h3 class="text-xs font-bold text-gray-500 uppercase tracking-[0.2em]">Message Templates</h3>
                <div class="relative w-64">
                    <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search templates..." class="w-full pl-10 pr-4 py-2 bg-white border border-gray-300 rounded-xl text-[10px] uppercase font-medium tracking-widest focus:ring-2 focus:ring-indigo-500 transition-all placeholder-gray-500">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-gray-500 text-[10px]">
                        <i class="fas fa-search"></i>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                @forelse ($templates as $template)
                    <div class="group bg-white rounded-3xl shadow-sm hover:shadow-2xl transition-all duration-500 border border-gray-100 flex flex-col h-full relative overflow-hidden">
                        {{-- 1. Hero/Banner Section --}}
                        <div class="relative h-40 overflow-hidden">
                            @if($template->banner_path)
                                <img src="{{ asset('storage/' . $template->banner_path) }}" class="w-full h-full object-cover transform group-hover:scale-110 transition-transform duration-700">
                            @else
                                <div class="w-full h-full bg-gradient-to-br from-indigo-500 to-[#1a1235] flex items-center justify-center text-white/20">
                                    <i class="fas fa-envelopes-bulk text-5xl"></i>
                                </div>
                            @endif

                            {{-- Badges Overlay --}}
                            <div class="absolute top-4 left-4 flex flex-col gap-2">
                                @if(in_array($template->category, ['transactional', 'event_cancellation', 'event_invoice']))
                                    <span class="px-3 py-1 bg-[#1a1235] text-white text-[8px] font-black uppercase tracking-widest rounded-full shadow-lg border border-white/20">
                                        <i class="fas fa-lock mr-1"></i> System Only
                                    </span>
                                @elseif($template->category === 'auto_checkin')
                                    <span class="px-3 py-1 bg-emerald-600 text-white text-[8px] font-black uppercase tracking-widest rounded-full shadow-lg border border-white/20">
                                        <i class="fas fa-bolt mr-1"></i> Auto Check-in
                                    </span>
                                @else
                                    <span class="px-3 py-1 bg-indigo-600 text-white text-[8px] font-black uppercase tracking-widest rounded-full shadow-lg border border-white/20">
                                        <i class="fas fa-bullhorn mr-1"></i> Broadcastable
                                    </span>
                                @endif

                                @if($template->whatsapp_content)
                                    <span class="px-3 py-1 bg-emerald-500 text-white text-[8px] font-black uppercase tracking-widest rounded-full shadow-lg border border-white/20 flex items-center gap-1 w-fit">
                                        <i class="fab fa-whatsapp"></i> WA Ready
                                    </span>
                                @endif
                            </div>
                        </div>

                        {{-- 2. Narrative Section --}}
                        <div class="p-8 flex-grow flex flex-col">
                            <h4 class="text-lg font-black text-[#1a1235] uppercase tracking-tighter leading-tight mb-4 group-hover:text-indigo-600 transition-colors line-clamp-2 min-h-[3rem]">
                                {{ $template->subject }}
                            </h4>

                            <div class="flex items-center gap-2 mb-8 text-[9px] font-bold text-gray-400 uppercase tracking-widest">
                                <i class="far fa-calendar-alt text-indigo-500"></i>
                                {{ $template->created_at->format('d M Y, H:i') }}
                            </div>

                            {{-- 3. Strategic Action Grid --}}
                            <div class="mt-auto">
                                <div class="grid grid-cols-3 gap-2 mb-4">
                                    <button wire:click="openTestSendModal({{ $template->id }})" class="flex flex-col items-center gap-1.5 p-3 rounded-2xl bg-gray-50 hover:bg-indigo-50 group/btn transition-all">
                                        <i class="fas fa-flask text-xs text-gray-400 group-hover/btn:text-indigo-600 transition-colors"></i>
                                        <span class="text-[8px] font-black text-gray-400 uppercase tracking-widest">Test</span>
                                    </button>

                                    <a href="{{ route('admin.global-broadcast.template.edit', $template->id) }}" wire:navigate class="flex flex-col items-center gap-1.5 p-3 rounded-2xl bg-gray-50 hover:bg-amber-50 group/btn transition-all">
                                        <i class="fas fa-edit text-xs text-gray-400 group-hover/btn:text-amber-600 transition-colors"></i>
                                        <span class="text-[8px] font-black text-gray-400 uppercase tracking-widest">Edit</span>
                                    </a>

                                    <button wire:click="confirmDelete({{ $template->id }})" class="flex flex-col items-center gap-1.5 p-3 rounded-2xl bg-gray-50 hover:bg-red-50 group/btn transition-all">
                                        <i class="fas fa-trash-alt text-xs text-gray-400 group-hover/btn:text-red-600 transition-colors"></i>
                                        <span class="text-[8px] font-black text-gray-400 uppercase tracking-widest">Delete</span>
                                    </button>
                                </div>

                                @if(in_array($template->category, ['transactional', 'auto_checkin', 'event_cancellation', 'event_invoice']))
                                    <div class="w-full px-6 py-4 bg-gray-100 text-gray-400 rounded-2xl font-black text-[10px] uppercase tracking-widest flex items-center justify-center gap-2 shadow-inner">
                                        <i class="fas fa-{{ $template->category === 'auto_checkin' ? 'bolt' : ($template->category === 'event_cancellation' ? 'ban' : ($template->category === 'event_invoice' ? 'receipt' : 'microchip')) }}"></i> 
                                        {{ $template->category === 'auto_checkin' ? 'Automated Welcome System' : ($template->category === 'event_cancellation' ? 'Automated Cancellation Protocol' : ($template->category === 'event_invoice' ? 'Automated Invoicing Protocol' : 'Auto Trigger System')) }}
                                    </div>
                                @else
                                    <button wire:click="openSendModal({{ $template->id }})" class="w-full px-6 py-4 bg-emerald-500 text-white rounded-2xl font-black text-[10px] uppercase tracking-widest hover:bg-emerald-600 shadow-xl shadow-emerald-100 transition-all active:scale-95 flex items-center justify-center gap-2">
                                        <i class="fas fa-paper-plane"></i> Deploy Broadcast
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full bg-white rounded-3xl py-20 text-center border-2 border-dashed border-gray-100 shadow-sm transition-all">
                        <div class="w-20 h-20 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-6">
                            <i class="fas fa-mail-bulk text-3xl text-gray-200"></i>
                        </div>
                        <h3 class="text-xl font-black text-gray-300 uppercase tracking-tighter">No Narrative Nodes Found</h3>
                        <p class="text-gray-400 text-[10px] font-bold uppercase tracking-widest mt-2 px-10">Use the architecture studio to design your first transmission protocol.</p>
                    </div>
                @endforelse
            </div>

            @if($templates->hasPages())
                <div class="mt-8">
                    {{ $templates->links() }}
                </div>
            @endif
        </div>

        {{-- Right Column: Stats & History --}}
        <div class="space-y-8">
            {{-- Audience Card --}}
            <div class="bg-[#1a1235] rounded-2xl p-8 shadow-xl text-white relative overflow-hidden group">
                <div class="absolute -top-12 -right-12 w-32 h-32 bg-indigo-500/20 rounded-full blur-2xl"></div>
                <div class="relative z-10 text-center">
                    <h3 class="text-[10px] font-black text-indigo-300 uppercase tracking-[0.3em] mb-4">Target Audience</h3>
                    <div class="text-5xl font-black tracking-tighter mb-2">{{ $totalRecipients }}</div>
                    <p class="text-indigo-200/50 text-[10px] font-bold uppercase tracking-widest">Unique Registered Participants</p>
                </div>
            </div>

            {{-- Recent History --}}
            <div class="space-y-4">
                <h3 class="text-xs font-bold text-gray-500 uppercase tracking-[0.2em] px-2 mb-2">Broadcast Pipeline</h3>
                @forelse ($broadcastHistory as $item)
                    <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100">
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center gap-2">
                                <span @class([ 
                                    'px-3 py-1 text-[8px] font-bold uppercase tracking-widest rounded-lg' , 
                                    'bg-amber-100 text-amber-600'=> in_array($item->status, ['pending', 'processing']),
                                    'bg-emerald-100 text-emerald-600' => $item->status === 'sent' || $item->status === 'completed',
                                    'bg-red-100 text-red-600' => $item->status === 'failed',
                                ])>
                                    {{ $item->status }}
                                </span>

                                @if($item->type === 'whatsapp')
                                    <span class="px-2 py-1 bg-emerald-50 text-emerald-600 text-[8px] font-bold uppercase tracking-widest rounded-lg border border-emerald-100 flex items-center gap-1">
                                        <i class="fab fa-whatsapp"></i> WA
                                    </span>
                                @else
                                    <span class="px-2 py-1 bg-indigo-50 text-indigo-600 text-[8px] font-bold uppercase tracking-widest rounded-lg border border-indigo-100 flex items-center gap-1">
                                        <i class="fas fa-envelope"></i> Email
                                    </span>
                                @endif
                            </div>
                            <span class="text-[8px] font-bold text-gray-300 uppercase tracking-widest">{{ $item->created_at->format('H:i, d M') }}</span>
                        </div>
                        <h5 class="text-xs font-black text-[#1a1235] uppercase tracking-tight mb-4 truncate">{{ $item->template->subject ?? 'Deleted Template' }}</h5>
                        
                        {{-- Progress Bar --}}
                        <div class="space-y-2">
                            <div class="flex justify-between items-center text-[9px] font-bold">
                                <span class="text-gray-400 uppercase tracking-widest">Delivery Progress</span>
                                <span class="text-indigo-600">{{ $item->processed_count }} / {{ $totalRecipients }}</span>
                            </div>
                            @php
                                $progress = $totalRecipients > 0 ? ($item->processed_count / $totalRecipients) * 100 : 0;
                            @endphp
                            <div class="w-full bg-gray-50 rounded-full h-1.5 overflow-hidden">
                                <div @class([
                                    'h-full rounded-full transition-all duration-1000',
                                    'bg-indigo-500' => $item->status !== 'failed',
                                    'bg-red-500' => $item->status === 'failed'
                                ]) style="width: {{ $progress }}%"></div>
                            </div>
                        </div>

                        {{-- Error Message Display --}}
                        @if($item->status === 'failed' && $item->error_message)
                            <div class="mt-4 p-3 bg-red-50 rounded-xl border border-red-100 flex gap-2">
                                <i class="fas fa-exclamation-circle text-red-500 text-[10px] mt-0.5"></i>
                                <div class="flex-1">
                                    <p class="text-[9px] font-bold text-red-600 uppercase tracking-widest mb-1">Transmission Error:</p>
                                    <p class="text-[9px] text-red-500 font-medium leading-relaxed italic">{{ $item->error_message }}</p>
                                </div>
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="text-center text-[9px] font-bold text-gray-300 uppercase tracking-widest py-10">No broadcast history</p>
                @endforelse

                @if($broadcastHistory->hasPages())
                    <div class="mt-4">
                        {{ $broadcastHistory->links('vendor.livewire.tailwind', ['pageName' => 'broadcastPage']) }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- MODAL Editor has moved to page based TemplateForm --}}

    {{-- SEND BROADCAST MODAL --}}
    @if($showSendModal)
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
        <div class="bg-white rounded-3xl p-8 max-w-lg w-full shadow-2xl animate-bounce-in border border-gray-100">
            <h3 class="text-xl font-black text-[#1a1235] uppercase tracking-tighter mb-2">Initiate Global Broadcast</h3>
            <p class="text-gray-400 text-[10px] font-bold uppercase tracking-widest mb-8 leading-relaxed">Select your preferred transmission protocol. Note: WhatsApp links are clickable only if the user has interacted with your number before.</p>
            
            <div class="space-y-4 mb-8">
                {{-- Email Option --}}
                <label @class([
                    'flex items-center justify-between p-4 rounded-2xl border-2 transition-all cursor-pointer group',
                    'border-indigo-600 bg-indigo-50' => $broadcastType === 'email',
                    'border-gray-100 hover:border-gray-200' => $broadcastType !== 'email'
                ])>
                    <div class="flex items-center gap-4">
                        <div @class([
                            'w-10 h-10 rounded-xl flex items-center justify-center transition-all',
                            'bg-indigo-600 text-white' => $broadcastType === 'email',
                            'bg-gray-100 text-gray-400 group-hover:bg-gray-200' => $broadcastType !== 'email'
                        ])>
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div>
                            <span class="block text-xs font-black text-[#1a1235] uppercase tracking-tight">Email Protocol</span>
                            <span class="text-[8px] font-bold text-gray-400 uppercase tracking-widest">Global delivery to all registered emails</span>
                        </div>
                    </div>
                    <input type="radio" wire:model.live="broadcastType" value="email" class="hidden">
                    @if($broadcastType === 'email')
                        <i class="fas fa-check-circle text-indigo-600"></i>
                    @endif
                </label>

                {{-- WhatsApp Option --}}
                <label @class([
                    'flex items-center justify-between p-4 rounded-2xl border-2 transition-all cursor-pointer group',
                    'border-green-500 bg-green-50' => $broadcastType === 'whatsapp',
                    'border-gray-100 hover:border-gray-200' => $broadcastType !== 'whatsapp'
                ])>
                    <div class="flex items-center gap-4">
                        <div @class([
                            'w-10 h-10 rounded-xl flex items-center justify-center transition-all',
                            'bg-green-500 text-white' => $broadcastType === 'whatsapp',
                            'bg-gray-100 text-gray-400 group-hover:bg-gray-200' => $broadcastType !== 'whatsapp'
                        ])>
                            <i class="fab fa-whatsapp"></i>
                        </div>
                        <div>
                            <span class="block text-xs font-black text-[#1a1235] uppercase tracking-tight">WhatsApp Protocol</span>
                            <span class="text-[8px] font-bold text-gray-400 uppercase tracking-widest">Instant messaging via Fonnte Gateway</span>
                        </div>
                    </div>
                    <input type="radio" wire:model.live="broadcastType" value="whatsapp" class="hidden">
                    @if($broadcastType === 'whatsapp')
                        <i class="fas fa-check-circle text-green-500"></i>
                    @endif
                </label>
            </div>

            <div class="flex gap-3">
                <button wire:click="$set('showSendModal', false)" class="flex-1 py-4 bg-gray-100 text-gray-400 rounded-2xl font-black text-[10px] uppercase tracking-widest hover:bg-gray-200 transition-all">
                    Cancel
                </button>
                <button wire:click="confirmAndSendBroadcast" class="flex-[2] py-4 bg-[#1a1235] text-white rounded-2xl font-black text-[10px] uppercase tracking-widest hover:bg-indigo-700 shadow-xl shadow-indigo-100 transition-all active:scale-95 border border-indigo-500 italic">
                    <i class="fas fa-paper-plane mr-2"></i> Deploy Message
                </button>
            </div>
        </div>
    </div>
    @endif

    {{-- TEST SEND MODAL --}}
    @if($showTestSendModal)
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
        <div class="bg-white rounded-3xl p-8 max-w-md w-full shadow-2xl animate-bounce-in border border-gray-100 text-center">
            <div class="w-20 h-20 bg-amber-50 rounded-3xl flex items-center justify-center text-amber-500 mx-auto mb-6">
                <i class="fas fa-flask text-3xl"></i>
            </div>
            <h3 class="text-xl font-black text-[#1a1235] uppercase tracking-tighter mb-2">Simulated Transmission</h3>
            <p class="text-gray-400 text-[10px] font-bold uppercase tracking-widest mb-8 leading-relaxed">Verify your template before global deployment. Enter your test email address below.</p>
            
            <div class="mb-8">
                <input type="email" wire:model="testEmail" class="w-full px-5 py-4 bg-gray-50 border-none rounded-2xl text-[10px] uppercase font-bold tracking-widest text-[#1a1235] focus:ring-2 focus:ring-indigo-500 text-center" placeholder="test@example.com">
                @error('testEmail') <span class="text-red-500 text-[9px] font-black mt-2 block uppercase tracking-widest">{{ $message }}</span> @enderror
            </div>

            <div class="flex gap-3">
                <button wire:click="$set('showTestSendModal', false)" class="flex-1 py-4 bg-gray-100 text-gray-400 rounded-2xl font-black text-[10px] uppercase tracking-widest hover:bg-gray-200 transition-all">
                    Abort
                </button>
                <button wire:click="sendTestEmail" class="flex-[2] py-4 bg-amber-500 text-white rounded-2xl font-black text-[10px] uppercase tracking-widest hover:bg-amber-600 shadow-xl shadow-amber-100 transition-all active:scale-95 border border-amber-400 italic">
                    Run Simulation
                </button>
            </div>
        </div>
    </div>
    @endif

    {{-- CUSTOM DELETE CONFIRMATION MODAL --}}
    @if($confirmingDeletionId)
    <div class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
        <div class="bg-white rounded-[32px] p-10 max-w-md w-full shadow-2xl animate-bounce-in border border-gray-100 text-center">
            <div class="w-20 h-20 bg-red-50 rounded-full flex items-center justify-center text-red-500 mx-auto mb-8 shadow-inner">
                <i class="fas fa-trash-alt text-3xl"></i>
            </div>
            <h3 class="text-2xl font-black text-[#1a1235] uppercase tracking-tighter mb-3">Confirm Deletion</h3>
            <p class="text-gray-400 text-xs font-bold uppercase tracking-widest mb-10 leading-relaxed px-4">
                Apakah Anda yakin ingin menghapus template ini? <br>
                <span class="text-red-400">Tindakan ini permanen dan tidak bisa dibatalkan.</span>
            </p>
            
            <div class="flex gap-4">
                <button wire:click="$set('confirmingDeletionId', null)" class="flex-1 py-4 bg-gray-50 text-gray-400 rounded-2xl font-black text-[10px] uppercase tracking-widest hover:bg-gray-100 transition-all">
                    Batalkan
                </button>
                <button wire:click="delete" class="flex-[2] py-4 bg-red-500 text-white rounded-2xl font-black text-[10px] uppercase tracking-widest hover:bg-red-600 shadow-xl shadow-red-100 transition-all active:scale-95 border border-red-400 italic">
                    <i class="fas fa-trash-alt mr-2"></i> Hapus Sekarang
                </button>
            </div>
        </div>
    </div>
    @endif
</div>