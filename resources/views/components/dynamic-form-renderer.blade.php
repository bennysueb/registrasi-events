@php
if (!function_exists('translate_text')) {
    function translate_text($text) {
        if (is_array($text)) {
            return $text[app()->getLocale()] ?? $text['id'] ?? $text['en'] ?? '';
        }
        return $text;
    }
}
@endphp

<div class="space-y-6">
    @foreach($fields as $field)
    <div>
        {{-- Jangan tampilkan label di atas untuk checkbox/terms_agreement karena berada di samping input --}}
        @if(!in_array($field['type'], ['checkbox', 'terms_agreement']))
        <label for="{{ $field['name'] }}" class="block text-sm font-medium text-secondary-dark">
            {{ translate_text($field['label']) }} @if($field['required'] ?? false) <span class="text-red-500">*</span> @endif
        </label>
        @endif

        @if($field['type'] === 'textarea')
        <textarea wire:model.defer="formData.{{ $field['name'] }}" id="{{ $field['name'] }}" class="mt-1 block w-full shadow-sm sm:text-sm border-gray-300 rounded-md focus:ring-indigo-500 focus:border-indigo-500"></textarea>
        @elseif($field['type'] === 'select')
        <select wire:model.defer="formData.{{ $field['name'] }}" id="{{ $field['name'] }}" class="mt-1 block w-full py-2 px-3 border border-gray-300 bg-white rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
            <option value="">Choose an option</option>
            @foreach($field['options'] as $option)
            <option value="{{ $option }}">{{ $option }}</option>
            @endforeach
        </select>
        @elseif($field['type'] === 'radio')
        <div class="mt-2 space-y-2">
            @foreach($field['options'] as $option)
            <label class="inline-flex items-center"><input type="radio" wire:model.defer="formData.{{ $field['name'] }}" value="{{ $option }}" class="rounded-full border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"><span class="ml-2 text-sm">{{ $option }}</span></label>
            @endforeach
        </div>
        @elseif($field['type'] === 'terms_agreement' || $field['type'] === 'checkbox')
        <div class="mt-2" x-data="{ openModal: false }">
            <label class="inline-flex items-center">
                <input type="checkbox" wire:model.defer="formData.{{ $field['name'] }}" value="1" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                <span class="ml-2 text-sm text-gray-700">
                    @php
                        $label = translate_text($field['label']);
                        $hasPlaceholder = str_contains($label, '[') && str_contains($label, ']');
                    @endphp
                    @if($field['type'] === 'terms_agreement' && !empty($field['agreement_body']))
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
                    @if($field['required'] ?? false) <span class="text-red-500">*</span> @endif
                </span>
            </label>

            @if($field['type'] === 'terms_agreement' && !empty($field['agreement_body']))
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
                                <button type="button" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-indigo-600 text-base font-medium text-white hover:bg-indigo-700 focus:outline-none sm:ml-3 sm:w-auto sm:text-sm" @click="$wire.set('formData.{{ $field['name'] }}', true); openModal = false">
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
        @elseif(in_array($field['type'], ['file', 'image']))
        <input type="file" wire:model="formData.{{ $field['name'] }}" id="{{ $field['name'] }}" class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
        <div wire:loading wire:target="formData.{{ $field['name'] }}">Uploading...</div>
        @elseif($field['type'] === 'signature')
        <div class="mt-1"><x-signature-pad wire:model="formData.{{ $field['name'] }}" id="{{ $field['name'] }}"></x-signature-pad></div>
        @else
        <input type="{{ $field['type'] }}" wire:model.defer="formData.{{ $field['name'] }}" id="{{ $field['name'] }}" class="mt-1 block w-full shadow-sm sm:text-sm border-gray-300 rounded-md focus:ring-indigo-500 focus:border-indigo-500">
        @endif
        @error('formData.' . $field['name']) <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
    </div>
    @endforeach
</div>