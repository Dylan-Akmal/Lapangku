<?php

namespace App\Http\Requests\Owner;

use App\Models\Court;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CourtRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if ($courtId = $this->route('court')) {
            $owned = Court::ownedBy($user)->whereKey($courtId)->exists();
        } else {
            $owned = $user->venues()->whereKey($this->route('venue'))->exists();
        }

        // Milik orang lain atau tidak ada: dijawab 404 agar keberadaannya tidak bocor.
        abort_unless($owned, 404);

        return true;
    }

    public function rules(): array
    {
        $courtId = $this->route('court');
        $venueId = $courtId
            ? Court::whereKey($courtId)->value('venue_id')
            : $this->route('venue');

        return [
            'sport_type_id' => ['required', 'integer', 'exists:sport_types,id'],
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('courts', 'name')
                    ->where('venue_id', $venueId)
                    ->ignore($courtId),
            ],
            'surface' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:1000'],
            'base_price_per_hour' => ['required', 'integer', 'min:1000', 'max:10000000'],
            'is_active' => ['sometimes', 'required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'sport_type_id.required' => 'Cabang olahraga wajib dipilih.',
            'sport_type_id.exists' => 'Cabang olahraga tidak ditemukan.',
            'name.required' => 'Nama lapangan wajib diisi.',
            'name.unique' => 'Nama lapangan sudah dipakai di tempat ini.',
            'base_price_per_hour.required' => 'Harga per jam wajib diisi.',
            'base_price_per_hour.integer' => 'Harga per jam harus berupa angka rupiah tanpa titik atau koma.',
            'base_price_per_hour.min' => 'Harga minimal Rp 1.000 per jam.',
            'base_price_per_hour.max' => 'Harga maksimal Rp 10.000.000 per jam.',
        ];
    }
}