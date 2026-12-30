<?php

namespace App\Livewire\Public;

use App\Models\InquiryForm;
use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Storage;
use App\Rules\SlotAvailable;
use App\Models\InquirySubmission;

class InquiryFormShow extends Component
{
    use WithFileUploads;


    public InquiryForm $form;
    public array $formData = [];
    public bool $success = false;

    public array $bookedSlots = [];
    public array $slotRemainingCounts = [];

    public function mount(InquiryForm $form)
    {
        $this->form = $form;
        
        foreach ($form->fields as $field) {
            
            if ($field['type'] === 'checkbox-multiple') {
                $this->formData[$field['name']] = [];
            } else {
                $this->formData[$field['name']] = '';
            }

            if (!empty($field['enable_slot_validation'])) {
                $this->loadBookedSlots($field['name']);
            }
        }
    }

    public function loadBookedSlots($fieldName)
    {
        // Ambil semua submission yang relevan
        $submissions = \App\Models\InquirySubmission::where('inquiry_form_id', $this->form->id)->get();

        // Hitung frekuensi tiap pilihan
        $counts = [];
        foreach ($submissions as $submission) {
            $val = $submission->data[$fieldName] ?? null;
            if (is_array($val)) {
                foreach ($val as $subVal) {
                    $counts[$subVal] = ($counts[$subVal] ?? 0) + 1;
                }
            } elseif ($val !== null && $val !== '') {
                $counts[$val] = ($counts[$val] ?? 0) + 1;
            }
        }

        // Cari konfigurasi field ini untuk melihat limit dari masing-masing opsi
        $field = collect($this->form->fields)->firstWhere('name', $fieldName);
        $options = $field['options'] ?? [];

        foreach ($options as $option) {
            $optValue = is_array($option) ? ($option['value'] ?? '') : $option;
            
            $hasLimitProperty = is_array($option) && array_key_exists('slot_limit', $option);
            if ($hasLimitProperty) {
                $optLimit = $option['slot_limit']; // null atau int
            } else {
                $optLimit = 1; // Default pendaftaran unik lama jika belum di-save ulang
            }

            if ($optLimit !== null && $optLimit > 0) {
                $currentCount = $counts[$optValue] ?? 0;
                $remaining = max(0, $optLimit - $currentCount);
                $this->slotRemainingCounts[$fieldName][$optValue] = $remaining;
                
                if ($currentCount >= $optLimit) {
                    if (!in_array($optValue, $this->bookedSlots)) {
                        $this->bookedSlots[] = $optValue;
                    }
                }
            }
        }
    }

    public function submit()
    {
        // 1. Inisialisasi variabel yang dibutuhkan
        $rules = [];
        $textData = [];
        $fileData = [];
        $signatureData = [];

        // 2. Loop Tunggal untuk Validasi dan Pemrosesan Data
        foreach ($this->form->fields as $field) {
            $fieldName = $field['name'];
            $fieldType = $field['type'];

            // Lewati field statis yang tidak butuh input atau validasi
            if (in_array($fieldType, ['heading', 'paragraph'])) {
                continue;
            }

            // Bangun aturan validasi untuk field yang memiliki input
            if (in_array($fieldType, ['checkbox', 'terms_agreement']) && $field['required']) {
                $rule = ['accepted'];
            } else {
                $rule = $field['required'] ? ['required'] : ['nullable'];
            }

            if ($fieldType === 'checkbox-multiple' && $field['required']) {
                // Pastikan minimal satu opsi dipilih jika required
                $rule[] = 'array';
                $rule[] = 'min:1'; 
            }
            
            switch ($fieldType) {
                case 'email':
                    $rule[] = 'email';
                    break;
                case 'image':
                    $rule[] = 'image';
                    $rule[] = 'max:2048'; // 2MB Max
                    break;
                case 'file':
                    $rule[] = 'file';
                    $rule[] = 'max:5120'; // 5MB Max
                    break;
            }
            if (!empty($field['enable_slot_validation'])) {
                $rule[] = new SlotAvailable($this->form->id, $fieldName);
            }
            $rules['formData.' . $fieldName] = $rule;

            // Proses dan pisahkan data input jika ada
            if (isset($this->formData[$fieldName]) && $this->formData[$fieldName] !== null) {
                $value = $this->formData[$fieldName];

                if (in_array($fieldType, ['file', 'image'])) {
                    $fileData[$fieldName] = $value;
                } elseif ($fieldType === 'signature') {
                    $signatureData[$fieldName] = $value;
                } else {
                    $textData[$fieldName] = $value;
                }
            }
        }

        // 3. Lakukan Validasi
        $this->validate($rules);

        // 4. Buat record submission dengan data teks
        $submission = $this->form->submissions()->create(['data' => $textData]);

        // 5. Lampirkan File dan Gambar
        // Spatie Media Library cukup pintar untuk menangani objek TemporaryUploadedFile dari Livewire
        foreach ($fileData as $key => $file) {
            $submission->addMedia($file)
                ->usingName($file->getClientOriginalName())
                ->toMediaCollection($key);
        }

        // 6. Lampirkan Tanda Tangan
        foreach ($signatureData as $key => $dataUrl) {
            $submission->addMediaFromBase64($dataUrl)
                ->usingFileName($key . '.png')
                ->toMediaCollection($key);
        }

        // 7. Set status sukses untuk menampilkan pesan ke pengguna
        $this->success = true;
    }


    public function render()
    {
        return view('livewire.public.inquiry-form-show')->layout('layouts.guest');
    }
}
