<div class="min-h-screen bg-[#f8fafc] p-6 lg:p-10 pb-24" x-data="{ activeTab: 'overview' }" x-init="
    $watch('activeTab', value => {
        if (value === 'form_analytics') {
            setTimeout(() => {
                document.querySelectorAll('.form-chart-container').forEach(el => {
                    if (!el.dataset.rendered) {
                        const series = JSON.parse(el.dataset.series);
                        const labels = JSON.parse(el.dataset.labels);
                        window.renderFormChart(el, series, labels);
                        el.dataset.rendered = 'true';
                    }
                });
            }, 50);
        }
    });
" @if($isLiveMode) wire:poll.30s="calculateStats" @endif>
    {{-- 1. Modern Header Studio --}}
    <div class="mb-10 flex flex-col xl:flex-row xl:items-center justify-between gap-6 animate-fade-in">
        <div class="flex-1">
            <div class="flex items-center gap-3 mb-2">
                <a href="{{ route('admin.events.index') }}" wire:navigate class="w-10 h-10 flex items-center justify-center bg-white rounded-xl shadow-sm hover:shadow-md transition-all text-gray-400 hover:text-indigo-600 group">
                    <i class="fas fa-arrow-left group-hover:-translate-x-1 transition-transform"></i>
                </a>
                <div class="h-8 w-[2px] bg-gray-200"></div>
                 <span class="px-3 py-1 bg-indigo-50 text-indigo-600 text-[10px] font-black uppercase tracking-widest rounded-lg flex items-center gap-2">
                    Analytical Studio
                    @if($isLiveMode)
                        <span class="flex h-2 w-2 relative">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                        </span>
                    @endif
                 </span>
             </div>
             <h1 class="text-2xl md:text-4xl font-black text-[#1a1235] uppercase tracking-tighter flex flex-wrap items-center gap-x-4 gap-y-1">
                 <span>{{ $event->getTranslation('name', 'en') }}</span>
                 <span class="text-indigo-600">Report</span>
             </h1>
             <div class="flex items-center mt-4 overflow-x-auto pb-2 scrollbar-hide">
                <nav class="flex p-1 bg-gray-100 rounded-2xl whitespace-nowrap min-w-max">
                    <button @click="activeTab = 'overview'" :class="activeTab === 'overview' ? 'bg-white text-indigo-600 shadow-sm' : 'text-gray-500 hover:text-gray-700'" class="px-5 sm:px-6 py-2.5 rounded-xl text-[9px] sm:text-[10px] font-black uppercase tracking-widest transition-all">
                        <i class="fas fa-chart-bar mr-2"></i> Overview
                    </button>
                    <button @click="activeTab = 'participants'" :class="activeTab === 'participants' ? 'bg-white text-indigo-600 shadow-sm' : 'text-gray-500 hover:text-gray-700'" class="px-5 sm:px-6 py-2.5 rounded-xl text-[9px] sm:text-[10px] font-black uppercase tracking-widest transition-all">
                        <i class="fas fa-users mr-2"></i> Confirmed
                    </button>
                    <button @click="activeTab = 'invitations'" :class="activeTab === 'invitations' ? 'bg-white text-indigo-600 shadow-sm' : 'text-gray-500 hover:text-gray-700'" class="px-5 sm:px-6 py-2.5 rounded-xl text-[9px] sm:text-[10px] font-black uppercase tracking-widest transition-all">
                        <i class="fas fa-envelope-open-text mr-2"></i> Invitations
                    </button>
                    @if(count($sessionGroups) > 0)
                        <button @click="activeTab = 'sessions'" :class="activeTab === 'sessions' ? 'bg-white text-indigo-600 shadow-sm' : 'text-gray-500 hover:text-gray-700'" class="px-5 sm:px-6 py-2.5 rounded-xl text-[9px] sm:text-[10px] font-black uppercase tracking-widest transition-all">
                            <i class="fas fa-calendar-alt mr-2"></i> Sessions
                        </button>
                        <button @click="activeTab = 'session_analytics'" :class="activeTab === 'session_analytics' ? 'bg-white text-indigo-600 shadow-sm' : 'text-gray-500 hover:text-gray-700'" class="px-5 sm:px-6 py-2.5 rounded-xl text-[9px] sm:text-[10px] font-black uppercase tracking-widest transition-all">
                            <i class="fas fa-chalkboard-teacher mr-2"></i> Session Analytics
                        </button>
                    @endif
                    @if($event->inquiryForm)
                        <button @click="activeTab = 'form_analytics'" :class="activeTab === 'form_analytics' ? 'bg-white text-indigo-600 shadow-sm' : 'text-gray-500 hover:text-gray-700'" class="px-5 sm:px-6 py-2.5 rounded-xl text-[9px] sm:text-[10px] font-black uppercase tracking-widest transition-all">
                            <i class="fas fa-file-signature mr-2"></i> Form Analytics
                        </button>
                    @endif
                </nav>
             </div>
        </div>

        <div class="flex flex-wrap items-center gap-4 sm:gap-6" x-show="activeTab === 'overview' || activeTab === 'invitations' || activeTab === 'participants' || activeTab === 'form_analytics'">
            {{-- Live Pulse Toggle --}}
            <div class="flex items-center justify-between sm:justify-start gap-4 px-5 py-3 sm:px-6 sm:py-4 bg-white rounded-[20px] border border-gray-100 shadow-sm w-full sm:w-auto" x-show="activeTab === 'overview'">
                <div class="flex flex-col items-start sm:items-end">
                    <span class="text-[9px] font-black {{ $isLiveMode ? 'text-emerald-500' : 'text-gray-400' }} uppercase tracking-widest">Live Pulse</span>
                    <span class="text-[8px] font-bold text-gray-300 uppercase tracking-tighter">{{ $isLiveMode ? 'Syncing Every 30s' : 'Static Mode' }}</span>
                </div>
                <label class="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox" wire:model.live="isLiveMode" class="sr-only peer">
                    <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-500"></div>
                </label>
            </div>

            <div class="flex items-center gap-3 w-full sm:w-auto" x-data="{ 
                copyLink() {
                    const link = '{{ route('public.report.show', $event->slug) }}';
                    navigator.clipboard.writeText(link);
                    Swal.fire({
                        icon: 'success',
                        title: 'Link Copied!',
                        text: 'Public Live Report link has been copied to clipboard.',
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 3000
                    });
                }
            }">
                <button @click="copyLink" class="flex-1 sm:flex-none px-4 sm:px-6 py-3 sm:py-4 bg-white text-indigo-600 rounded-[20px] font-black text-[9px] sm:text-[10px] uppercase tracking-widest border border-indigo-100 hover:bg-indigo-50 transition-all shadow-sm flex items-center justify-center gap-3 active:scale-95 group">
                    <i class="fas fa-share-alt group-hover:rotate-12 transition-transform"></i>
                    <span>Public Link</span>
                </button>

                <button wire:click="exportAll" wire:loading.attr="disabled" class="flex-1 sm:flex-none px-4 sm:px-8 py-3 sm:py-4 bg-gray-100 text-[#1a1235] rounded-[20px] font-black text-[9px] sm:text-[10px] uppercase tracking-widest hover:bg-gray-200 transition-all shadow-sm flex items-center justify-center gap-3 active:scale-95 group">
                    <i class="fas fa-file-excel text-green-600 group-hover:rotate-12 transition-transform" wire:loading.remove wire:target="exportAll"></i>
                    <i class="fas fa-spinner animate-spin" wire:loading wire:target="exportAll"></i>
                    <span>Recap</span>
                </button>

                <button wire:click="downloadPdfReport" wire:loading.attr="disabled" class="flex-1 sm:flex-none px-4 sm:px-8 py-3 sm:py-4 bg-[#1a1235] text-white rounded-[20px] font-black text-[9px] sm:text-[10px] uppercase tracking-widest hover:bg-indigo-700 transition-all shadow-2xl shadow-indigo-200 flex items-center justify-center gap-3 active:scale-95 group">
                    <i class="fas fa-file-pdf text-rose-400 group-hover:rotate-12 transition-transform" wire:loading.remove wire:target="downloadPdfReport"></i>
                    <i class="fas fa-spinner animate-spin" wire:loading wire:target="downloadPdfReport"></i>
                    <span>Download PDF</span>
                </button>
            </div>
        </div>
    </div>

    {{-- PARTICIPANTS TAB --}}
    <div x-show="activeTab === 'participants'" class="animate-fade-in" style="animation-delay: 0.1s">
        <div class="bg-white rounded-[2rem] sm:rounded-[3rem] shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-6 sm:p-10 border-b border-gray-50 bg-gray-50/30 flex flex-col lg:flex-row justify-between lg:items-center gap-6">
                <div>
                    <h3 class="text-xl font-black text-[#1a1235] uppercase tracking-tight">Confirmed Guests</h3>
                    <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest mt-1">Consolidated list of all registered guests and confirmed participants</p>
                </div>
                
                <div class="flex flex-wrap items-center gap-3">
                    {{-- Search Input --}}
                    <div class="relative min-w-[220px] flex-1 sm:flex-none">
                        <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                        <input type="text" wire:model.live.debounce.300ms="participantSearch" placeholder="Search name, email, phone..." 
                               class="w-full pl-10 pr-4 py-3 bg-white border border-gray-200 rounded-2xl text-[10px] font-bold uppercase tracking-widest focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all">
                    </div>
                    
                    {{-- Attendance Type Filter --}}
                    @if($event->type === 'hybrid')
                    <select wire:model.live="participantAttendanceType" class="px-4 py-3 bg-white border border-gray-200 rounded-2xl text-[10px] font-bold uppercase tracking-widest focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all">
                        <option value="all">All Attendance</option>
                        <option value="offline">Offline / In-Person</option>
                        <option value="online">Online / Virtual</option>
                    </select>
                    @endif

                    {{-- Check-in Status Filter --}}
                    <select wire:model.live="participantCheckinStatus" class="px-4 py-3 bg-white border border-gray-200 rounded-2xl text-[10px] font-bold uppercase tracking-widest focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all">
                        <option value="all">All Check-in</option>
                        <option value="checked_in">Checked In</option>
                        <option value="not_checked_in">Not Checked In</option>
                    </select>

                    <div class="px-5 py-3 bg-indigo-50 text-indigo-600 rounded-2xl text-[10px] font-black uppercase tracking-widest border border-indigo-100 whitespace-nowrap">
                        {{ $participants->total() }} Records Found
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                @php
                    $colspan = 5 + count($customFields);
                    if ($event->field_config['phone_number']['active'] ?? true) $colspan++;
                    if ($event->field_config['nama_instansi']['active'] ?? false) $colspan++;
                    if ($event->field_config['tipe_instansi']['active'] ?? false) $colspan++;
                    if ($event->field_config['jabatan']['active'] ?? false) $colspan++;
                    if ($event->field_config['alamat']['active'] ?? false) $colspan++;
                    if ($event->type === 'hybrid') $colspan++;
                    if ($event->field_config['tanda_tangan']['active'] ?? false) $colspan++;
                @endphp
                <table class="w-full">
                    <thead>
                        <tr class="bg-gray-50/50">
                            <th class="px-8 py-6 text-left text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">Guest Info</th>
                            <th class="px-8 py-6 text-left text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">Source</th>
                            
                            {{-- Standard Optional Fields Headers --}}
                            @if($event->field_config['phone_number']['active'] ?? true)
                                <th class="px-8 py-6 text-left text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">No. Handphone</th>
                            @endif
                            @if($event->field_config['nama_instansi']['active'] ?? false)
                                <th class="px-8 py-6 text-left text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">Nama Instansi</th>
                            @endif
                            @if($event->field_config['tipe_instansi']['active'] ?? false)
                                <th class="px-8 py-6 text-left text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">Tipe Instansi</th>
                            @endif
                            @if($event->field_config['jabatan']['active'] ?? false)
                                <th class="px-8 py-6 text-left text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">Jabatan</th>
                            @endif
                            @if($event->field_config['alamat']['active'] ?? false)
                                <th class="px-8 py-6 text-left text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">Alamat</th>
                            @endif
                            @if($event->type === 'hybrid')
                                <th class="px-8 py-6 text-left text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">Tipe Kehadiran</th>
                            @endif
                            @if($event->field_config['tanda_tangan']['active'] ?? false)
                                <th class="px-8 py-6 text-left text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">Tanda Tangan</th>
                            @endif

                            @foreach($customFields as $field)
                                @php
                                    $fieldLabel = $field['label'] ?? '';
                                    if (is_array($fieldLabel)) {
                                        $fieldLabel = $fieldLabel[app()->getLocale()] ?? $fieldLabel['en'] ?? $fieldLabel['id'] ?? reset($fieldLabel) ?? '';
                                    }
                                @endphp
                                <th class="px-8 py-6 text-left text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">{{ $fieldLabel }}</th>
                            @endforeach
                            <th class="px-8 py-6 text-center text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">Konfirmasi Kehadiran</th>
                            <th class="px-8 py-6 text-left text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">Check-in Logs</th>
                            <th class="px-8 py-6 text-left text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">Registered At</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse($participants as $p)
                            @php
                                $isInvitation = $p->submission && $p->submission->invitation_id;
                                $submissionData = $p->submission ? $p->submission->data : ($p->data ?: []);
                            @endphp
                            <tr class="hover:bg-indigo-50/20 transition-all group">
                                <td class="px-8 py-6">
                                    <div class="flex items-center gap-4">
                                        <div class="w-12 h-12 rounded-2xl bg-indigo-600 text-white flex items-center justify-center font-black text-lg shadow-lg shadow-indigo-100">
                                            {{ strtoupper(substr($p->name, 0, 1)) }}
                                        </div>
                                        <div>
                                            <h4 class="text-sm font-black text-[#1a1235] uppercase tracking-tight leading-none mb-1">{{ $p->name }}</h4>
                                            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">{{ $p->email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-8 py-6">
                                    @if($isInvitation)
                                        <span class="px-3 py-1 bg-purple-50 text-purple-600 text-[8px] font-black uppercase tracking-widest rounded-lg border border-purple-100">
                                            <i class="fas fa-envelope-open-text mr-1"></i> Invited
                                        </span>
                                    @else
                                        <span class="px-3 py-1 bg-blue-50 text-blue-600 text-[8px] font-black uppercase tracking-widest rounded-lg border border-blue-100">
                                            <i class="fas fa-globe mr-1"></i> Public
                                        </span>
                                    @endif
                                </td>

                                {{-- Standard Optional Fields Values --}}
                                @if($event->field_config['phone_number']['active'] ?? true)
                                    <td class="px-8 py-6 text-[10px] font-bold text-gray-600 uppercase tracking-widest">
                                        {{ $p->phone_number ?? '-' }}
                                    </td>
                                @endif
                                @if($event->field_config['nama_instansi']['active'] ?? false)
                                    <td class="px-8 py-6 text-[10px] font-bold text-gray-600 uppercase tracking-widest">
                                        {{ $submissionData['nama_instansi'] ?? $p->company }}
                                    </td>
                                @endif
                                @if($event->field_config['tipe_instansi']['active'] ?? false)
                                    <td class="px-8 py-6 text-[10px] font-bold text-gray-600 uppercase tracking-widest">
                                        @php
                                            $tipeInst = $submissionData['tipe_instansi'] ?? '-';
                                            if ($tipeInst === 'others' && !empty($submissionData['tipe_instansi_other'])) {
                                                $tipeInst = $submissionData['tipe_instansi_other'];
                                            }
                                        @endphp
                                        {{ $tipeInst }}
                                    </td>
                                @endif
                                @if($event->field_config['jabatan']['active'] ?? false)
                                    <td class="px-8 py-6 text-[10px] font-bold text-gray-600 uppercase tracking-widest">
                                        {{ $submissionData['jabatan'] ?? $p->job_title }}
                                    </td>
                                @endif
                                @if($event->field_config['alamat']['active'] ?? false)
                                    <td class="px-8 py-6 text-[10px] font-bold text-gray-600 uppercase tracking-widest">
                                        {{ $submissionData['alamat'] ?? '-' }}
                                    </td>
                                @endif
                                @if($event->type === 'hybrid')
                                    <td class="px-8 py-6 text-[10px] font-bold text-gray-600 uppercase tracking-widest">
                                        {{ ucfirst($p->attendance_type ?? $event->type) }}
                                    </td>
                                @endif
                                @if($event->field_config['tanda_tangan']['active'] ?? false)
                                    <td class="px-8 py-6">
                                        @php
                                            $sigVal = $submissionData['tanda_tangan'] ?? null;
                                            $isSig = $sigVal === '[Digital Signature Attached]';
                                            $sigUrl = null;
                                            if ($isSig && $p->submission) {
                                                $sigMedia = $p->submission->getMedia('attachments')->first(function($m) {
                                                    return str_contains(strtolower($m->name), 'signature_tanda_tangan') || 
                                                           str_contains(strtolower($m->file_name), 'signature_tanda_tangan');
                                                });
                                                $sigUrl = $sigMedia ? $sigMedia->getUrl() : null;
                                            }
                                        @endphp
                                        @if($isSig && $sigUrl)
                                            <div class="w-24 h-12 bg-gray-50 rounded-lg border border-gray-100 flex items-center justify-center overflow-hidden p-1">
                                                <img src="{{ $sigUrl }}" class="max-h-full max-w-full object-contain" alt="Signature">
                                            </div>
                                        @else
                                            <span class="text-gray-300 italic text-[9px]">No Signature</span>
                                        @endif
                                    </td>
                                @endif

                                @foreach($customFields as $field)
                                    <td class="px-8 py-6">
                                        @php
                                            $val = $submissionData[$field['name']] ?? '-';
                                            $fieldName = $field['name'];
                                        @endphp
                                        
                                        @if(($val === '[Digital Signature Attached]' || str_contains($fieldName, 'signature')) && $p->submission)
                                            @php
                                                $signature = $p->submission->getMedia('attachments')->first(function($m) use ($fieldName) {
                                                    return str_contains(strtolower($m->name), 'signature_' . strtolower($fieldName)) || 
                                                           str_contains(strtolower($m->file_name), 'signature_' . strtolower($fieldName));
                                                });
                                            @endphp
                                            @if($signature)
                                                <div class="w-24 h-12 bg-gray-50 rounded-lg border border-gray-100 flex items-center justify-center overflow-hidden p-1">
                                                    <img src="{{ $signature->getUrl() }}" class="max-h-full max-w-full object-contain" alt="Signature">
                                                </div>
                                            @else
                                                <span class="text-gray-300 italic text-[9px]">Signature Not Found</span>
                                            @endif
                                        @elseif(($field['type'] === 'image' || $field['type'] === 'file' || $val === '[File Attached]') && $p->submission)
                                            @php
                                                // 1. Coba cari yang namanya mengandung fieldName (Untuk data baru)
                                                $media = $p->submission->getMedia('attachments')->first(function($m) use ($fieldName) {
                                                    return str_contains(strtolower($m->name), strtolower($fieldName)) || 
                                                           str_contains(strtolower($m->file_name), strtolower($fieldName));
                                                });

                                                // 2. Fallback: Jika tidak ketemu dan ini data lama, cari berdasarkan tipe (hanya jika data teks-nya kosong atau '-' atau '[File Attached]')
                                                if (!$media && ($val === '-' || $val === '[File Attached]' || empty($val))) {
                                                    $media = $p->submission->getMedia('attachments')->first(function($m) use ($field) {
                                                        // Lewati tanda tangan
                                                        if (str_contains($m->name, 'signature_')) return false;

                                                        if ($field['type'] === 'image') {
                                                            return str_contains($m->mime_type, 'image');
                                                        }
                                                        // Untuk field 'file', ambil yang bukan image (atau apa saja jika tidak ada image)
                                                        return !str_contains($m->mime_type, 'image');
                                                    });
                                                }
                                            @endphp
                                            @if($media)
                                                @if(str_contains($media->mime_type, 'image'))
                                                    <a href="{{ $media->getUrl() }}" target="_blank" class="w-10 h-10 rounded-lg overflow-hidden border border-gray-200 block hover:border-indigo-600 transition-all">
                                                        <img src="{{ $media->getUrl() }}" class="w-full h-full object-cover" alt="Upload">
                                                    </a>
                                                @else
                                                    <a href="{{ $media->getUrl() }}" target="_blank" class="px-3 py-1.5 bg-gray-50 text-gray-600 text-[8px] font-black uppercase rounded-lg border border-gray-200 hover:bg-indigo-600 hover:text-white transition-all inline-flex items-center gap-2">
                                                        <i class="fas fa-download"></i> Download
                                                    </a>
                                                @endif
                                            @else
                                                <span class="text-gray-400 font-bold text-[10px]">{{ ($val === '-' || empty($val)) ? 'No File' : (is_array($val) ? implode(', ', $val) : $val) }}</span>
                                            @endif
                                        @else
                                            <span class="text-[10px] font-bold text-gray-600 uppercase tracking-widest">
                                                {{ is_array($val) ? implode(', ', array_map(fn($v) => is_array($v) ? implode(', ', $v) : $v, $val)) : $val }}
                                            </span>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="px-8 py-6 text-center">
                                    @if($p->reconfirmation_status === 'attending')
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-emerald-50 text-emerald-600 text-[8px] font-black uppercase tracking-widest rounded-lg border border-emerald-100">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Hadir
                                        </span>
                                    @elseif($p->reconfirmation_status === 'unable')
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-red-50 text-red-600 text-[8px] font-black uppercase tracking-widest rounded-lg border border-red-100">
                                            <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span> Berhalangan
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-gray-50 text-gray-400 text-[8px] font-black uppercase tracking-widest rounded-lg border border-gray-100">
                                            <span class="w-1.5 h-1.5 rounded-full bg-gray-300"></span> Belum Konfirmasi
                                        </span>
                                    @endif
                                </td>
                                <td class="px-8 py-6">
                                    <div class="flex flex-col gap-1.5 min-w-[170px]">
                                        @forelse($p->checkinLogs as $log)
                                            @if($log->status === 'rejected')
                                                <div class="px-3 py-1.5 bg-rose-50 text-rose-800 rounded-xl border border-rose-100 flex flex-col gap-0.5 shadow-sm" title="{{ $log->notes }}">
                                                    <div class="flex items-center justify-between gap-2 font-bold">
                                                        <span class="flex items-center gap-1 text-[9px] text-rose-700">
                                                            <i class="fas fa-calendar-times text-[8px] text-rose-500"></i>
                                                            {{ \Carbon\Carbon::parse($log->checkin_time)->format('d M Y') }}
                                                        </span>
                                                        <span class="text-[8px] font-black text-rose-700 bg-rose-100/80 px-1.5 py-0.5 rounded">
                                                            {{ \Carbon\Carbon::parse($log->checkin_time)->format('H:i') }}
                                                        </span>
                                                    </div>
                                                    <div class="flex items-center justify-between gap-1 mt-0.5">
                                                        <span class="text-[8px] font-black uppercase tracking-tight text-rose-900 truncate">
                                                            <i class="fas fa-ban text-[7px] text-rose-500 mr-0.5"></i>
                                                            {{ $log->session ? $log->session->getTranslation('title', app()->getLocale()) : 'Main Event' }}
                                                        </span>
                                                        <span class="px-1.5 py-0.2 bg-rose-200/80 text-rose-800 rounded text-[7px] font-black uppercase">Ditolak</span>
                                                    </div>
                                                    @if($log->notes)
                                                        <span class="text-[7.5px] font-semibold text-rose-600/90 leading-tight line-clamp-1" title="{{ $log->notes }}">
                                                            {{ $log->notes }}
                                                        </span>
                                                    @endif
                                                </div>
                                            @else
                                                <div class="px-3 py-1.5 bg-emerald-50 text-emerald-800 rounded-xl border border-emerald-100 flex flex-col gap-0.5 shadow-sm">
                                                    <div class="flex items-center justify-between gap-2 font-bold">
                                                        <span class="flex items-center gap-1 text-[9px]">
                                                            <i class="fas fa-calendar-day text-[8px] text-emerald-600"></i>
                                                            {{ \Carbon\Carbon::parse($log->checkin_time)->format('d M Y') }}
                                                        </span>
                                                        <span class="text-[8px] font-black text-emerald-700 bg-emerald-100/70 px-1.5 py-0.5 rounded">
                                                            {{ \Carbon\Carbon::parse($log->checkin_time)->format('H:i') }}
                                                        </span>
                                                    </div>
                                                    <div class="text-[8px] font-black uppercase tracking-tight text-emerald-900 truncate">
                                                        <i class="fas fa-tag text-[7px] text-emerald-500 mr-0.5"></i>
                                                        {{ $log->session ? $log->session->getTranslation('title', app()->getLocale()) : 'Main Event' }}
                                                    </div>
                                                </div>
                                            @endif
                                        @empty
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-gray-50 text-gray-400 text-[8px] font-black uppercase tracking-widest rounded-lg border border-gray-100">
                                                <span class="w-1.5 h-1.5 rounded-full bg-gray-300"></span> Belum Check-in
                                            </span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="px-8 py-6">
                                    <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                                        {{ $p->created_at->format('d M Y, H:i') }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $colspan }}" class="py-32 text-center opacity-30">
                                    <i class="fas fa-users-slash text-6xl mb-6 block"></i>
                                    <p class="text-xs font-black uppercase tracking-[0.5em]">No confirmed guests found</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($participants->hasPages())
                <div class="p-8 border-t border-gray-50 bg-gray-50/20">
                    {{ $participants->links() }}
                </div>
            @endif
        </div>
    </div>

    {{-- INVITATIONS TAB --}}
    <div x-show="activeTab === 'invitations'" class="animate-fade-in" style="animation-delay: 0.1s">
        <div class="bg-white rounded-[2rem] sm:rounded-[3rem] shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-6 sm:p-10 border-b border-gray-50 bg-gray-50/30 flex flex-col lg:flex-row justify-between lg:items-center gap-6">
                <div>
                    <h3 class="text-xl font-black text-[#1a1235] uppercase tracking-tight">Guest Invitation List</h3>
                    <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest mt-1">Real-time status tracking for all invited guests</p>
                </div>
                
                <div class="flex flex-wrap items-center gap-4">
                    <div class="relative min-w-[240px]">
                        <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                        <input type="text" wire:model.live.debounce.300ms="invitationSearch" placeholder="Search name, email, or company..." 
                               class="w-full pl-10 pr-4 py-3 bg-white border border-gray-200 rounded-2xl text-[10px] font-bold uppercase tracking-widest focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all">
                    </div>
                    
                    <select wire:model.live="invitationStatus" class="px-4 py-3 bg-white border border-gray-200 rounded-2xl text-[10px] font-bold uppercase tracking-widest focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all">
                        <option value="all">All Status</option>
                        <option value="pending">Pending</option>
                        <option value="confirmed">Confirmed</option>
                        <option value="represented">Represented</option>
                        <option value="declined">Declined</option>
                    </select>

                    <button wire:click="exportAllInvitations" class="px-6 py-3 bg-white text-indigo-600 rounded-2xl text-[10px] font-black uppercase tracking-widest border border-indigo-100 hover:bg-indigo-50 transition-all flex items-center gap-2">
                        <i class="fas fa-download"></i> Export All
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-gray-50/50">
                            <th class="px-8 py-6 text-left text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">Guest Info</th>
                            <th class="px-8 py-6 text-left text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">Company / Position</th>
                            <th class="px-8 py-6 text-center text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">Status</th>
                            <th class="px-8 py-6 text-center text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">Delivery</th>
                            <th class="px-8 py-6 text-left text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">Last Response</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse($invitations as $inv)
                            <tr class="hover:bg-indigo-50/20 transition-all group">
                                <td class="px-8 py-6">
                                    <div class="flex items-center gap-4">
                                        <div class="w-10 h-10 rounded-xl bg-gray-50 flex items-center justify-center text-gray-400 group-hover:bg-indigo-600 group-hover:text-white transition-all font-black text-sm">
                                            {{ strtoupper(substr($inv->name, 0, 1)) }}
                                        </div>
                                        <div>
                                            <h4 class="text-sm font-black text-[#1a1235] uppercase tracking-tight leading-none mb-1">{{ $inv->name }}</h4>
                                            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">{{ $inv->email ?: 'No Email' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-8 py-6">
                                    <div class="flex flex-col">
                                        <span class="text-[10px] font-black text-[#1a1235] uppercase tracking-tight">{{ $inv->company ?: 'N/A' }}</span>
                                        <span class="text-[9px] font-bold text-gray-400 uppercase tracking-widest">{{ $inv->category ?: 'Uncategorized' }}</span>
                                    </div>
                                </td>
                                <td class="px-8 py-6 text-center">
                                    @php
                                        $statusColors = [
                                            'pending' => ['bg' => 'amber-50', 'text' => 'amber-600', 'border' => 'amber-100', 'icon' => 'fa-clock'],
                                            'confirmed' => ['bg' => 'emerald-50', 'text' => 'emerald-600', 'border' => 'emerald-100', 'icon' => 'fa-check-circle'],
                                            'represented' => ['bg' => 'indigo-50', 'text' => 'indigo-600', 'border' => 'indigo-100', 'icon' => 'fa-user-friends'],
                                            'declined' => ['bg' => 'rose-50', 'text' => 'rose-600', 'border' => 'rose-100', 'icon' => 'fa-times-circle'],
                                        ];
                                        $sc = $statusColors[$inv->status] ?? $statusColors['pending'];
                                    @endphp
                                    <span class="px-3 py-1 bg-{{ $sc['bg'] }} text-{{ $sc['text'] }} text-[8px] font-black uppercase tracking-widest rounded-lg border border-{{ $sc['border'] }} inline-flex items-center gap-1.5">
                                        <i class="fas {{ $sc['icon'] }}"></i> {{ $inv->status }}
                                    </span>
                                </td>
                                <td class="px-8 py-6">
                                    <div class="flex items-center justify-center gap-3">
                                        <div class="flex flex-col items-center gap-1">
                                            <i class="fas fa-envelope text-xs {{ $inv->is_sent_email ? 'text-emerald-500' : 'text-gray-200' }}" title="Email Sent"></i>
                                            @if($inv->email_sent_at)
                                                <span class="text-[7px] font-bold text-gray-300">{{ $inv->email_sent_at->format('d/m') }}</span>
                                            @endif
                                        </div>
                                        <div class="w-[1px] h-4 bg-gray-100"></div>
                                        <div class="flex flex-col items-center gap-1">
                                            <i class="fab fa-whatsapp text-xs {{ $inv->is_sent_whatsapp ? 'text-emerald-500' : 'text-gray-200' }}" title="WhatsApp Sent"></i>
                                            @if($inv->whatsapp_sent_at)
                                                <span class="text-[7px] font-bold text-gray-300">{{ $inv->whatsapp_sent_at->format('d/m') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-8 py-6">
                                    @if($inv->responded_at)
                                        <span class="text-[10px] font-bold text-gray-600 uppercase tracking-widest">
                                            {{ $inv->responded_at->format('d M Y, H:i') }}
                                        </span>
                                    @else
                                        <span class="text-[10px] font-bold text-gray-300 uppercase tracking-widest italic">Awaiting Response</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-32 text-center opacity-30">
                                    <i class="fas fa-envelope-open-text text-6xl mb-6 block"></i>
                                    <p class="text-xs font-black uppercase tracking-[0.5em]">No invitations found</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($invitations->hasPages())
                <div class="p-8 border-t border-gray-50 bg-gray-50/20">
                    {{ $invitations->links() }}
                </div>
            @endif
        </div>
    </div>

    {{-- SESSIONS TAB --}}
    @if(count($sessionGroups) > 0)
    <div x-show="activeTab === 'sessions'" class="animate-fade-in" style="animation-delay: 0.1s">
        <div class="space-y-8">
            @foreach($sessionGroups as $group)
                <div class="bg-white rounded-[2rem] sm:rounded-[3rem] shadow-sm border border-gray-100 overflow-hidden">
                    <div class="p-6 sm:p-10 border-b border-gray-50 bg-gray-50/30">
                        <span class="px-3 py-1 bg-indigo-50 text-indigo-600 text-[9px] font-black uppercase tracking-widest rounded-lg mb-2 inline-block">
                            {{ $group->selection_type === 'single' ? 'Single Choice Group' : 'Multiple Choices Group' }}
                            @if($group->is_required)
                                <span class="ml-1 text-red-500 font-bold">* Required</span>
                            @endif
                        </span>
                        <h3 class="text-xl font-black text-[#1a1235] uppercase tracking-tight">{{ $group->name }}</h3>
                    </div>

                    <div class="p-6 sm:p-10 grid grid-cols-1 md:grid-cols-2 gap-6">
                        @foreach($group->sessions as $session)
                            <div class="p-6 bg-gray-50 rounded-[2rem] border border-gray-100 flex flex-col justify-between hover:border-indigo-200 transition-all duration-300">
                                <div>
                                    <div class="flex items-center justify-between gap-4 mb-4">
                                        <span class="text-[9px] font-black text-gray-400 uppercase tracking-widest">
                                            @if($session->start_time)
                                                {{ $session->start_time->format('d M Y, H:i') }} - {{ $session->end_time ? $session->end_time->format('H:i') : 'End' }}
                                            @else
                                                Time Unscheduled
                                            @endif
                                        </span>
                                        @if($session->room_name)
                                            <span class="px-2.5 py-1 bg-white text-[#1a1235] text-[8px] font-black uppercase tracking-widest rounded-lg border border-gray-100">
                                                <i class="fas fa-map-marker-alt text-indigo-500 mr-1"></i> {{ $session->room_name }}
                                            </span>
                                        @endif
                                    </div>
                                    
                                    <h4 class="text-base font-black text-[#1a1235] uppercase tracking-tight mb-2">
                                        {{ $session->getTranslation('title', app()->getLocale()) }}
                                    </h4>
                                    
                                    @if($session->getTranslation('description', app()->getLocale()))
                                        <p class="text-xs text-gray-400 font-medium leading-relaxed mb-6">
                                            {{ $session->getTranslation('description', app()->getLocale()) }}
                                        </p>
                                    @endif
                                </div>

                                <div class="space-y-4 pt-4 border-t border-gray-100">
                                    {{-- Offline Quota and Count --}}
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center gap-2">
                                            <div class="w-2 h-2 rounded-full bg-teal-500"></div>
                                            <span class="text-[9px] font-black text-gray-400 uppercase tracking-widest">Offline / On-Site Seats</span>
                                        </div>
                                        <div class="text-right">
                                            <span class="text-xs font-black text-[#1a1235]">
                                                {{ $session->offline_count }}
                                                @if($session->quota > -1)
                                                    <span class="text-gray-300 font-medium">/ {{ $session->quota }}</span>
                                                @else
                                                    <span class="text-gray-300 font-medium">/ Unlimited</span>
                                                @endif
                                            </span>
                                        </div>
                                    </div>

                                    {{-- Online Quota and Count --}}
                                    @if($session->platform || !empty($session->meeting_info['online_quota']))
                                        <div class="flex items-center justify-between">
                                            <div class="flex items-center gap-2">
                                                <div class="w-2 h-2 rounded-full bg-indigo-500"></div>
                                                <span class="text-[9px] font-black text-gray-400 uppercase tracking-widest">Online / Webinar ({{ $session->platform ?: 'Virtual' }})</span>
                                            </div>
                                            <div class="text-right">
                                                <span class="text-xs font-black text-[#1a1235]">
                                                    {{ $session->online_count }}
                                                    @if(!empty($session->meeting_info['limit_online']) && !empty($session->meeting_info['online_quota']))
                                                        <span class="text-gray-300 font-medium">/ {{ $session->meeting_info['online_quota'] }}</span>
                                                    @else
                                                        <span class="text-gray-300 font-medium">/ Unlimited</span>
                                                    @endif
                                                </span>
                                            </div>
                                        </div>
                                    @endif

                                    {{-- Total Registrations & Check-In Counters --}}
                                    <div class="grid grid-cols-2 gap-3 pt-2">
                                        <div class="p-3.5 bg-white rounded-2xl border border-indigo-100 shadow-xs flex flex-col justify-between">
                                            <div class="flex items-center justify-between">
                                                <span class="text-[8px] font-black text-gray-400 uppercase tracking-widest">Registered</span>
                                                <i class="fas fa-users text-indigo-400 text-[10px]"></i>
                                            </div>
                                            <span class="text-sm font-black text-indigo-600 mt-1">{{ $session->total_registrations_count }}</span>
                                        </div>
                                        <div class="p-3.5 bg-white rounded-2xl border border-emerald-100 shadow-xs flex flex-col justify-between">
                                            <div class="flex items-center justify-between">
                                                <span class="text-[8px] font-black text-emerald-600 uppercase tracking-widest">Check-In</span>
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            </div>
                                            <div class="flex items-baseline justify-between mt-1">
                                                <span class="text-sm font-black text-emerald-700">{{ $session->checkin_count ?? 0 }}</span>
                                                <span class="text-[9px] font-black text-emerald-600">
                                                    {{ $session->total_registrations_count > 0 ? round((($session->checkin_count ?? 0) / $session->total_registrations_count) * 100, 1) : 0 }}%
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- SESSION ANALYTICS TAB --}}
    @if(count($sessionGroups) > 0)
    <div x-show="activeTab === 'session_analytics'" class="animate-fade-in" style="animation-delay: 0.1s"
         x-data="{ 
             visibleColumns: {
                 @foreach($customFields as $field)
                     '{{ $field['name'] }}': true,
                 @endforeach
             }
         }">
        <div class="bg-white rounded-[2rem] sm:rounded-[3rem] shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-6 sm:p-10 border-b border-gray-50 bg-gray-50/30 flex flex-col sm:flex-row justify-between sm:items-center gap-6">
                <div>
                    <h3 class="text-xl font-black text-[#1a1235] uppercase tracking-tight">Session Analytics / Analisis Sesi</h3>
                    <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest mt-1">Detailed list of attendees registered for a specific Event Class or Session</p>
                </div>
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-4 w-full sm:w-auto">
                    {{-- Session Selector Dropdown --}}
                    <div class="relative w-full sm:w-80">
                        <select wire:model.live="selectedSessionId" class="w-full bg-[#f8fafc] border border-gray-200 text-sm font-bold text-[#1a1235] px-5 py-3 rounded-2xl appearance-none focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-all">
                            @foreach($sessionGroups as $group)
                                <optgroup label="{{ $group->name }}">
                                    @foreach($group->sessions as $session)
                                        <option value="{{ $session->id }}">
                                            {{ $session->getTranslation('title', app()->getLocale()) }} 
                                            ({{ $session->start_time ? $session->start_time->format('d M, H:i') : 'No Time' }})
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-4 text-gray-400">
                            <i class="fas fa-chevron-down text-xs"></i>
                        </div>
                    </div>

                    <div class="px-6 py-3 bg-indigo-50 text-indigo-600 rounded-2xl text-[10px] font-black uppercase tracking-widest border border-indigo-100 whitespace-nowrap text-center sm:text-left">
                        {{ count($sessionRegistrations ?? []) }} Registered
                    </div>
                </div>
            </div>

            @if(count($customFields) > 0)
                {{-- Column Filter Checkboxes Dashboard --}}
                <div class="px-6 sm:px-10 py-4 border-b border-gray-100 bg-[#fbfcfd] flex flex-wrap items-center gap-4">
                    <span class="text-[9px] font-black text-gray-400 uppercase tracking-widest flex items-center gap-1.5">
                        <i class="fas fa-filter text-indigo-500"></i> Column Filter / Saring Kolom:
                    </span>
                    <div class="flex flex-wrap gap-2">
                        @foreach($customFields as $field)
                            @php
                                $fieldLabel = $field['label'] ?? '';
                                if (is_array($fieldLabel)) {
                                    $fieldLabel = $fieldLabel[app()->getLocale()] ?? $fieldLabel['en'] ?? $fieldLabel['id'] ?? reset($fieldLabel) ?? '';
                                }
                            @endphp
                            <label class="inline-flex items-center gap-2 px-3 py-1.5 bg-white rounded-xl border border-gray-200 cursor-pointer hover:border-indigo-300 transition-all text-[10px] font-bold text-[#1a1235]">
                                <input type="checkbox" x-model="visibleColumns['{{ $field['name'] }}']" class="rounded text-indigo-600 focus:ring-indigo-500 border-gray-200 w-3.5 h-3.5">
                                <span>{{ $fieldLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif

            @if(count($sessionFormStats) > 0 && count($sessionRegistrations ?? []) > 0)
                {{-- Session-specific Visual Analytics Section --}}
                <div class="px-6 sm:px-10 py-8 border-b border-gray-100 bg-gray-50/10">
                    <h4 class="text-xs font-black text-[#1a1235] uppercase tracking-widest mb-6 flex items-center gap-2">
                        <i class="fas fa-chart-pie text-indigo-500"></i> Session Fields Visual Analytics / Analisis Visual Sesi
                    </h4>
                    <div class="grid grid-cols-1 xl:grid-cols-2 gap-8">
                        @foreach($sessionFormStats as $fieldName => $stats)
                            @php
                                $fieldLabel = $stats['label'];
                                if (is_array($fieldLabel)) {
                                    $fieldLabel = $fieldLabel[app()->getLocale()] ?? $fieldLabel['en'] ?? $fieldLabel['id'] ?? reset($fieldLabel) ?? '';
                                }
                            @endphp
                            <div x-show="visibleColumns['{{ $fieldName }}']" class="p-6 bg-white rounded-2xl border border-gray-100 shadow-sm flex flex-col justify-between">
                                <div>
                                    <h5 class="text-xs font-black text-[#1a1235] uppercase tracking-tight mb-4 border-b border-gray-50 pb-2">{{ $fieldLabel }}</h5>
                                    
                                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
                                        {{-- Left: Progress bars --}}
                                        <div class="lg:col-span-7 space-y-3">
                                            @php
                                                $total = $stats['total_responses'] ?: 1;
                                            @endphp
                                            @foreach($stats['options'] as $key => $opt)
                                                @php
                                                    $optLabel = $opt['label'];
                                                    if (is_array($optLabel)) {
                                                        $optLabel = $optLabel[app()->getLocale()] ?? $optLabel['en'] ?? $optLabel['id'] ?? reset($optLabel) ?? '';
                                                    }
                                                    $percent = round(($opt['count'] / $total) * 100, 1);
                                                @endphp
                                                <div class="space-y-1">
                                                    <div class="flex justify-between items-center text-[10px] font-bold">
                                                        <span class="text-gray-500 uppercase tracking-wider">{{ $optLabel }}</span>
                                                        <span class="text-[#1a1235]">{{ $opt['count'] }} ({{ $percent }}%)</span>
                                                    </div>
                                                    <div class="w-full h-2 bg-gray-100 rounded-full overflow-hidden">
                                                        <div class="h-full bg-indigo-600 rounded-full transition-all duration-500" style="width: {{ $percent }}%"></div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>

                                        {{-- Right: Donut Chart --}}
                                        <div class="lg:col-span-5 flex flex-col items-center">
                                            @php
                                                $labels = [];
                                                $series = [];
                                                foreach($stats['options'] as $key => $opt) {
                                                    $optLabel = $opt['label'];
                                                    if (is_array($optLabel)) {
                                                        $optLabel = $optLabel[app()->getLocale()] ?? $optLabel['en'] ?? $optLabel['id'] ?? reset($optLabel) ?? '';
                                                    }
                                                    $labels[] = $optLabel;
                                                    $series[] = $opt['count'];
                                                }
                                                $chartId = 'session-chart-' . $selectedSessionId . '-' . md5($fieldName);
                                            @endphp
                                            <div wire:ignore wire:key="session-chart-{{ $selectedSessionId }}-{{ $fieldName }}-{{ md5(json_encode($series)) }}" x-init="$el.innerHTML = ''; window.renderFormChart($el, {{ json_encode($series) }}, {{ json_encode($labels) }})" class="w-full max-w-[200px] min-h-[160px] flex items-center justify-center"></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="mt-4 pt-3 border-t border-gray-50 flex justify-between items-center text-[8px] font-black text-gray-400 uppercase tracking-widest">
                                    <span>Total Responded</span>
                                    <span>{{ $stats['total_responses'] }} responses</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-gray-50/50">
                            <th class="px-8 py-6 text-left text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">Guest Info</th>
                            <th class="px-8 py-6 text-left text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">Ticket Tier</th>
                            <th class="px-8 py-6 text-left text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">Attendance</th>
                            @foreach($customFields as $field)
                                @php
                                    $fieldLabel = $field['label'] ?? '';
                                    if (is_array($fieldLabel)) {
                                        $fieldLabel = $fieldLabel[app()->getLocale()] ?? $fieldLabel['en'] ?? $fieldLabel['id'] ?? reset($fieldLabel) ?? '';
                                    }
                                @endphp
                                <th x-show="visibleColumns['{{ $field['name'] }}']" class="px-8 py-6 text-left text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">{{ $fieldLabel }}</th>
                            @endforeach
                            <th class="px-8 py-6 text-center text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">Session Check-In</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse($sessionRegistrations ?? [] as $p)
                            @php
                                $submissionData = $p->submission ? $p->submission->data : ($p->data ?: []);
                                $checkinLog = $p->checkinLogs->first();
                            @endphp
                            <tr class="hover:bg-indigo-50/20 transition-all group">
                                <td class="px-8 py-6">
                                    <div class="flex items-center gap-4">
                                        <div class="w-10 h-10 rounded-2xl bg-indigo-600 text-white flex items-center justify-center font-black text-base shadow-md shadow-indigo-100">
                                            {{ strtoupper(substr($p->name, 0, 1)) }}
                                        </div>
                                        <div>
                                            <h4 class="text-xs font-black text-[#1a1235] uppercase tracking-tight leading-none mb-1">{{ $p->name }}</h4>
                                            <p class="text-[9px] font-bold text-gray-400 uppercase tracking-widest">{{ $p->email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-8 py-6">
                                    <span class="text-xs font-bold text-gray-600">
                                        {{ $p->ticketTier ? $p->ticketTier->name : 'General Admission' }}
                                    </span>
                                </td>
                                <td class="px-8 py-6">
                                    @if(($p->attendance_type ?: 'offline') === 'online')
                                        <span class="px-2.5 py-1 bg-indigo-50 text-indigo-600 text-[8px] font-black uppercase tracking-widest rounded-lg border border-indigo-100">
                                            <i class="fas fa-video mr-1"></i> Online
                                        </span>
                                    @else
                                        <span class="px-2.5 py-1 bg-teal-50 text-teal-600 text-[8px] font-black uppercase tracking-widest rounded-lg border border-teal-100">
                                            <i class="fas fa-users mr-1"></i> Offline
                                        </span>
                                    @endif
                                </td>
                                @foreach($customFields as $field)
                                    <td x-show="visibleColumns['{{ $field['name'] }}']" class="px-8 py-6">
                                        @php
                                            $val = $submissionData[$field['name']] ?? '-';
                                            $fieldName = $field['name'];
                                        @endphp
                                        
                                        @if(($val === '[Digital Signature Attached]' || str_contains($fieldName, 'signature')) && $p->submission)
                                            @php
                                                $signature = $p->submission->getMedia('attachments')->first(function($m) use ($fieldName) {
                                                    return str_contains(strtolower($m->name), 'signature_' . strtolower($fieldName)) || 
                                                           str_contains(strtolower($m->file_name), 'signature_' . strtolower($fieldName));
                                                });
                                            @endphp
                                            @if($signature)
                                                <div class="w-20 h-10 bg-gray-50 rounded-lg border border-gray-100 flex items-center justify-center overflow-hidden p-1">
                                                    <img src="{{ $signature->getUrl() }}" alt="Signature" class="max-h-full max-w-full object-contain">
                                                </div>
                                            @else
                                                <span class="text-xs font-bold text-gray-400">Attached</span>
                                            @endif
                                        @elseif(is_array($val))
                                            <div class="flex flex-wrap gap-1">
                                                @foreach($val as $item)
                                                    <span class="px-2 py-0.5 bg-gray-100 text-gray-600 text-[9px] font-bold rounded">{{ $item }}</span>
                                                @endforeach
                                            </div>
                                        @else
                                            <span class="text-xs font-bold text-[#1a1235]">{{ $val }}</span>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="px-8 py-6 text-center">
                                    @if($checkinLog)
                                        <div class="flex flex-col items-center">
                                            <span class="px-2.5 py-1 bg-emerald-50 text-emerald-600 text-[8px] font-black uppercase tracking-widest rounded-lg border border-emerald-100 inline-block mb-1">
                                                <i class="fas fa-check-circle mr-1"></i> Present
                                            </span>
                                            <span class="text-[8px] text-gray-400 font-medium">
                                                {{ \Carbon\Carbon::parse($checkinLog->checkin_time)->format('H:i') }}
                                            </span>
                                        </div>
                                    @else
                                        <span class="px-2.5 py-1 bg-gray-50 text-gray-400 text-[8px] font-black uppercase tracking-widest rounded-lg border border-gray-100 inline-block">
                                            <i class="fas fa-times-circle mr-1"></i> Absent
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td :colspan="4 + Object.values(visibleColumns).filter(Boolean).length" class="px-8 py-16 text-center text-gray-400 font-bold uppercase tracking-widest">
                                    No participants registered for this session
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif

    <div x-show="activeTab === 'overview'" class="animate-fade-in">
        {{-- 2. Core Pulse Metrics (Top Bar) --}}
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-10">
            {{-- Card 1: Total Invited --}}
            <div class="bg-white p-6 sm:p-8 rounded-[2rem] sm:rounded-[2.5rem] border border-gray-100 shadow-sm relative overflow-hidden group hover:shadow-xl transition-all duration-500 flex flex-col justify-between">
                <div class="absolute -right-4 -bottom-4 opacity-[0.03] group-hover:scale-125 transition-transform duration-700">
                    <i class="fas fa-database text-8xl"></i>
                </div>
                <div class="flex flex-col gap-1 relative z-10">
                    <span class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Total Invited</span>
                    <h4 class="text-3xl font-black text-[#1a1235] tracking-tighter">{{ $conversionMetrics['invited'] }}</h4>
                    <span class="text-[9px] font-bold text-slate-500 uppercase tracking-widest mt-1">Database Size</span>
                </div>
            </div>

            {{-- Card 2: Registered (with Offline & Online breakdown) --}}
            <div class="bg-white p-6 sm:p-8 rounded-[2rem] sm:rounded-[2.5rem] border border-gray-100 shadow-sm relative overflow-hidden group hover:shadow-xl transition-all duration-500 flex flex-col justify-between">
                <div class="absolute -right-4 -bottom-4 opacity-[0.03] group-hover:scale-125 transition-transform duration-700">
                    <i class="fas fa-id-card text-8xl"></i>
                </div>
                <div class="flex flex-col gap-1 relative z-10">
                    <span class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Registered</span>
                    <h4 class="text-3xl font-black text-[#1a1235] tracking-tighter">{{ $conversionMetrics['registered'] }}</h4>
                    <span class="text-[9px] font-bold text-indigo-500 uppercase tracking-widest mt-0.5">Confirmed Seats</span>
                </div>
                <div class="flex items-center gap-1.5 mt-3 pt-2.5 border-t border-gray-100/80 flex-wrap relative z-10">
                    <span class="px-2 py-0.5 bg-teal-50 text-teal-700 rounded-lg text-[9px] font-black uppercase tracking-wider border border-teal-100 flex items-center gap-1">
                        <i class="fas fa-users text-[8px] text-teal-500"></i> Offline: {{ $conversionMetrics['registered_offline'] ?? $totalOfflineRegistrations }}
                    </span>
                    <span class="px-2 py-0.5 bg-indigo-50 text-indigo-700 rounded-lg text-[9px] font-black uppercase tracking-wider border border-indigo-100 flex items-center gap-1">
                        <i class="fas fa-video text-[8px] text-indigo-500"></i> Online: {{ $conversionMetrics['registered_online'] ?? $totalOnlineRegistrations }}
                    </span>
                </div>
            </div>

            {{-- Card 3: Actual Attendees (with Offline & Online breakdown) --}}
            <div class="bg-white p-6 sm:p-8 rounded-[2rem] sm:rounded-[2.5rem] border border-gray-100 shadow-sm relative overflow-hidden group hover:shadow-xl transition-all duration-500 flex flex-col justify-between">
                <div class="absolute -right-4 -bottom-4 opacity-[0.03] group-hover:scale-125 transition-transform duration-700">
                    <i class="fas fa-user-check text-8xl"></i>
                </div>
                <div class="flex flex-col gap-1 relative z-10">
                    <span class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Actual Attendees</span>
                    <h4 class="text-3xl font-black text-[#1a1235] tracking-tighter">{{ $conversionMetrics['attended'] }}</h4>
                    <span class="text-[9px] font-bold text-emerald-500 uppercase tracking-widest mt-0.5">Verified Presence</span>
                </div>
                <div class="flex items-center gap-1.5 mt-3 pt-2.5 border-t border-gray-100/80 flex-wrap relative z-10">
                    <span class="px-2 py-0.5 bg-emerald-50 text-emerald-700 rounded-lg text-[9px] font-black uppercase tracking-wider border border-emerald-100 flex items-center gap-1">
                        <i class="fas fa-user-check text-[8px] text-emerald-500"></i> Offline: {{ $conversionMetrics['attended_offline'] ?? $offlineAttendees }}
                    </span>
                    @if(($conversionMetrics['attended_online'] ?? $onlineAttendees) > 0)
                    <span class="px-2 py-0.5 bg-blue-50 text-blue-700 rounded-lg text-[9px] font-black uppercase tracking-wider border border-blue-100 flex items-center gap-1">
                        <i class="fas fa-desktop text-[8px] text-blue-500"></i> Online: {{ $conversionMetrics['attended_online'] ?? $onlineAttendees }}
                    </span>
                    @endif
                </div>
            </div>

            {{-- Card 4: Conversion Rate --}}
            <div class="bg-white p-6 sm:p-8 rounded-[2rem] sm:rounded-[2.5rem] border border-gray-100 shadow-sm relative overflow-hidden group hover:shadow-xl transition-all duration-500 flex flex-col justify-between">
                <div class="absolute -right-4 -bottom-4 opacity-[0.03] group-hover:scale-125 transition-transform duration-700">
                    <i class="fas fa-chart-pie text-8xl"></i>
                </div>
                <div class="flex flex-col gap-1 relative z-10">
                    <span class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Conversion Rate</span>
                    <h4 class="text-3xl font-black text-[#1a1235] tracking-tighter">{{ $conversionMetrics['conversion_rate'] }}%</h4>
                    <span class="text-[9px] font-bold text-amber-500 uppercase tracking-widest mt-1">Reg to Attended</span>
                </div>
            </div>
        </div>

        {{-- Re-confirmation Pulse Metrics --}}
        <div class="mb-10 animate-fade-in" style="animation-delay: 0.05s">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h3 class="text-lg font-black text-[#1a1235] uppercase tracking-tight">Re-confirmation Overview</h3>
                    <p class="text-[9px] text-gray-400 font-bold uppercase tracking-widest">Attendance confirmation metrics from Event Reminders</p>
                </div>
                <a href="{{ route('admin.events.reconfirmations', $event) }}" class="px-5 py-2.5 bg-indigo-50 hover:bg-indigo-600 text-indigo-600 hover:text-white rounded-xl text-[9px] font-black uppercase tracking-widest transition-all shadow-sm" wire:navigate>
                    <i class="fa-solid fa-list-check mr-1.5"></i> Manage Confirmation List
                </a>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                @php
                    $reconfirmMetrics = [
                        ['label' => 'Total Registered', 'value' => $reconfirmationStats['total'], 'color' => 'slate', 'icon' => 'fa-users', 'sub' => 'Registered Seats'],
                        ['label' => 'Confirmed Attending', 'value' => $reconfirmationStats['attending'], 'color' => 'emerald', 'icon' => 'fa-calendar-check', 'sub' => 'Hadir'],
                        ['label' => 'Confirmed Unable', 'value' => $reconfirmationStats['unable'], 'color' => 'rose', 'icon' => 'fa-calendar-times', 'sub' => 'Berhalangan'],
                        ['label' => 'Response Rate', 'value' => $reconfirmationStats['response_rate'] . '%', 'color' => 'indigo', 'icon' => 'fa-percentage', 'sub' => 'Total Responses'],
                    ];
                @endphp
        
                @foreach($reconfirmMetrics as $m)
                    <div class="bg-white p-6 sm:p-8 rounded-[2rem] sm:rounded-[2.5rem] border border-gray-100 shadow-sm relative overflow-hidden group hover:shadow-xl transition-all duration-500">
                        <div class="absolute -right-4 -bottom-4 opacity-[0.03] group-hover:scale-125 transition-transform duration-700">
                            <i class="fas {{ $m['icon'] }} text-8xl"></i>
                        </div>
                        <div class="flex flex-col gap-1 relative z-10">
                            <span class="text-[10px] font-black text-gray-400 uppercase tracking-widest">{{ $m['label'] }}</span>
                            <h4 class="text-3xl font-black text-[#1a1235] tracking-tighter">{{ $m['value'] }}</h4>
                            <span class="text-[9px] font-bold text-{{ $m['color'] }}-500 uppercase tracking-widest mt-1">{{ $m['sub'] }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    
        {{-- 3. Main Analytical Grid --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 mb-10">
            
            {{-- Attendance Hourly Trend (Chart) --}}
            <div class="lg:col-span-8 bg-white rounded-[2rem] sm:rounded-[3rem] p-6 sm:p-10 border border-gray-100 shadow-sm">
                <div class="flex items-center justify-between mb-8">
                    <div>
                        <h3 class="text-lg font-black text-[#1a1235] uppercase tracking-tight">Hourly Attendance Density</h3>
                        <p class="text-[9px] text-gray-400 font-bold uppercase tracking-widest">When do your guests arrive?</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <div class="w-3 h-3 bg-indigo-500 rounded-full animate-pulse"></div>
                        <span class="text-[10px] font-black text-[#1a1235] uppercase tracking-widest">Real-time Metrics</span>
                    </div>
                </div>
                <div id="hourlyTrendChart" 
                     wire:ignore 
                     x-data="hourlyChartComponent(@js($hourlyAttendance), @js(collect(range(0, 23))->map(fn($h) => sprintf('%02d:00', $h))->all()))"
                     class="w-full h-80">
                </div>
            </div>
    
            {{-- Smart Distribution Chart (Donut) --}}
            <div class="lg:col-span-4 bg-white rounded-[2rem] sm:rounded-[3rem] p-6 sm:p-10 border border-gray-100 shadow-sm flex flex-col">
                @php
                    $showTiers = $event->is_paid_event || count($ticketDistribution) > 1;
                    $displayData = $showTiers ? $ticketDistribution : $attendanceTypeDistribution;
                    $chartTitle = $showTiers ? 'Tier Distribution' : 'Attendance Mode';
                    $chartSub = $showTiers ? 'Participation by ticket category' : 'Physical vs Virtual Presence';
                @endphp
                <div class="mb-8 text-center">
                    <h3 class="text-lg font-black text-[#1a1235] uppercase tracking-tight">{{ $chartTitle }}</h3>
                    <p class="text-[9px] text-gray-400 font-bold uppercase tracking-widest">{{ $chartSub }}</p>
                </div>
                <div id="distributionChart" 
                     wire:ignore 
                     x-data="distributionChartComponent(@js($displayData))"
                     class="w-full h-64 flex-1">
                </div>
                <div class="mt-6 space-y-3">
                    @foreach($displayData as $item)
                        <div class="flex items-center justify-between">
                            <span class="text-[10px] font-black text-gray-400 uppercase tracking-widest truncate pr-4">{{ $item['name'] }}</span>
                            <div class="flex items-center gap-3">
                                <span class="text-11px font-black text-[#1a1235]">{{ $item['total'] }}</span>
                                <span class="px-2 py-0.5 bg-gray-50 text-gray-400 text-[8px] font-black rounded">{{ $item['percentage'] }}%</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    
        {{-- 4. Bottom Data Grid --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            
            {{-- Detailed Daily Log --}}
            <div class="bg-white rounded-[3rem] shadow-sm border border-gray-100 overflow-hidden">
                 <div class="p-6 sm:p-10 border-b border-gray-50 bg-gray-50/30 flex justify-between items-center">
                     <div>
                         <h3 class="text-lg font-black text-[#1a1235] uppercase tracking-tight">Historical Timeline</h3>
                         <p class="text-[9px] text-gray-400 font-bold uppercase tracking-widest mt-0.5">Sequential check-in logs per calendar day</p>
                     </div>
                     <div class="w-12 h-12 rounded-2xl bg-white shadow-sm flex items-center justify-center text-indigo-600 border border-gray-100">
                        <i class="fas fa-calendar-check text-sm"></i>
                     </div>
                </div>
    
                <div class="divide-y divide-gray-50">
                    @forelse($dailyBreakdown as $day)
                        <div class="p-6 sm:p-8 hover:bg-indigo-50/20 transition-all group flex items-center justify-between">
                            <div class="flex items-center gap-6">
                                <div class="w-14 h-14 rounded-2xl bg-white border border-gray-100 flex flex-col items-center justify-center shadow-sm group-hover:border-indigo-200 transition-colors">
                                    <span class="text-[8px] font-black text-gray-300 uppercase leading-none mb-1">{{ \Carbon\Carbon::parse($day->checkin_date)->format('M') }}</span>
                                    <span class="text-xl font-black text-[#1a1235] leading-none">{{ \Carbon\Carbon::parse($day->checkin_date)->format('d') }}</span>
                                </div>
                                <div>
                                    <h4 class="text-sm font-black text-[#1a1235] uppercase tracking-tight">{{ \Carbon\Carbon::parse($day->checkin_date)->format('l, d F Y') }}</h4>
                                    <span class="text-[9px] font-bold text-gray-400 uppercase tracking-widest italic">Operational Window Recorded</span>
                                </div>
                            </div>
                            <div class="text-right">
                                 <div class="text-2xl font-black text-[#1a1235] leading-none mb-1">{{ number_format($day->count) }}</div>
                                 <span class="text-[9px] font-bold text-emerald-500 uppercase tracking-widest italic">Verified Logs</span>
                            </div>
                        </div>
                    @empty
                        <div class="p-20 text-center opacity-30">
                            <i class="fas fa-layer-group text-5xl mb-4"></i>
                            <p class="text-[10px] font-black uppercase tracking-[0.4em]">No attendance data found</p>
                        </div>
                    @endforelse
                </div>
            </div>
    
            {{-- Invitation Intelligence Recap --}}
            <div class="bg-white rounded-[2rem] sm:rounded-[3rem] shadow-sm border border-gray-100 overflow-hidden flex flex-col">
                <div class="p-6 sm:p-10 border-b border-gray-50 bg-gray-50/30 flex justify-between items-center">
                    <div>
                        <h3 class="text-lg font-black text-[#1a1235] uppercase tracking-tight">Communication Intelligence</h3>
                        <p class="text-[9px] text-gray-400 font-bold uppercase tracking-widest mt-0.5">Invitation response funnel analytics</p>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-white shadow-sm flex items-center justify-center text-purple-600 border border-gray-100">
                       <i class="fas fa-brain text-sm"></i>
                    </div>
               </div>
               
               <div class="p-6 sm:p-10 flex-1 flex flex-col">
                   <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-10">
                       @foreach([
                           ['Confirmed', $invitationStats['confirmed'], 'emerald', 'fa-check-circle'],
                           ['Represented', $invitationStats['represented'], 'indigo', 'fa-user-friends'],
                           ['Declined', $invitationStats['declined'], 'rose', 'fa-times-circle'],
                           ['No Response', $invitationStats['pending'], 'amber', 'fa-hourglass-half'],
                       ] as [$label, $val, $color, $icon])
                           <div class="p-6 bg-{{ $color }}-50/50 rounded-[2rem] border border-{{ $color }}-100 flex items-center gap-5">
                               <div class="w-10 h-10 rounded-xl bg-white flex items-center justify-center text-{{ $color }}-600 shadow-sm border border-{{ $color }}-100">
                                   <i class="fas {{ $icon }} text-xs"></i>
                               </div>
                               <div>
                                   <span class="text-[9px] font-black text-gray-400 uppercase tracking-widest block">{{ $label }}</span>
                                   <span class="text-xl font-black text-[#1a1235] leading-none">{{ number_format($val) }}</span>
                               </div>
                           </div>
                       @endforeach
                   </div>
    
                   <div class="bg-[#1a1235] rounded-3xl p-6 sm:p-8 relative overflow-hidden group mt-auto">
                        <div class="absolute inset-0 opacity-[0.05] pointer-events-none">
                            <div class="absolute top-0 right-0 p-10 rotate-12"><i class="fas fa-chart-line text-[100px] text-white"></i></div>
                        </div>
                        <div class="relative z-10">
                            <div class="flex items-center justify-between mb-4">
                                <span class="text-[10px] font-black text-indigo-300 uppercase tracking-[0.2em]">Overall Response Rate</span>
                                <span class="text-2xl font-black text-white italic">{{ $invitationStats['response_rate'] }}%</span>
                            </div>
                            <div class="w-full bg-white/10 h-3 rounded-full overflow-hidden">
                                <div class="bg-indigo-400 h-full rounded-full transition-all duration-1000 shadow-xl shadow-indigo-500/20" style="width: {{ $invitationStats['response_rate'] }}%"></div>
                            </div>
                            <p class="text-white/40 text-[9px] font-bold uppercase tracking-widest mt-6 leading-relaxed">Percentage of guests who interacted with the invitation system via multi-channel notification protocols.</p>
                        </div>
                   </div>
               </div>
            </div>
        </div>

        @if(count($sessionGroups) > 0)
        {{-- Sessions Registration Summary --}}
        <div class="bg-white rounded-[3rem] shadow-sm border border-gray-100 overflow-hidden lg:col-span-2 mt-8 animate-fade-in">
             <div class="p-6 sm:p-10 border-b border-gray-50 bg-gray-50/30 flex justify-between items-center">
                 <div>
                     <h3 class="text-lg font-black text-[#1a1235] uppercase tracking-tight">Sessions Capacity Breakdown</h3>
                     <p class="text-[9px] text-gray-400 font-bold uppercase tracking-widest mt-0.5">Quick summary of session registrations and limits</p>
                 </div>
                 <div class="w-12 h-12 rounded-2xl bg-white shadow-sm flex items-center justify-center text-indigo-600 border border-gray-100">
                    <i class="fas fa-calendar-alt text-sm"></i>
                 </div>
            </div>

            <div class="p-6 sm:p-10 grid grid-cols-1 md:grid-cols-3 gap-6">
                @foreach($sessionGroups as $group)
                    @foreach($group->sessions as $session)
                        <div class="p-5 bg-gray-50 rounded-2xl border border-gray-100 flex flex-col justify-between hover:border-indigo-200 transition-all duration-300">
                            <div>
                                <span class="text-[8px] font-black text-indigo-500 uppercase tracking-widest block mb-1">
                                    {{ $group->name }}
                                </span>
                                <h4 class="text-xs font-black text-[#1a1235] uppercase tracking-tight mb-3">
                                    {{ $session->getTranslation('title', app()->getLocale()) }}
                                </h4>
                            </div>
                            <div class="space-y-2 pt-3 border-t border-gray-200/50">
                                <div class="flex items-center justify-between">
                                    <span class="text-[8px] font-bold text-gray-400 uppercase tracking-widest">Offline</span>
                                    <span class="text-[10px] font-black text-[#1a1235]">
                                        {{ $session->offline_count }}
                                        @if($session->quota > -1)
                                            <span class="text-gray-300">/{{ $session->quota }}</span>
                                        @else
                                            <span class="text-gray-300">/∞</span>
                                        @endif
                                    </span>
                                </div>
                                @if($session->platform || !empty($session->meeting_info['online_quota']))
                                    <div class="flex items-center justify-between">
                                        <span class="text-[8px] font-bold text-gray-400 uppercase tracking-widest">Online</span>
                                        <span class="text-[10px] font-black text-[#1a1235]">
                                            {{ $session->online_count }}
                                            @if(!empty($session->meeting_info['limit_online']) && !empty($session->meeting_info['online_quota']))
                                                <span class="text-gray-300">/{{ $session->meeting_info['online_quota'] }}</span>
                                            @else
                                                <span class="text-gray-300">/∞</span>
                                            @endif
                                        </span>
                                    </div>
                                @endif
                                <div class="flex items-center justify-between pt-1.5 border-t border-dashed border-gray-200">
                                    <span class="text-[8px] font-black text-indigo-500 uppercase tracking-widest">Total</span>
                                    <span class="text-[10px] font-black text-indigo-600">{{ $session->total_registrations_count }}</span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                @endforeach
            </div>
        </div>
        @endif
    </div>

    @if($event->inquiryForm && count($customFormStats) > 0)
    <div x-show="activeTab === 'form_analytics'" class="animate-fade-in space-y-10">
        <div class="bg-white rounded-[2rem] sm:rounded-[3rem] shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-6 sm:p-10 border-b border-gray-50 bg-gray-50/30 flex justify-between items-center">
                <div>
                    <h3 class="text-xl font-black text-[#1a1235] uppercase tracking-tight">Form Fields Analytics</h3>
                    <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest mt-1">Aggregated results and submissions analysis from dynamic registration form</p>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-white shadow-sm flex items-center justify-center text-indigo-600 border border-gray-100">
                    <i class="fas fa-file-signature text-sm"></i>
                </div>
            </div>
            
            <div class="p-6 sm:p-10 space-y-12">
                @php
                    $chartFields = [];
                    $galleryFields = [];
                    $signatureFields = [];
                @endphp
                @foreach($customFormStats as $fieldName => $stats)
                    @php
                        $fieldLabel = $stats['label'];
                        if (is_array($fieldLabel)) {
                            $fieldLabel = $fieldLabel[app()->getLocale()] ?? $fieldLabel['en'] ?? $fieldLabel['id'] ?? reset($fieldLabel) ?? '';
                        }
                    @endphp
                    
                    @if(in_array($stats['type'], ['select', 'radio', 'checkbox-multiple', 'checkbox']))
                        @php
                            $chartFields[] = $stats;
                        @endphp
                        {{-- Render Donut Chart and Opsi Table --}}
                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center border-b border-gray-100 pb-8 last:border-b-0 last:pb-0">
                            <div class="lg:col-span-7">
                                <h4 class="text-base font-black text-[#1a1235] uppercase tracking-tight mb-4">{{ $fieldLabel }}</h4>
                                <div class="space-y-3">
                                    @php
                                        $total = $stats['total_responses'] ?: 1;
                                    @endphp
                                    @foreach($stats['options'] as $key => $opt)
                                        @php
                                            $optLabel = $opt['label'];
                                            if (is_array($optLabel)) {
                                                $optLabel = $optLabel[app()->getLocale()] ?? $optLabel['en'] ?? $optLabel['id'] ?? reset($optLabel) ?? '';
                                            }
                                            $percent = round(($opt['count'] / $total) * 100, 1);
                                        @endphp
                                        <div>
                                            <div class="flex justify-between text-xs font-bold text-[#1a1235] mb-1">
                                                <span class="uppercase tracking-widest text-[10px] text-gray-500">{{ $optLabel }}</span>
                                                <span>{{ $opt['count'] }} ({{ $percent }}%)</span>
                                            </div>
                                            <div class="w-full bg-gray-100 h-2 rounded-full overflow-hidden">
                                                <div class="bg-indigo-600 h-full rounded-full" style="width: {{ $percent }}%"></div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                            <div class="lg:col-span-5 flex flex-col items-center">
                                @php
                                    $labels = [];
                                    $series = [];
                                    foreach($stats['options'] as $key => $opt) {
                                        $optLabel = $opt['label'];
                                        if (is_array($optLabel)) {
                                            $optLabel = $optLabel[app()->getLocale()] ?? $optLabel['en'] ?? $optLabel['id'] ?? reset($optLabel) ?? '';
                                        }
                                        $labels[] = $optLabel;
                                        $series[] = $opt['count'];
                                    }
                                @endphp
                                @php $chartId = 'form-chart-' . md5($fieldName); @endphp
                                <div id="{{ $chartId }}" wire:ignore class="w-full max-w-[320px] min-h-[260px]"></div>
                                <script>
                                (function() {
                                    var id = '{{ $chartId }}';
                                    var series = @json($series);
                                    var labels = @json($labels);
                                    var rendered = false;
                                    function tryRender() {
                                        if (rendered) return;
                                        if (typeof ApexCharts === 'undefined' || typeof window.renderFormChart === 'undefined') {
                                            setTimeout(tryRender, 100); return;
                                        }
                                        var el = document.getElementById(id);
                                        if (!el) { setTimeout(tryRender, 100); return; }
                                        if (el.offsetWidth === 0) { setTimeout(tryRender, 100); return; }
                                        rendered = true;
                                        window.renderFormChart(el, series, labels);
                                    }
                                    setTimeout(tryRender, 100);
                                })();
                                </script>
                            </div>
                        </div>
                    @elseif($stats['type'] === 'image' || $stats['type'] === 'file')
                        @php
                            $galleryFields[] = $stats;
                        @endphp
                    @elseif($stats['type'] === 'signature')
                        @php
                            $signatureFields[] = $stats;
                        @endphp
                    @elseif(in_array($stats['type'], ['text', 'textarea', 'email', 'number', 'tel']))
                        <div class="border-b border-gray-100 pb-8 last:border-b-0 last:pb-0">
                            <h4 class="text-base font-black text-[#1a1235] uppercase tracking-tight mb-4">{{ $fieldLabel }}</h4>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 max-h-[300px] overflow-y-auto pr-2 custom-scrollbar">
                                @forelse($stats['entries'] as $entry)
                                    <div class="p-4 bg-gray-50 rounded-xl border border-gray-100">
                                        <p class="text-xs text-gray-600 font-medium mb-2">"{{ $entry['value'] }}"</p>
                                        <div class="text-[9px] font-black text-indigo-500 uppercase tracking-widest">— {{ $entry['guest_name'] }}</div>
                                    </div>
                                @empty
                                    <div class="col-span-full py-8 text-center text-gray-300 uppercase tracking-widest text-[9px] font-black">No responses yet</div>
                                @endforelse
                            </div>
                        </div>
                    @elseif($stats['type'] === 'terms_agreement')
                        <div class="border-b border-gray-100 pb-8 last:border-b-0 last:pb-0">
                            <h4 class="text-base font-black text-[#1a1235] uppercase tracking-tight mb-4">{{ $fieldLabel }}</h4>
                            <div class="p-6 bg-emerald-50 border border-emerald-100 rounded-2xl flex items-center justify-between">
                                <div>
                                    <span class="text-emerald-800 font-black text-sm uppercase tracking-tight">Agreed Status</span>
                                    <p class="text-[9px] text-emerald-600 font-bold uppercase tracking-widest mt-1">Guests who have accepted this terms agreement</p>
                                </div>
                                <div class="text-right">
                                    <span class="text-2xl font-black text-emerald-700">{{ $stats['accepted'] }} / {{ $stats['total_responses'] }}</span>
                                    <span class="block text-[9px] font-black text-emerald-600 uppercase tracking-widest mt-1">Confirmed Guests ({{ $stats['total_responses'] > 0 ? round(($stats['accepted'] / $stats['total_responses']) * 100, 1) : 0 }}%)</span>
                                </div>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
        
        @if(count($galleryFields) > 0)
            <div class="bg-white rounded-[2rem] sm:rounded-[3rem] shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-6 sm:p-10 border-b border-gray-50 bg-gray-50/30 flex justify-between items-center">
                    <div>
                        <h3 class="text-xl font-black text-[#1a1235] uppercase tracking-tight">Uploaded Attachments</h3>
                        <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest mt-1">Access uploaded files and images from registrations</p>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-white shadow-sm flex items-center justify-center text-indigo-600 border border-gray-100">
                        <i class="fas fa-images text-sm"></i>
                    </div>
                </div>
                <div class="p-6 sm:p-10 space-y-10">
                    @foreach($galleryFields as $gf)
                        @php
                            $gfLabel = $gf['label'];
                            if (is_array($gfLabel)) {
                                $gfLabel = $gfLabel[app()->getLocale()] ?? $gfLabel['en'] ?? $gfLabel['id'] ?? reset($gfLabel) ?? '';
                            }
                        @endphp
                        <div>
                            <h4 class="text-base font-black text-[#1a1235] uppercase tracking-tight mb-4">{{ $gfLabel }}</h4>
                            <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-6">
                                @php
                                    $hasMedia = false;
                                @endphp
                                @foreach($mediaParticipants as $p)
                                    @if($p->submission)
                                        @php
                                            $media = $p->submission->getMedia('attachments')->first(function($m) use ($gf) {
                                                return str_contains(strtolower($m->name), strtolower($gf['name'])) || 
                                                       str_contains(strtolower($m->file_name), strtolower($gf['name']));
                                            });
                                        @endphp
                                        @if($media)
                                            @php
                                                $hasMedia = true;
                                            @endphp
                                            <div class="bg-gray-50 rounded-2xl p-3 border border-gray-100 hover:shadow-xl transition-all duration-300 flex flex-col justify-between">
                                                @if(str_contains($media->mime_type, 'image'))
                                                    <a href="{{ $media->getUrl() }}" target="_blank" class="aspect-video w-full rounded-lg overflow-hidden border border-gray-200 block bg-gray-100">
                                                        <img src="{{ $media->getUrl() }}" class="w-full h-full object-cover" alt="Upload">
                                                    </a>
                                                @else
                                                    <div class="aspect-video w-full rounded-lg bg-indigo-50 flex items-center justify-center text-indigo-500">
                                                        <i class="fas fa-file-alt text-2xl"></i>
                                                    </div>
                                                @endif
                                                <div class="mt-3">
                                                    <h5 class="text-[10px] font-black text-[#1a1235] uppercase tracking-tight truncate">{{ $p->name }}</h5>
                                                    <a href="{{ $media->getUrl() }}" target="_blank" class="mt-2 text-[8px] font-black uppercase text-indigo-600 tracking-widest hover:text-indigo-800 transition-colors flex items-center gap-1">
                                                        <i class="fas fa-download"></i> View File
                                                    </a>
                                                </div>
                                            </div>
                                        @endif
                                    @endif
                                @endforeach
                                @if(!$hasMedia)
                                    <div class="col-span-full py-8 text-center text-gray-300 uppercase tracking-widest text-[9px] font-black">No files uploaded yet</div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if(count($signatureFields) > 0)
            <div class="bg-white rounded-[2rem] sm:rounded-[3rem] shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-6 sm:p-10 border-b border-gray-50 bg-gray-50/30 flex justify-between items-center">
                    <div>
                        <h3 class="text-xl font-black text-[#1a1235] uppercase tracking-tight">Guest Signatures</h3>
                        <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest mt-1">Papan tanda tangan digital yang telah diserahkan oleh peserta</p>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-white shadow-sm flex items-center justify-center text-indigo-600 border border-gray-100">
                        <i class="fas fa-signature text-sm"></i>
                    </div>
                </div>
                <div class="p-6 sm:p-10 space-y-10">
                    @foreach($signatureFields as $sf)
                        @php
                            $sfLabel = $sf['label'];
                            if (is_array($sfLabel)) {
                                $sfLabel = $sfLabel[app()->getLocale()] ?? $sfLabel['en'] ?? $sfLabel['id'] ?? reset($sfLabel) ?? '';
                            }
                        @endphp
                        <div>
                            <h4 class="text-base font-black text-[#1a1235] uppercase tracking-tight mb-4">{{ $sfLabel }}</h4>
                            <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-6">
                                @php
                                    $hasSignatures = false;
                                @endphp
                                @foreach($mediaParticipants as $p)
                                    @if($p->submission)
                                        @php
                                            $signature = $p->submission->getMedia('attachments')->first(function($m) use ($sf) {
                                                return str_contains(strtolower($m->name), 'signature_' . strtolower($sf['name'])) || 
                                                       str_contains(strtolower($m->file_name), 'signature_' . strtolower($sf['name']));
                                            });
                                        @endphp
                                        @if($signature)
                                            @php
                                                $hasSignatures = true;
                                            @endphp
                                            <div class="bg-gray-50 rounded-2xl p-4 border border-gray-100 hover:shadow-xl transition-all duration-300 flex flex-col items-center justify-between text-center">
                                                <div class="w-full h-16 bg-white rounded-lg border border-gray-200 overflow-hidden flex items-center justify-center p-2 mb-3">
                                                    <img src="{{ $signature->getUrl() }}" class="max-h-full max-w-full object-contain" alt="Signature">
                                                </div>
                                                <h5 class="text-[10px] font-black text-[#1a1235] uppercase tracking-tight truncate w-full">{{ $p->name }}</h5>
                                            </div>
                                        @endif
                                    @endif
                                @endforeach
                                @if(!$hasSignatures)
                                    <div class="col-span-full py-8 text-center text-gray-300 uppercase tracking-widest text-[9px] font-black">No signatures submitted yet</div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
    @endif

    <script>
    function hourlyChartComponent(initialHourlyData, categories) {
        return {
            chart: null,
            init() {
                const getSeries = (data) => Array.from({length: 24}, (_, h) => (data && data[h] !== undefined) ? Number(data[h]) : 0);
                
                const options = {
                    series: [{ name: 'Attendance', data: getSeries(initialHourlyData) }],
                    chart: {
                        type: 'area',
                        height: 320,
                        toolbar: { show: false },
                        zoom: { enabled: false },
                        fontFamily: 'Inter, sans-serif'
                    },
                    dataLabels: { enabled: false },
                    stroke: { curve: 'smooth', width: 4, colors: ['#6366f1'] },
                    fill: {
                        type: 'gradient',
                        gradient: {
                            shadeIntensity: 1,
                            opacityFrom: 0.6,
                            opacityTo: 0.1,
                            stops: [0, 90, 100],
                            colorStops: [
                                { offset: 0, color: '#6366f1', opacity: 0.6 },
                                { offset: 100, color: '#6366f1', opacity: 0.1 }
                            ]
                        }
                    },
                    xaxis: {
                        categories: categories,
                        axisBorder: { show: false },
                        axisTicks: { show: false },
                        labels: { style: { colors: '#94a3b8', fontSize: '10px', fontWeight: 600 } }
                    },
                    yaxis: {
                        labels: { style: { colors: '#94a3b8', fontSize: '10px', fontWeight: 600 } }
                    },
                    grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
                    tooltip: {
                        theme: 'dark',
                        custom: function({series, seriesIndex, dataPointIndex, w}) {
                            return '<div class="px-4 py-2 bg-[#1a1235] text-white text-[10px] font-black uppercase rounded-xl border border-white/10 shadow-2xl">' +
                                'Time: ' + w.globals.categoryLabels[dataPointIndex] + '<br>' +
                                '<span class="text-indigo-400">Total: ' + series[seriesIndex][dataPointIndex] + ' Check-ins</span>' +
                                '</div>';
                        }
                    }
                };

                this.chart = new ApexCharts(this.$el, options);
                this.chart.render();

                Livewire.on('statsUpdated', (event) => {
                    const data = Array.isArray(event) ? event[0] : event;
                    if (data && data.hourlyAttendance && this.chart) {
                        this.chart.updateSeries([{ name: 'Attendance', data: getSeries(data.hourlyAttendance) }]);
                    }
                });
            }
        };
    }

    function distributionChartComponent(initialData) {
        return {
            chart: null,
            init() {
                const getSeries = (data) => (data || []).map(i => Number(i.total) || 0);
                const getLabels = (data) => (data || []).map(i => i.name || '');

                const options = {
                    series: getSeries(initialData),
                    labels: getLabels(initialData),
                    chart: {
                        type: 'donut',
                        height: 280,
                        fontFamily: 'Inter, sans-serif'
                    },
                    colors: ['#6366f1', '#10b981', '#f59e0b', '#ec4899', '#8b5cf6', '#3b82f6'],
                    stroke: { show: false },
                    dataLabels: { enabled: false },
                    legend: { show: false },
                    plotOptions: {
                        pie: {
                            donut: {
                                size: '80%',
                                labels: {
                                    show: true,
                                    name: { show: true, fontSize: '10px', fontWeight: 800, color: '#94a3b8', offsetY: -10, textAnchor: 'middle' },
                                    value: { show: true, fontSize: '24px', fontWeight: 900, color: '#1a1235', offsetY: 10 },
                                    total: {
                                        show: true,
                                        label: 'TOTAL',
                                        formatter: function (w) { return w.globals.seriesTotals.reduce((a, b) => a + b, 0); }
                                    }
                                }
                            }
                        }
                    },
                    tooltip: { theme: 'dark' }
                };

                this.chart = new ApexCharts(this.$el, options);
                this.chart.render();

                Livewire.on('statsUpdated', (event) => {
                    const data = Array.isArray(event) ? event[0] : event;
                    if (data && data.distribution && this.chart) {
                        this.chart.updateOptions({
                            series: getSeries(data.distribution),
                            labels: getLabels(data.distribution)
                        });
                    }
                });
            }
        };
    }
    </script>

    @push('styles')
    <style>
        @keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        .animate-fade-in { animation: fadeIn 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
        .scrollbar-hide::-webkit-scrollbar { display: none; }
        .scrollbar-hide { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
    @endpush
</div>