<?php

namespace App\Http\Requests\Customer;

use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CreateBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'court_id' => ['required', 'integer', 'exists:courts,id'],
            'booking_date' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:today',
                'before_or_equal:'.now()->addDays(BookingService::MAX_DAYS_AHEAD)->toDateString(),
            ],
            'start_time' => ['required', 'date_format:H:i', 'regex:/^([01]\d|2[0-3]):00$/'],
            'duration_hours' => ['required', 'integer', 'min:1', 'max:'.BookingService::MAX_HOURS],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $start = Carbon::parse(
                    $this->input('booking_date').' '.$this->input('start_time')
                );

                if ($start->lte(now())) {
                    $validator->errors()->add('start_time', 'Jam mulai sudah lewat.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'court_id.required' => 'Lapangan wajib dipilih.',
            'court_id.exists' => 'Lapangan tidak ditemukan.',
            'booking_date.required' => 'Tanggal wajib diisi.',
            'booking_date.date_format' => 'Tanggal harus berformat TTTT-BB-HH, contoh 2026-12-10.',
            'booking_date.after_or_equal' => 'Tanggal tidak boleh sebelum hari ini.',
            'booking_date.before_or_equal' => 'Tanggal paling jauh 30 hari ke depan.',
            'start_time.required' => 'Jam mulai wajib diisi.',
            'start_time.date_format' => 'Jam mulai harus berformat JJ:MM, contoh 18:00.',
            'start_time.regex' => 'Jam mulai harus tepat pada jam, contoh 18:00.',
            'duration_hours.required' => 'Durasi wajib diisi.',
            'duration_hours.min' => 'Durasi minimal 1 jam.',
            'duration_hours.max' => 'Durasi maksimal 4 jam.',
            'notes.max' => 'Catatan maksimal 255 karakter.',
        ];
    }
}