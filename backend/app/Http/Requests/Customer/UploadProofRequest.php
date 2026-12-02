<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class UploadProofRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'proof' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }

    public function messages(): array
    {
        return [
            'proof.required' => 'Bukti transfer wajib diunggah.',
            'proof.file' => 'Bukti transfer harus berupa berkas.',
            'proof.image' => 'Bukti transfer harus berupa gambar.',
            'proof.mimes' => 'Bukti transfer harus berformat JPG, PNG, atau WEBP.',
            'proof.max' => 'Ukuran bukti transfer maksimal 4 MB.',
        ];
    }
}