<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BillingSetting extends Model
{
    protected $fillable = [
        'partial_billing_enabled',
        'minimum_partial_amount',
        'fallback_percentages',
        'fallback_fixed_amounts',
        'max_daily_attempts_per_subscription',
        'suspend_after_days_past_due',
        'allow_service_on_partial_payment',
        'currency',
    ];

    protected function casts(): array
    {
        return [
            'partial_billing_enabled' => 'boolean',
            'minimum_partial_amount' => 'decimal:2',
            'fallback_percentages' => 'array',
            'fallback_fixed_amounts' => 'array',
            'allow_service_on_partial_payment' => 'boolean',
            'max_daily_attempts_per_subscription' => 'integer',
            'suspend_after_days_past_due' => 'integer',
        ];
    }

    public static function current(): self
    {
        return static::query()->first() ?? static::createFromConfig();
    }

    public static function createFromConfig(): self
    {
        return static::query()->create([
            'partial_billing_enabled' => true,
            'minimum_partial_amount' => config('billing.minimum_partial_amount', 50),
            'fallback_percentages' => config('billing.fallback_percentages', [100, 75, 50, 25]),
            'fallback_fixed_amounts' => config('billing.fallback_fixed_amounts', [500, 200, 100, 50]),
            'max_daily_attempts_per_subscription' => (int) config('billing.max_daily_attempts_per_subscription', 5),
            'suspend_after_days_past_due' => (int) config('billing.suspend_after_days_past_due', 7),
            'allow_service_on_partial_payment' => (bool) config('billing.allow_service_on_partial_payment', false),
            'currency' => (string) config('billing.currency', 'KES'),
        ]);
    }

    /**
     * @return list<float>
     */
    public function computeFallbackAmounts(float $balance, ?BillingPlan $plan = null): array
    {
        if ($balance <= 0) {
            return [];
        }

        $usePlan = $plan && $plan->use_custom_partial_collection;
        $minimum = (float) ($usePlan
            ? ($plan->minimum_partial_amount ?? $this->minimum_partial_amount)
            : $this->minimum_partial_amount);
        $percentages = $usePlan
            ? ($plan->fallback_percentages ?? [])
            : ($this->fallback_percentages ?? []);
        $fixed = $usePlan
            ? ($plan->fallback_fixed_amounts ?? [])
            : ($this->fallback_fixed_amounts ?? []);

        $amounts = [];
        foreach ($percentages as $p) {
            $candidate = round(((float) $p / 100) * $balance, 2);
            if ($candidate >= $minimum && $candidate <= $balance) {
                $amounts[] = $candidate;
            }
        }
        foreach ($fixed as $f) {
            $candidate = round((float) $f, 2);
            if ($candidate >= $minimum && $candidate <= $balance) {
                $amounts[] = $candidate;
            }
        }

        $amounts = array_values(array_unique($amounts));
        rsort($amounts);

        return $amounts;
    }

    public function partialBillingEnabled(?BillingPlan $plan = null): bool
    {
        if (! $this->partial_billing_enabled) {
            return false;
        }

        if ($plan && $plan->use_custom_partial_collection) {
            return true;
        }

        return $this->partial_billing_enabled;
    }

    /**
     * @return list<int>
     */
    public static function parsePercentages(?string $input): array
    {
        return collect(static::parseNumericList($input))
            ->map(fn ($v) => (int) round((float) $v))
            ->filter(fn ($v) => $v > 0 && $v <= 100)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return list<float>
     */
    public static function parseAmounts(?string $input): array
    {
        return collect(static::parseNumericList($input))
            ->map(fn ($v) => round((float) $v, 2))
            ->filter(fn ($v) => $v > 0)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();
    }

    /**
     * @return list<string>
     */
    private static function parseNumericList(?string $input): array
    {
        if ($input === null || trim($input) === '') {
            return [];
        }

        return preg_split('/[\s,;]+/', trim($input), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    public static function formatPercentages(array $values): string
    {
        return implode(', ', array_map('strval', $values));
    }

    public static function formatAmounts(array $values): string
    {
        return implode("\n", array_map(
            fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.'),
            $values
        ));
    }
}
