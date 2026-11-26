<?php

namespace App\Services;

use App\Models\Court;
use App\Models\CourtPriceRule;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class PriceCalculator
{
    /**
     * Rincian harga per jam untuk sewa yang dimulai pada $start selama $hours jam.
     *
     * @return array<int, array{start: string, price: int}>
     */
    public function slotPrices(Court $court, CarbonInterface $start, int $hours): array
    {
        $rules = $court->priceRules()->get();

        $slots = [];

        for ($i = 0; $i < $hours; $i++) {
            $slotStart = $start->copy()->addHours($i);

            $slots[] = [
                'start' => $slotStart->toDateTimeString(),
                'price' => $this->priceForSlot($court, $rules, $slotStart),
            ];
        }

        return $slots;
    }

    /** Total harga untuk sewa yang dimulai pada $start selama $hours jam. */
    public function total(Court $court, CarbonInterface $start, int $hours): int
    {
        return (int) array_sum(array_column($this->slotPrices($court, $start, $hours), 'price'));
    }

    /** @param Collection<int, CourtPriceRule> $rules */
    private function priceForSlot(Court $court, Collection $rules, CarbonInterface $slotStart): int
    {
        $dayType = $slotStart->isWeekend()
            ? CourtPriceRule::DAY_WEEKEND
            : CourtPriceRule::DAY_WEEKDAY;

        $time = $slotStart->format('H:i:s');

        $rule = $rules->first(
            fn (CourtPriceRule $rule) => $rule->day_type === $dayType
                && $rule->start_time <= $time
                && $time < $rule->end_time
        );

        return $rule?->price_per_hour ?? $court->base_price_per_hour;
    }
}