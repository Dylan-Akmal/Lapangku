<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;

class VenueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'open_time' => ['required', 'date_format:H:i'],
            'close_time' => ['required', 'date_format:H:i', 'after:open_time'],
            'cancellation_hours' => ['sometimes', 'required', 'integer', 'min:0', 'max:168'],
            'payment_bank_name' => ['nullable', 'string', 'max:50'],
            'payment_account_number' => ['nullable', 'string', 'max:30', 'regex:/^[0-9]{5,30}$/'],
            'payment_account_holder' => ['nullable', 'string', 'max:100'],
            'is_active' => ['sometimes', 'required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama tempat wajib diisi.',
            'address.required' => 'Alamat wajib diisi.',
            'city.required' => 'Kota wajib diisi.',
            'phone.regex' => 'Format nomor telepon tidak valid.',
            'open_time.required' => 'Jam buka wajib diisi.',
            'open_time.date_format' => 'Jam buka harus berformat JJ:MM, contoh 08:00.',
            'close_time.required' => 'Jam tutup wajib diisi.',
            'close_time.date_format' => 'Jam tutup harus berformat JJ:MM, contoh 22:00.',
            'close_time.after' => 'Jam tutup harus lebih besar dari jam buka.',
            'cancellation_hours.integer' => 'Batas pembatalan harus berupa angka jam.',
            'payment_account_number.regex' => 'Nomor rekening harus berupa 5 sampai 30 digit angka.',
        ];
    }
}