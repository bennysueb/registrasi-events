<?php

namespace App\Livewire\Admin\Form;

use App\Models\InquiryForm;
use Livewire\Component;
use Illuminate\Support\Str;

class Index extends Component
{
    public $form_id;
    public $name, $slug;
    public array $fields = [];

    public $showModal = false;
    public $isEditMode = false;

    protected $rules = [
        'name' => 'required|string|max:255',
        'fields.*.label.id' => 'required|string',
        'fields.*.label.en' => 'required|string',
        'fields.*.type' => 'required|string',
    ];

    public function addField()
    {
        $this->fields[] = [
            'label' => [
                'id' => '',
                'en' => ''
            ], 
            'type' => 'text', 
            'required' => false, 
            'is_highlighted' => false, 
            'disable_on_online' => false,
            'agreement_body' => [
                'id' => '',
                'en' => ''
            ],
            'options_id' => '', 
            'options_en' => '', 
            'slot_limits' => '',
            'enable_slot_validation' => false, 
            'show_remaining_limit' => false,
            'has_others' => false
        ];
    }

    public function removeField($index)
    {
        // Hapus field dari array
        unset($this->fields[$index]);
        $this->fields = array_values($this->fields);
    }

    public function reorderField($fromIndex, $toIndex)
    {
        $field = $this->fields[$fromIndex];
        unset($this->fields[$fromIndex]);
        array_splice($this->fields, $toIndex, 0, [$field]);
        $this->fields = array_values($this->fields);
    }

    public function render()
    {
        $forms = InquiryForm::latest()->get();
        return view('livewire.admin.form.index', ['forms' => $forms])->layout('layouts.app');
    }

    public function create()
    {
        $this->resetForm();
        $this->isEditMode = false;
        $this->showModal = true;
    }

    public function edit($id)
    {
        $form = InquiryForm::findOrFail($id);
        $this->form_id = $form->id;
        $this->name = $form->name;
        $this->slug = $form->slug;

        $this->fields = collect($form->fields ?? [])->map(function ($field) {
            // Normalize label
            if (!is_array($field['label'] ?? null)) {
                $field['label'] = [
                    'id' => $field['label'] ?? '',
                    'en' => $field['label'] ?? '',
                ];
            }

            // Normalize agreement_body
            if (!isset($field['agreement_body']) || !is_array($field['agreement_body'])) {
                $field['agreement_body'] = [
                    'id' => '',
                    'en' => '',
                ];
            }

            // Normalize options
            $optionsId = [];
            $optionsEn = [];
            $slotLimits = [];
            foreach ($field['options'] ?? [] as $option) {
                if (is_array($option)) {
                    $optionsId[] = $option['label']['id'] ?? $option['value'] ?? '';
                    $optionsEn[] = $option['label']['en'] ?? $option['value'] ?? '';
                    $slotLimits[] = $option['slot_limit'] ?? 0;
                } else {
                    $optionsId[] = $option;
                    $optionsEn[] = $option;
                    $slotLimits[] = 0;
                }
            }

            $field['options_id'] = implode(', ', $optionsId);
            $field['options_en'] = implode(', ', $optionsEn);
            $field['slot_limits'] = implode(', ', $slotLimits);
            $field['enable_slot_validation'] = (bool)($field['enable_slot_validation'] ?? false);
            $field['show_remaining_limit'] = (bool)($field['show_remaining_limit'] ?? false);
            $field['has_others'] = (bool)($field['has_others'] ?? false);
            $field['is_highlighted'] = (bool)($field['is_highlighted'] ?? false);
            $field['disable_on_online'] = (bool)($field['disable_on_online'] ?? false);
            return $field;
        })->toArray();

        $this->isEditMode = true;
        $this->showModal = true;
    }

    public function save()
    {
        $this->validate();

        /// Buat nama field dari label secara otomatis
        $sanitizedFields = collect($this->fields)
            ->filter(function($field) {
                $labelId = is_array($field['label']) ? ($field['label']['id'] ?? '') : $field['label'];
                return !empty(trim($labelId));
            })
            ->map(function ($field) {
                $labelId = is_array($field['label']) ? ($field['label']['id'] ?? '') : $field['label'];
                $cleanLabel = preg_replace('/[^a-zA-Z0-9\s]/', '', $labelId);
                $field['name'] = Str::limit(Str::snake(trim($cleanLabel)), 60, '');

                // Process options in 2 languages
                $optsId = array_map('trim', explode(',', $field['options_id'] ?? ''));
                $optsEn = array_map('trim', explode(',', $field['options_en'] ?? ''));
                $slotLimits = array_map('trim', explode(',', $field['slot_limits'] ?? ''));

                $zippedOptions = [];
                $maxOptions = max(count($optsId), count($optsEn));
                for ($i = 0; $i < $maxOptions; $i++) {
                    $idVal = $optsId[$i] ?? '';
                    $enVal = $optsEn[$i] ?? $idVal;
                    $limitVal = (int)($slotLimits[$i] ?? 0);

                    if (!empty($idVal) || !empty($enVal)) {
                        $val = Str::slug($enVal ?: $idVal);
                        $zippedOptions[] = [
                            'value' => $val,
                            'label' => [
                                'id' => $idVal ?: $enVal,
                                'en' => $enVal ?: $idVal
                            ],
                            'slot_limit' => $limitVal > 0 ? $limitVal : null
                        ];
                    }
                }
                $field['options'] = $zippedOptions;

                // Clear temp properties
                unset($field['options_id']);
                unset($field['options_en']);
                unset($field['slot_limits']);

                $field['enable_slot_validation'] = (bool)($field['enable_slot_validation'] ?? false);
                $field['show_remaining_limit'] = (bool)($field['show_remaining_limit'] ?? false);
                $field['has_others'] = (bool)($field['has_others'] ?? false);
                $field['is_highlighted'] = (bool)($field['is_highlighted'] ?? false);
                $field['disable_on_online'] = (bool)($field['disable_on_online'] ?? false);
                return $field;
            })->values()->toArray();

        $data = [
            'name' => $this->name,
            'slug' => Str::slug($this->name),
            'fields' => $sanitizedFields,
        ];

        if ($this->isEditMode) {
            InquiryForm::findOrFail($this->form_id)->update($data);
        } else {
            InquiryForm::create($data);
        }

        $this->closeModal();
        session()->flash('message', 'Form successfully saved.');
    }

    public function delete($id)
    {
        InquiryForm::findOrFail($id)->delete();
        session()->flash('message', 'Form successfully deleted.');
    }

    public function closeModal()
    {
        $this->showModal = false;
        $this->resetForm();
    }

    private function resetForm()
    {
        $this->form_id = null;
        $this->name = '';
        $this->slug = '';
        $this->fields = [];
    }
}
