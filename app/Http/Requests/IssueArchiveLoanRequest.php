<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IssueArchiveLoanRequest extends FormRequest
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
        return [
            'borrower_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('is_active', true),
            ],
            'due_at' => ['required', 'date', 'after_or_equal:today'],
            'purpose' => ['nullable', 'string', 'max:255'],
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
            'borrower_id.required' => 'Peminjam wajib dipilih.',
            'borrower_id.exists' => 'Peminjam tidak ditemukan atau tidak aktif.',
            'due_at.required' => 'Tanggal jatuh tempo wajib diisi.',
            'due_at.after_or_equal' => 'Tanggal jatuh tempo tidak boleh sebelum hari ini.',
            'purpose.max' => 'Keperluan peminjaman maksimal 255 karakter.',
        ];
    }
}
