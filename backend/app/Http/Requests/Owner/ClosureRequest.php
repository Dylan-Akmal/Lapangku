<?php

namespace App\Http\Requests\Owner;

use App\Models\Court;
use App\Models\CourtClosure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ClosureRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Milik orang lain atau tidak ada: dijawab 404 agar keberadaannya tidak bocor.
        abort_unless(
            Court::ownedBy($this->user())->whereKey($this->route('court'))->exists(),
            404
        );

        return true;
    }

    public function rules(): array
    {
        $wholeHour = '/^\d{4}-\d{2}-\d{2} ([01]\d|2[0-3]):00$/';

        return [
            'start_at' => ['required', 'date_format:Y-m-d H:i', 'regex:'.$wholeHour],
            'end_at' => [
                'required',
                'date_format:Y-m-d H:i',
                'regex:'.$wholeHour,
                'after:start_at',
                'after:now',
            ],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $overlaps = CourtClosure::query()
                    ->where('court_id', $this->route('court'))
                    ->where('start_at', '<', $this->input('end_at'))
                    ->where('end_at', '>', $this->input('start_at'))
                    ->exists();

                if ($overlaps) {
                    $validator->errors()->add(
                        'start_at',
                        'Rentang waktu bertabrakan dengan penutupan lain pada lapangan ini.'
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'start_at.required' => 'Waktu mulai penutupan wajib diisi.',
            'start_at.date_format' => 'Waktu harus berformat TTTT-BB-HH JJ:MM, contoh 2026-12-10 08:00.',
            'start_at.regex' => 'Waktu harus tepat pada jam, contoh 2026-12-10 08:00.',
            'end_at.required' => 'Waktu selesai penutupan wajib diisi.',
            'end_at.date_format' => 'Waktu harus berformat TTTT-BB-HH JJ:MM, contoh 2026-12-10 12:00.',
            'end_at.regex' => 'Waktu harus tepat pada jam, contoh 2026-12-10 12:00.',
            'end_at.after' => 'Waktu selesai harus lebih besar dari waktu mulai dan belum lewat.',
            'reason.max' => 'Alasan maksimal 255 karakter.',
        ];
    }
}