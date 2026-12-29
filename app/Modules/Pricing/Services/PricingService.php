<?php

namespace App\Modules\Pricing\Services;

use App\Modules\Booking\Models\Hall;
use App\Modules\Pricing\Models\TariffRule;
use App\Modules\Tenancy\Support\TenantContext;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class PricingService
{
    public function __construct(private TenantContext $context) {}

    /**
     * @return array{amount: int, currency: string, lines: list<array<string, mixed>>}
     */
    public function quote(Hall $hall, CarbonInterface $startsAt, CarbonInterface $endsAt): array
    {
        $tenant = $this->context->require();
        $timezone = $tenant->timezone ?: 'Europe/Moscow';
        $localStart = CarbonImmutable::parse($startsAt)->timezone($timezone);
        $localEnd = CarbonImmutable::parse($endsAt)->timezone($timezone);

        if ($localEnd->lessThanOrEqualTo($localStart)) {
            throw ValidationException::withMessages([
                'ends_at' => 'Окончание должно быть позже начала.',
            ]);
        }

        $rules = TariffRule::query()
            ->where(function ($query) use ($hall) {
                $query->whereNull('hall_id')->orWhere('hall_id', $hall->id);
            })
            ->get();

        $points = $this->splitPoints($localStart, $localEnd, $rules);
        $lines = [];
        $amount = 0;

        for ($i = 0; $i < count($points) - 1; $i++) {
            $sliceStart = $points[$i];
            $sliceEnd = $points[$i + 1];

            if ($sliceEnd->lessThanOrEqualTo($sliceStart)) {
                continue;
            }

            $rule = $this->matchRule($rules, $hall, $sliceStart, $sliceEnd);

            if ($rule === null) {
                throw ValidationException::withMessages([
                    'starts_at' => 'Нет тарифа для выбранного интервала.',
                ]);
            }

            $minutes = $sliceStart->diffInMinutes($sliceEnd);
            $lineAmount = (int) round($rule->price_per_hour * $minutes / 60);
            $amount += $lineAmount;

            $lines[] = [
                'tariff_rule_id' => $rule->id,
                'starts_at' => $sliceStart->utc()->toIso8601String(),
                'ends_at' => $sliceEnd->utc()->toIso8601String(),
                'local_from' => $sliceStart->format('H:i'),
                'local_to' => $sliceEnd->format('H:i'),
                'price_per_hour' => $rule->price_per_hour,
                'amount' => $lineAmount,
            ];
        }

        return [
            'amount' => $amount,
            'currency' => 'RUB',
            'lines' => $lines,
        ];
    }

    /**
     * @param  Collection<int, TariffRule>  $rules
     * @return list<CarbonImmutable>
     */
    private function splitPoints(CarbonImmutable $start, CarbonImmutable $end, Collection $rules): array
    {
        $points = [$start, $end];

        foreach ($rules as $rule) {
            foreach ([$rule->time_from, $rule->time_to] as $boundary) {
                if ($boundary === null) {
                    continue;
                }

                $point = $start->setTimeFromTimeString(substr((string) $boundary, 0, 8));

                if ($point->greaterThan($start) && $point->lessThan($end)) {
                    $points[] = $point;
                }
            }
        }

        usort($points, fn (CarbonImmutable $a, CarbonImmutable $b) => $a <=> $b);

        $unique = [];

        foreach ($points as $point) {
            if ($unique === [] || ! $unique[array_key_last($unique)]->equalTo($point)) {
                $unique[] = $point;
            }
        }

        return $unique;
    }

    /**
     * @param  Collection<int, TariffRule>  $rules
     */
    private function matchRule(Collection $rules, Hall $hall, CarbonImmutable $sliceStart, CarbonImmutable $sliceEnd): ?TariffRule
    {
        $weekday = $sliceStart->dayOfWeek;
        $from = $sliceStart->format('H:i:s');
        $to = $sliceEnd->format('H:i:s');

        return $rules
            ->filter(function (TariffRule $rule) use ($hall, $weekday, $from, $to) {
                if ($rule->hall_id !== null && $rule->hall_id !== $hall->id) {
                    return false;
                }

                if ($rule->weekday !== null && $rule->weekday !== $weekday) {
                    return false;
                }

                if ($rule->time_from !== null && $from < substr((string) $rule->time_from, 0, 8)) {
                    return false;
                }

                if ($rule->time_to !== null && $to > substr((string) $rule->time_to, 0, 8)) {
                    return false;
                }

                return true;
            })
            ->sortByDesc(fn (TariffRule $rule) => [$rule->specificity(), $rule->id])
            ->first();
    }
}
