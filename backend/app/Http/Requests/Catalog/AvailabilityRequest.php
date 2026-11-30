<?php

namespace App\Http\Requests\Catalog;

use Illuminate\Foundation\Http\FormRequest;

class AvailabilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'date' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:today',
                'before_or_equal:'.now()->addDays(30)->toDateString(),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'date.required' => 'Tanggal wajib diisi.',
            'date.date_format' => 'Tanggal harus berformat TTTT-BB-HH, contoh 2026-12-10.',
            'date.after_or_equal' => 'Tanggal tidak boleh sebelum hari ini.',
            'date.before_or_equal' => 'Tanggal paling jauh 30 hari ke depan.',
        ];
    }
}