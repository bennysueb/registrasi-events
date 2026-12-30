<div class="min-h-screen bg-[#f8fafc] p-6 lg:p-10">
    {{-- 1. Header Section --}}
    <div class="mb-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div>
            <div class="flex items-center gap-3 mb-2">
                <a href="{{ route('admin.events.index') }}" wire:navigate class="w-10 h-10 flex items-center justify-center bg-white rounded-xl shadow-sm hover:shadow-md transition-all text-gray-400 hover:text-[#1a1235] group">
                    <i class="fas fa-arrow-left group-hover:-translate-x-1 transition-transform"></i>
                </a>
                <div class="h-8 w-[2px] bg-gray-200"></div>
                <span class="px-3 py-1 bg-indigo-50 text-indigo-600 text-[10px] font-black uppercase tracking-widest rounded-lg">Event Reminders</span>
            </div>
            <h1 class="text-3xl font-black text-[#1a1235] uppercase tracking-tighter">
                Konfirmasi Kehadiran: <span class="text-indigo-600">{{ $event->name }}</span>
            </h1>
            <p class="text-gray-400 text-sm font-medium mt-1 uppercase tracking-widest text-[10px]">Monitor and export attendee attendance confirmation status</p>
        </div>

        <div class="flex items-center gap-3">
            <button wire:click="export" class="px-6 py-4 bg-[#1a1235] text-white rounded-2xl font-black text-[10px] uppercase tracking-widest hover:opacity-90 transition-all shadow-xl shadow-indigo-100 flex items-center gap-2">
                <i class="fas fa-file-export text-indigo-400"></i> Export Excel
            </button>
        </div>
    </div>

    {{-- 2. Statistics Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-10">
        <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm flex items-center gap-5">
            <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                <i class="fas fa-users text-lg"></i>
            </div>
            <div>
                <span class="text-[10px] font-black text-gray-400 uppercase tracking-widest block">Total Pendaftar</span>
                <span class="text-xl font-black text-[#1a1235]">{{ $event->registrations()->count() }}</span>
            </div>
        </div>

        <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm flex items-center gap-5">
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <i class="fas fa-calendar-check text-lg"></i>
            </div>
            <div>
                <span class="text-[10px] font-black text-gray-400 uppercase tracking-widest block">Hadir</span>
                <span class="text-xl font-black text-[#1a1235]">{{ $event->registrations()->where('reconfirmation_status', 'attending')->count() }}</span>
            </div>
        </div>

        <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm flex items-center gap-5">
            <div class="w-12 h-12 rounded-2xl bg-red-50 text-red-600 flex items-center justify-center">
                <i class="fas fa-calendar-times text-lg"></i>
            </div>
            <div>
                <span class="text-[10px] font-black text-gray-400 uppercase tracking-widest block">Berhalangan</span>
                <span class="text-xl font-black text-[#1a1235]">{{ $event->registrations()->where('reconfirmation_status', 'unable')->count() }}</span>
            </div>
        </div>

        <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm flex items-center gap-5">
            <div class="w-12 h-12 rounded-2xl bg-gray-50 text-gray-400 flex items-center justify-center">
                <i class="fas fa-hourglass-half text-lg"></i>
            </div>
            <div>
                <span class="text-[10px] font-black text-gray-400 uppercase tracking-widest block">Belum Konfirmasi</span>
                <span class="text-xl font-black text-[#1a1235]">{{ $event->registrations()->where('reconfirmation_status', 'unconfirmed')->count() }}</span>
            </div>
        </div>
    </div>

    {{-- 3. Filters --}}
    <div class="bg-white p-6 rounded-3xl border border-gray-100 shadow-sm mb-8">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-center">
            <div class="md:col-span-3 relative">
                <i class="fas fa-search absolute left-5 top-1/2 -translate-y-1/2 text-gray-300 text-sm"></i>
                <input type="text" wire:model.live="search" class="w-full pl-12 pr-6 py-4 bg-gray-50 border-none rounded-2xl text-sm font-medium text-[#1a1235] focus:bg-white focus:ring-2 focus:ring-indigo-500 transition-all placeholder:text-gray-400" placeholder="Search by name, email...">
            </div>
            <div class="md:col-span-3">
                <select wire:model.live="statusFilter" class="w-full px-5 py-4 bg-gray-50 border-none rounded-2xl text-sm font-semibold text-[#1a1235] focus:bg-white focus:ring-2 focus:ring-indigo-500 transition-all">
                    <option value="all">Semua Status Konfirmasi</option>
                    <option value="unconfirmed">Belum Konfirmasi</option>
                    <option value="attending">Hadir</option>
                    <option value="unable">Berhalangan</option>
                </select>
            </div>
            <div class="md:col-span-3">
                <select wire:model.live="checkinFilter" class="w-full px-5 py-4 bg-gray-50 border-none rounded-2xl text-sm font-semibold text-[#1a1235] focus:bg-white focus:ring-2 focus:ring-indigo-500 transition-all">
                    <option value="all">Semua Status Check-in</option>
                    <option value="checked_in">Sudah Hadir (Checked-in)</option>
                    <option value="not_checked_in">Belum Hadir (Not Checked-in)</option>
                </select>
            </div>
            <div class="md:col-span-3">
                <select wire:model.live="attendanceFilter" class="w-full px-5 py-4 bg-gray-50 border-none rounded-2xl text-sm font-semibold text-[#1a1235] focus:bg-white focus:ring-2 focus:ring-indigo-500 transition-all">
                    <option value="all">Semua Tipe Kehadiran</option>
                    <option value="offline">Offline (Fisik)</option>
                    <option value="online">Online</option>
                </select>
            </div>
        </div>
    </div>

    {{-- 4. Attendees Table --}}
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden mb-8">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/50">
                        <th class="px-8 py-5 text-[10px] font-black text-gray-400 uppercase tracking-widest">Participant</th>
                        <th class="px-8 py-5 text-[10px] font-black text-gray-400 uppercase tracking-widest">Company & Title</th>
                        <th class="px-8 py-5 text-[10px] font-black text-gray-400 uppercase tracking-widest text-center">Tipe Kehadiran</th>
                        <th class="px-8 py-5 text-[10px] font-black text-gray-400 uppercase tracking-widest text-center">Konfirmasi Kehadiran</th>
                        <th class="px-8 py-5 text-[10px] font-black text-gray-400 uppercase tracking-widest text-center">Status Check-in</th>
                        <th class="px-8 py-5 text-[10px] font-black text-gray-400 uppercase tracking-widest">Re-confirmation Link</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($registrants as $registrant)
                        <tr class="hover:bg-gray-50/30 transition-colors">
                            <td class="px-8 py-5">
                                <div class="font-bold text-[#1a1235] text-sm">{{ $registrant->name }}</div>
                                <div class="text-xs text-gray-400 font-medium mt-0.5">{{ $registrant->email }}</div>
                                <div class="text-xs text-gray-400 font-medium mt-0.5">{{ $registrant->phone_number }}</div>
                            </td>
                            <td class="px-8 py-5">
                                <div class="font-bold text-[#1a1235] text-sm">{{ $registrant->company }}</div>
                                <div class="text-xs text-indigo-500 font-bold mt-0.5 uppercase tracking-wider text-[9px]">{{ $registrant->job_title }}</div>
                            </td>
                            <td class="px-8 py-5 text-center">
                                @if($registrant->attendance_type === 'online')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-blue-50 text-blue-600 text-[10px] font-black uppercase tracking-widest rounded-full border border-blue-100">
                                        Online
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-orange-50 text-orange-600 text-[10px] font-black uppercase tracking-widest rounded-full border border-orange-100">
                                        Offline
                                    </span>
                                @endif
                            </td>
                            <td class="px-8 py-5 text-center">
                                @if($registrant->reconfirmation_status === 'attending')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-emerald-50 text-emerald-600 text-[10px] font-black uppercase tracking-widest rounded-full border border-emerald-100">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Hadir
                                    </span>
                                @elseif($registrant->reconfirmation_status === 'unable')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-red-50 text-red-600 text-[10px] font-black uppercase tracking-widest rounded-full border border-red-100">
                                        <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span> Berhalangan
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-gray-50 text-gray-400 text-[10px] font-black uppercase tracking-widest rounded-full border border-gray-100">
                                        <span class="w-1.5 h-1.5 rounded-full bg-gray-300"></span> Belum Konfirmasi
                                    </span>
                                @endif
                            </td>
                            <td class="px-8 py-5 text-center">
                                @if($registrant->checked_in_at)
                                    <span class="inline-flex items-center gap-1 px-3 py-1 bg-emerald-50 text-emerald-600 text-[10px] font-black uppercase tracking-widest rounded-lg">
                                        <i class="fa-solid fa-circle-check"></i> Checked In
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-3 py-1 bg-gray-50 text-gray-400 text-[10px] font-black uppercase tracking-widest rounded-lg">
                                        <i class="fa-solid fa-clock"></i> Belum Check-in
                                    </span>
                                @endif
                            </td>
                            <td class="px-8 py-5" x-data="{ copied: false }">
                                <div class="flex items-center gap-2">
                                    <input type="text" readonly value="{{ $registrant->reconfirmation_link }}" class="w-48 px-3 py-1.5 bg-gray-50 border border-gray-100 rounded-lg text-[9px] font-mono text-gray-400 select-all focus:outline-none">
                                    <button @click="navigator.clipboard.writeText('{{ $registrant->reconfirmation_link }}'); copied = true; setTimeout(() => copied = false, 2000)" class="p-2 bg-indigo-50 hover:bg-indigo-600 hover:text-white text-indigo-600 rounded-xl transition-all shadow-sm flex items-center justify-center" title="Copy Link">
                                        <i class="fa-solid" :class="copied ? 'fa-check text-emerald-500' : 'fa-copy'"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-8 py-12 text-center text-gray-400 text-sm font-medium">
                                No participants found matching the criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($registrants->hasPages())
            <div class="px-8 py-5 border-t border-gray-100">
                {{ $registrants->links() }}
            </div>
        @endif
    </div>
</div>
