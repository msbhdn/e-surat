<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStorageBoxRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $locationId = $this->integer('storage_location_id');

        return [
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('storage_boxes', 'code')
                    ->where(fn ($query) => $query
                        ->where('storage_location_id', $locationId)
                        ->whereNull('deleted_at'))
                    ->ignore($this->route('box')),
            ],
            'storage_location_id' => [
                'required',
                'integer',
                Rule::exists('storage_locations', 'id')->whereNull('deleted_at'),
            ],
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'Kode box wajib diisi.',
            'code.unique' => 'Kode box sudah digunakan pada lokasi tujuan.',
            'code.max' => 'Kode box maksimal 50 karakter.',
            'storage_location_id.required' => 'Lokasi tujuan wajib dipilih.',
            'storage_location_id.exists' => 'Lokasi tujuan tidak ditemukan.',
        ];
    }
}
