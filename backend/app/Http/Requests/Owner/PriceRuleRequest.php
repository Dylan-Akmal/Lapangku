<?php

namespace App\Http\Requests\Owner;

use App\Models\Court;
use App\Models\CourtPriceRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PriceRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if ($ruleId = $this->route('rule')) {
            $owned = CourtPriceRule::ownedBy($user)->whereKey($ruleId)->exists();
        } else {
            $owned = Court::ownedBy($user)->whereKey($this->route('court'))->exists();
        }

        // Milik orang lain atau tidak ada: dijawab 404 agar keberadaannya tidak bocor.
        abort_unless($owned, 404);

        return true;
    }

    public function rules(): array
    {
        $wholeHour = '/^([01]\d|2[0-3]):00$/';

        return [
            'day_type' => [
                'required',
                Rule::in([CourtPriceRule::DAY_WEEKDAY, CourtPriceRule::DAY_WEEKEND]),
            ],
            'start_time' => ['required', 'date_format:H:i', 'regex:'.$wholeHour],
            'end_time' => ['required', 'date_format:H:i', 'regex:'.$wholeHour, 'after:start_time'],
            'price_per_hour' => ['required', 'integer', 'min:1000', 'max:10000000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $ruleId = $this->route('rule');
                $courtId = $ruleId
                    ? CourtPriceRule::whereKey($ruleId)->value('court_id')
                    : $this->route('court');

                $overlaps = CourtPriceRule::query()
                    ->where('court_id', $courtId)
                    ->where('day_type', $this->input('day_type'))
                    ->when($ruleId, fn ($query) => $query->where('id', '!=', $ruleId))
                    ->where('start_time', '<', $this->input('end_time'))
                    ->where('end_time', '>', $this->input('start_time'))
                    ->exists();

                if ($overlaps) {
                    $validator->errors()->add(
                        'start_time',
                        'Rentang jam bertabrakan dengan aturan harga lain pada jenis hari yang sama.'
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'day_type.required' => 'Jenis hari wajib dipilih.',
            'day_type.in' => 'Jenis hari harus weekday atau weekend.',
            'start_time.required' => 'Jam mulai wajib diisi.',
            'start_time.date_format' => 'Jam mulai harus berformat JJ:MM, contoh 17:00.',
            'start_time.regex' => 'Jam mulai harus tepat pada jam, contoh 17:00.',
            'end_time.required' => 'Jam selesai wajib diisi.',
            'end_time.date_format' => 'Jam selesai harus berformat JJ:MM, contoh 22:00.',
            'end_time.regex' => 'Jam selesai harus tepat pada jam, contoh 22:00.',
            'end_time.after' => 'Jam selesai harus lebih besar dari jam mulai.',
            'price_per_hour.required' => 'Harga per jam wajib diisi.',
            'price_per_hour.integer' => 'Harga per jam harus berupa angka rupiah tanpa titik atau koma.',
            'price_per_hour.min' => 'Harga minimal Rp 1.000 per jam.',
            'price_per_hour.max' => 'Harga maksimal Rp 10.000.000 per jam.',
        ];
    }
}