<?php

namespace App\Http\Requests;

use App\Models\StorageLocation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStorageBoxRequest extends FormRequest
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
        $routeLocation = $this->route('location');
        $locationId = $routeLocation instanceof StorageLocation ? $routeLocation->id : 0;

        return [
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('storage_boxes', 'code')
                    ->where(fn ($query) => $query
                        ->where('storage_location_id', $locationId)
                        ->whereNull('deleted_at')),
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
            'code.unique' => 'Kode box sudah digunakan pada lokasi ini.',
            'code.max' => 'Kode box maksimal 50 karakter.',
        ];
    }
}
