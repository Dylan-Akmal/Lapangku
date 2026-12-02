<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;

class MonthlyReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'year' => ['nullable', 'integer', 'min:2020', 'max:2100'],
            'month' => ['nullable', 'integer', 'min:1', 'max:12'],
            'venue_id' => ['nullable', 'integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'year.integer' => 'Tahun harus berupa angka.',
            'year.min' => 'Tahun paling awal 2020.',
            'year.max' => 'Tahun paling akhir 2100.',
            'month.integer' => 'Bulan harus berupa angka.',
            'month.min' => 'Bulan harus antara 1 dan 12.',
            'month.max' => 'Bulan harus antara 1 dan 12.',
        ];
    }
}