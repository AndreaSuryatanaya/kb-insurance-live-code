<?php

namespace App\Http\Requests;

use App\Rules\CustomerName;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Override;

class UpdateCustomerRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255', new CustomerName],
            'age' => ['required', 'integer', 'between:17,100'],
            'address' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
        ];
    }

    #[Override]
    public function messages(): array
    {
        return [
            'name.required' => 'Nama Customer wajib diisi.',
            'name.max' => 'Nama Customer maksimal 255 karakter.',
            'age.required' => 'Umur wajib diisi.',
            'age.integer' => 'Umur harus berupa angka bulat.',
            'age.between' => 'Umur harus antara 17 sampai 100 tahun.',
            'address.required' => 'Alamat wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'category_id.exists' => 'Kategori yang dipilih tidak tersedia.',
        ];
    }
}
