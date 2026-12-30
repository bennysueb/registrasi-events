@php
if (!function_exists('translate_text')) {
    function translate_text($text) {
        if (is_array($text)) {
            return $text[app()->getLocale()] ?? $text['id'] ?? $text['en'] ?? '';
        }
        
        $dictionary = [
            'Participant Category' => [
                'id' => 'Kategori Peserta',
                'en' => 'Participant Category'
            ],
            'Sector / Industry' => [
                'id' => 'Sektor / Industri',
                'en' => 'Sector / Industry'
            ],
            'How Did You Hear About IGJC 2026?' => [
                'id' => 'Bagaimana Anda Mengetahui Tentang IGJC 2026?',
                'en' => 'How Did You Hear About IGJC 2026?'
            ],
            'Special Requirements (Accessibility Needs)' => [
                'id' => 'Persyaratan Khusus (Kebutuhan Aksesibilitas)',
                'en' => 'Special Requirements (Accessibility Needs)'
            ],
            'SIGN LANGUAGE INTERPRETER' => [
                'id' => 'PENERJEMAH BAHASA ISYARAT',
                'en' => 'SIGN LANGUAGE INTERPRETER'
            ],
            'INTERPRETER' => [
                'id' => 'PENERJEMAH',
                'en' => 'INTERPRETER'
            ],
            'WHEELCHAIR ACCESS' => [
                'id' => 'AKSES KURSI RODA',
                'en' => 'WHEELCHAIR ACCESS'
            ],
            'I agree that my personal information may be collected and processed for the purposes of event registration, attendance management, and post-event communication related to IGJC 2026' => [
                'id' => 'Saya setuju bahwa data pribadi saya dapat dikumpulkan dan diproses untuk keperluan pendaftaran acara, manajemen kehadiran, dan komunikasi setelah acara yang berkaitan dengan IGJC 2026',
                'en' => 'I agree that my personal information may be collected and processed for the purposes of event registration, attendance management, and post-event communication related to IGJC 2026'
            ],
            'I understand that photos and videos may be taken during the event and used for publication and reporting purposes' => [
                'id' => 'Saya memahami bahwa foto dan video dapat diambil selama acara dan digunakan untuk tujuan publikasi dan pelaporan',
                'en' => 'I understand that photos and videos may be taken during the event and used for publication and reporting purposes'
            ],
            'government / public sector' => [
                'id' => 'Pemerintah / Sektor Publik',
                'en' => 'Government / Public Sector'
            ],
            'civil society organization' => [
                'id' => 'Organisasi Masyarakat Sipil (CSO)',
                'en' => 'Civil Society Organization'
            ],
            'academia / research institution' => [
                'id' => 'Akademisi / Institusi Penelitian',
                'en' => 'Academia / Research Institution'
            ],
            'private sector' => [
                'id' => 'Sektor Swasta',
                'en' => 'Private Sector'
            ],
            'media' => [
                'id' => 'Media',
                'en' => 'Media'
            ],
            'youth / student' => [
                'id' => 'Pemuda / Mahasiswa',
                'en' => 'Youth / Student'
            ],
            'development partner / international organization' => [
                'id' => 'Mitra Pembangunan / Organisasi Internasional',
                'en' => 'Development Partner / International Organization'
            ],
            'others' => [
                'id' => 'Lainnya',
                'en' => 'Others'
            ],
            'social media' => [
                'id' => 'Media Sosial',
                'en' => 'Social Media'
            ],
            'colleague / friend' => [
                'id' => 'Rekan / Teman',
                'en' => 'Colleague / Friend'
            ],
            'email invitation' => [
                'id' => 'Undangan Email',
                'en' => 'Email Invitation'
            ],
            'whatsapp group' => [
                'id' => 'Grup WhatsApp',
                'en' => 'WhatsApp Group'
            ],
            'event website' => [
                'id' => 'Website Acara',
                'en' => 'Event Website'
            ]
        ];

        $cleanText = trim($text);
        if (isset($dictionary[$cleanText])) {
            return $dictionary[$cleanText][app()->getLocale()] ?? $text;
        }

        $lowerText = strtolower($cleanText);
        if (isset($dictionary[$lowerText])) {
            return $dictionary[$lowerText][app()->getLocale()] ?? $text;
        }

        return $text;
    }
}
@endphp
<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $form->name }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 md:p-8 text-gray-900">
                    @if($success)
                    <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4" role="alert">
                        <p class="font-bold">Submission Successful!</p>
                        <p>Thank you, your form has been submitted.</p>
                    </div>
                    @else
                    <form wire:submit.prevent="submit">
                        <div class="space-y-6" x-data>
                            {{-- Loop untuk membuat field form secara dinamis --}}
                            @foreach($form->fields as $field)
                            @php
                            $fieldName = $field['name'];
                            $fieldType = $field['type'];
                            @endphp

                            {{-- 1. Tampilkan sebagai Heading --}}
                            @if($fieldType === 'heading')
                            <div class="pt-4 pb-2">
                                <h3 class="text-xl font-bold text-gray-800">{{ translate_text($field['label']) }}</h3>
                            </div>

                            {{-- 2. Tampilkan sebagai Paragraph --}}
                            @elseif($fieldType === 'paragraph')
                            <p class="text-sm text-gray-600">{{ translate_text($field['label']) }}</p>

                            {{-- 3. Tampilkan sebagai field input (semua tipe lainnya) --}}
                            @else
                            <div>
                                {{-- Jangan tampilkan label untuk checkbox karena sudah ada di sampingnya --}}
                                @if (!in_array($fieldType, ['checkbox', 'checkbox-multiple']))
                                <label for="{{ $fieldName }}" class="block text-sm font-medium text-gray-700">
                                    {{ translate_text($field['label']) }}
                                    @if($field['required']) <span class="text-red-500">*</span> @endif
                                </label>
                                @endif

                                {{-- Logika untuk berbagai tipe input --}}
                                @if($fieldType === 'textarea')
                                <textarea wire:model.defer="formData.{{ $fieldName }}" id="{{ $fieldName }}" rows="4" class="mt-1 block w-full shadow-sm sm:text-sm border-gray-300 rounded-md"></textarea>

                                @elseif($fieldType === 'select')
                                @php
                                $availableOptions = [];
                                foreach ($field['options'] as $option) {
                                    $optValue = is_array($option) ? ($option['value'] ?? '') : $option;
                                    if (!in_array($optValue, $bookedSlots)) {
                                        $availableOptions[] = $optValue;
                                    }
                                }
                                $isFullyBooked = !empty($field['enable_slot_validation']) && count($availableOptions) === 0;
                                @endphp
                                <select wire:model.defer="formData.{{ $fieldName }}" id="{{ $fieldName }}" class="mt-1 block w-full py-2 px-3 border border-gray-300 bg-white rounded-md shadow-sm sm:text-sm @if($isFullyBooked) bg-gray-100 cursor-not-allowed @endif" @if($isFullyBooked) disabled @endif>
                                    @if($isFullyBooked)
                                    <option value="">{{ app()->getLocale() === 'id' ? 'Semua pilihan sudah terisi' : 'All choices are fully booked' }}</option>
                                    @else
                                    <option value="">{{ app()->getLocale() === 'id' ? 'Pilih salah satu...' : 'Choose one...' }}</option>
                                    @foreach($field['options'] as $option)
                                    @php 
                                    $optValue = is_array($option) ? ($option['value'] ?? '') : $option;
                                    $optLabel = translate_text(is_array($option) && isset($option['label']) ? $option['label'] : $option);
                                    $isBooked = !empty($field['enable_slot_validation']) && in_array($optValue, $bookedSlots); 
                                    
                                    $showRemaining = !empty($field['show_remaining_limit']) && !empty($field['enable_slot_validation']);
                                    $remaining = $slotRemainingCounts[$fieldName][$optValue] ?? null;
                                    $remainingText = ($showRemaining && $remaining !== null && !$isBooked) ? (app()->getLocale() === 'id' ? " (Sisa {$remaining})" : " ({$remaining} left)") : '';
                                    @endphp
                                    <option value="{{ $optValue }}" @if($isBooked) disabled class="text-gray-400" @endif>
                                        {{ $optLabel }}{{ $remainingText }} @if($isBooked) ({{ app()->getLocale() === 'id' ? 'Tidak tersedia' : 'Unavailable' }}) @endif
                                    </option>
                                    @endforeach
                                    @endif
                                </select>

                                @elseif($fieldType === 'radio')
                                <div class="mt-2 space-y-2">
                                    @foreach($field['options'] as $option)
                                    @php 
                                    $optValue = is_array($option) ? ($option['value'] ?? '') : $option;
                                    $optLabel = translate_text(is_array($option) && isset($option['label']) ? $option['label'] : $option);
                                    $isBooked = !empty($field['enable_slot_validation']) && in_array($optValue, $bookedSlots); 
                                    
                                    $showRemaining = !empty($field['show_remaining_limit']) && !empty($field['enable_slot_validation']);
                                    $remaining = $slotRemainingCounts[$fieldName][$optValue] ?? null;
                                    $remainingText = ($showRemaining && $remaining !== null && !$isBooked) ? (app()->getLocale() === 'id' ? " (Sisa {$remaining})" : " ({$remaining} left)") : '';
                                    @endphp
                                    <label class="inline-flex items-center">
                                        <input type="radio" wire:model.defer="formData.{{ $fieldName }}" value="{{ $optValue }}" class="rounded-full border-gray-300 text-indigo-600 shadow-sm" @if($isBooked) disabled @endif>
                                        <span class="ml-2 text-sm @if($isBooked) text-gray-400 line-through @endif">{{ $optLabel }}{{ $remainingText }}</span>
                                    </label>
                                    @endforeach
                                </div>
                                
                                @elseif($fieldType === 'checkbox-multiple')
                                <div class="mt-2">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        {{ translate_text($field['label']) }} @if($field['required']) <span class="text-red-500">*</span> @endif
                                    </label>
                                    
                                    <div class="grid grid-cols-1 gap-2">
                                        @foreach($field['options'] as $option)
                                            @php
                                            $optValue = is_array($option) ? ($option['value'] ?? '') : $option;
                                            $optLabel = translate_text(is_array($option) && isset($option['label']) ? $option['label'] : $option);
                                            $isBooked = !empty($field['enable_slot_validation']) && in_array($optValue, $bookedSlots); 
                                            
                                            $showRemaining = !empty($field['show_remaining_limit']) && !empty($field['enable_slot_validation']);
                                            $remaining = $slotRemainingCounts[$fieldName][$optValue] ?? null;
                                            $remainingText = ($showRemaining && $remaining !== null && !$isBooked) ? (app()->getLocale() === 'id' ? " (Sisa {$remaining})" : " ({$remaining} left)") : '';
                                            @endphp
                                            <label class="inline-flex items-center">
                                                <input type="checkbox" 
                                                       wire:model.defer="formData.{{ $fieldName }}" 
                                                       value="{{ $optValue }}" 
                                                       class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
                                                       @if($isBooked) disabled @endif>
                                                <span class="ml-2 text-sm @if($isBooked) text-gray-400 line-through @endif">
                                                    {{ $optLabel }}{{ $remainingText }} @if($isBooked) ({{ app()->getLocale() === 'id' ? 'Tidak tersedia' : 'Unavailable' }}) @endif
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                    
                                    {{-- Pesan Error --}}
                                    @error('formData.' . $fieldName) 
                                        <span class="text-red-500 text-xs mt-1">{{ $message }}</span> 
                                    @enderror
                                </div>

                                @elseif($fieldType === 'terms_agreement' || $fieldType === 'checkbox')
                                <div class="mt-2" x-data="{ openModal: false }">
                                    <label class="inline-flex items-center">
                                        <input type="checkbox" wire:model.defer="formData.{{ $fieldName }}" value="1" class="rounded border-gray-300 text-indigo-600 shadow-sm">
                                        <span class="ml-2 text-sm">
                                            @php
                                                $label = translate_text($field['label']);
                                                $hasPlaceholder = str_contains($label, '[') && str_contains($label, ']');
                                            @endphp
                                            @if($fieldType === 'terms_agreement' && !empty($field['agreement_body']))
                                                @if($hasPlaceholder)
                                                    {!! str_replace(
                                                        ['[Syarat & Ketentuan]', '[Terms & Conditions]', '[syarat & ketentuan]', '[terms & conditions]'],
                                                        ['<a href="javascript:void(0)" @click.prevent="openModal = true" class="text-indigo-600 underline font-semibold hover:text-indigo-800">Syarat & Ketentuan</a>', '<a href="javascript:void(0)" @click.prevent="openModal = true" class="text-indigo-600 underline font-semibold hover:text-indigo-800">Terms & Conditions</a>', '<a href="javascript:void(0)" @click.prevent="openModal = true" class="text-indigo-600 underline font-semibold hover:text-indigo-800">syarat & ketentuan</a>', '<a href="javascript:void(0)" @click.prevent="openModal = true" class="text-indigo-600 underline font-semibold hover:text-indigo-800">terms & conditions</a>'],
                                                        $label
                                                    ) !!}
                                                @else
                                                    {{ $label }} <a href="javascript:void(0)" @click.prevent="openModal = true" class="text-indigo-600 underline font-semibold hover:text-indigo-800 ml-1">({{ app()->getLocale() === 'id' ? 'Lihat Selengkapnya' : 'View Details' }})</a>
                                                @endif
                                            @else
                                                {{ $label }}
                                            @endif
                                            @if($field['required']) <span class="text-red-500">*</span> @endif
                                        </span>
                                    </label>

                                    @if($fieldType === 'terms_agreement' && !empty($field['agreement_body']))
                                        {{-- Pop-up Modal --}}
                                        <div x-show="openModal" class="fixed inset-0 z-50 overflow-y-auto" style="display: none;">
                                            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                                                <div x-show="openModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="fixed inset-0 transition-opacity" aria-hidden="true" @click="openModal = false">
                                                    <div class="absolute inset-0 bg-gray-500 opacity-75"></div>
                                                </div>

                                                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                                                <div x-show="openModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100" x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full">
                                                    <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                                                        <div class="sm:flex sm:items-start w-full">
                                                            <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left w-full">
                                                                <h3 class="text-lg leading-6 font-medium text-gray-900 border-b pb-3 mb-4" id="modal-title">
                                                                    {{ translate_text($field['label']) }}
                                                                </h3>
                                                                <div class="mt-2 text-sm text-gray-500 max-h-96 overflow-y-auto prose prose-indigo max-w-none">
                                                                    {!! translate_text($field['agreement_body']) !!}
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse gap-2">
                                                        <button type="button" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-indigo-600 text-base font-medium text-white hover:bg-indigo-700 focus:outline-none sm:ml-3 sm:w-auto sm:text-sm" @click="$wire.set('formData.{{ $fieldName }}', true); openModal = false">
                                                            {{ app()->getLocale() === 'id' ? 'Setuju' : 'Agree' }}
                                                        </button>
                                                        <button type="button" class="w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none sm:mt-0 sm:w-auto sm:text-sm" @click="openModal = false">
                                                            {{ app()->getLocale() === 'id' ? 'Tutup' : 'Close' }}
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                </div>

                                @elseif(in_array($fieldType, ['file', 'image']))
                                <input type="file" wire:model="formData.{{ $fieldName }}" id="{{ $fieldName }}" class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                                <div wire:loading wire:target="formData.{{ $fieldName }}">Uploading...</div>

                                @elseif($fieldType === 'signature')
                                <div class="mt-1">
                                    <x-signature-pad wire:model="formData.{{ $fieldName }}" id="{{ $fieldName }}"></x-signature-pad>
                                </div>

                                @else
                                {{-- Input default untuk text, email, number, dll. --}}
                                <input type="{{ $fieldType }}" wire:model.defer="formData.{{ $fieldName }}" id="{{ $fieldName }}" class="mt-1 block w-full shadow-sm sm:text-sm border-gray-300 rounded-md">
                                @endif

                                @error('formData.' . $fieldName) <span class="text-red-500 text-xs mt-1">{{ $message }}</span> @enderror
                            </div>
                            @endif
                            @endforeach

                            <div>
                                <button type="submit" class="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700">
                                    Submit
                                </button>
                            </div>
                        </div>
                    </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>