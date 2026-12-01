<?php

namespace App\Http\Requests\Customer;

use App\Models\Booking;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BookingListRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => [
                'nullable',
                Rule::in([
                    Booking::STATUS_PENDING_PAYMENT,
                    Booking::STATUS_CONFIRMED,
                    Booking::STATUS_COMPLETED,
                    Booking::STATUS_CANCELLED,
                    Booking::STATUS_EXPIRED,
                ]),
            ],
            // Aturan "boolean" bawaan menolak teks "true" dari query string,
            // jadi nilai yang diterima ditulis sendiri di sini.
            'upcoming' => ['nullable', Rule::in(['1', '0', 'true', 'false', true, false])],
        ];
    }

    public function messages(): array
    {
        return [
            'status.in' => 'Status harus salah satu dari: pending_payment, confirmed, completed, cancelled, expired.',
            'upcoming.in' => 'Nilai upcoming harus true atau false.',
        ];
    }
}