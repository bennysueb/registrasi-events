<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\Rule;
use App\Models\InquirySubmission;

class SlotAvailable implements Rule
{
    protected $formId;
    protected $fieldName;

    /**
     * Buat instance rule baru.
     *
     * @param int $formId ID dari formulir yang sedang divalidasi.
     * @param string $fieldName Nama dari field yang nilainya harus unik (e.g., 'jadwal_appointment').
     */
    public function __construct($formId, $fieldName)
    {
        $this->formId = $formId;
        $this->fieldName = $fieldName;
    }

    /**
     * Menentukan apakah aturan validasi lolos.
     *
     * @param  string  $attribute Nama atribut (otomatis dari Laravel).
     * @param  mixed  $value Nilai yang dipilih oleh pengguna.
     * @return bool
     */
    public function passes($attribute, $value)
    {
        // Ambil form
        $form = \App\Models\InquiryForm::find($this->formId);
        if (!$form) {
            return false;
        }

        // Cari konfigurasi field
        $field = collect($form->fields)->firstWhere('name', $this->fieldName);
        if (!$field) {
            return false;
        }

        // Cari opsi yang sesuai dengan $value
        $option = collect($field['options'] ?? [])->first(function ($opt) use ($value) {
            return (is_array($opt) ? ($opt['value'] ?? '') : $opt) === $value;
        });

        // Tentukan limit
        $optLimit = 1; // Default
        if (is_array($option)) {
            if (array_key_exists('slot_limit', $option)) {
                $optLimit = $option['slot_limit']; // bisa null (unlimited)
            }
        }

        // Jika tidak dilimit (null), selalu lolos
        if ($optLimit === null) {
            return true;
        }

        // Hitung submission saat ini
        $submissions = InquirySubmission::where('inquiry_form_id', $this->formId)->get();
        $currentCount = $submissions->filter(function ($sub) use ($value) {
            $val = $sub->data[$this->fieldName] ?? null;
            if (is_array($val)) {
                return in_array($value, $val);
            }
            return $val === $value;
        })->count();

        return $currentCount < $optLimit;
    }

    /**
     * Mendapatkan pesan error validasi.
     *
     * @return string
     */
    public function message()
    {
        return 'Pilihan ini sudah tidak tersedia. Silakan pilih yang lain.';
    }
}
