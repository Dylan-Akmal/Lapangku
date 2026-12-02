<?php

namespace App\Http\Requests\Owner;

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
            'venue_id' => ['nullable', 'integer'],
            'court_id' => ['nullable', 'integer'],
            'date' => ['nullable', 'date_format:Y-m-d'],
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
            'needs_review' => ['nullable', Rule::in(['1', '0', 'true', 'false', true, false])],
        ];
    }

    public function messages(): array
    {
        return [
            'date.date_format' => 'Tanggal harus berformat TTTT-BB-HH, contoh 2026-12-10.',
            'status.in' => 'Status harus salah satu dari: pending_payment, confirmed, completed, cancelled, expired.',
            'needs_review.in' => 'Nilai needs_review harus true atau false.',
        ];
    }
}