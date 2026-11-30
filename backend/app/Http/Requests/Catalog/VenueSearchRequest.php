<?php

namespace App\Http\Requests\Catalog;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VenueSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'sport' => ['nullable', 'string', 'max:50'],
            'sort' => ['nullable', Rule::in(['newest', 'rating', 'price'])],
        ];
    }

    public function messages(): array
    {
        return [
            'sort.in' => 'Urutan harus salah satu dari: newest, rating, price.',
        ];
    }
}