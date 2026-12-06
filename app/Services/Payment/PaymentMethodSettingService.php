<?php

namespace App\Services\Payment;

use App\Models\PaymentMethodSetting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class PaymentMethodSettingService
{
    private const CACHE_KEY = 'payment_method_settings:all';

    /**
     * @return Collection<int, PaymentMethodSetting>
     */
    public function all(): Collection
    {
        return Cache::remember(self::CACHE_KEY, now()->addMinutes(30), function () {
            return PaymentMethodSetting::query()
                ->orderBy('sort')
                ->orderBy('code')
                ->get();
        });
    }

    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return list<string>
     */
    public function enabledMethodCodes(): array
    {
        return $this->all()
            ->where('group', 'method')
            ->filter(fn (PaymentMethodSetting $row) => $row->isEnabled())
            ->pluck('code')
            ->map(fn ($code) => strtolower((string) $code))
            ->values()
            ->all();
    }

    /**
     * @return list<string>
     */
    public function enabledChannelCodes(): array
    {
        return $this->all()
            ->where('group', 'channel')
            ->filter(fn (PaymentMethodSetting $row) => $row->isEnabled())
            ->pluck('code')
            ->map(fn ($code) => strtoupper((string) $code))
            ->values()
            ->all();
    }

    public function isMethodEnabled(string $code): bool
    {
        $code = strtolower($code);
        if ($code === 'credit-card-cash') {
            // cash or card path — allow if either related method is on
            return in_array('cash', $this->enabledMethodCodes(), true)
                || in_array('credit-card', $this->enabledMethodCodes(), true);
        }

        return in_array($code, $this->enabledMethodCodes(), true);
    }

    public function isChannelEnabled(string $code): bool
    {
        return in_array(strtoupper($code), $this->enabledChannelCodes(), true);
    }

    /**
     * @param  list<string>  $codes
     * @return list<array{code: string, name: string, name_th: string|null, group: string, is_enabled: bool}>
     */
    public function describeAvailable(array $codes, string $group = 'method'): array
    {
        $wanted = collect($codes)->map(
            fn ($c) => $group === 'channel' ? strtoupper((string) $c) : strtolower((string) $c)
        )->all();

        return $this->all()
            ->where('group', $group)
            ->filter(function (PaymentMethodSetting $row) use ($wanted, $group) {
                $code = $group === 'channel' ? strtoupper($row->code) : strtolower($row->code);

                return in_array($code, $wanted, true) && $row->isEnabled();
            })
            ->map(fn (PaymentMethodSetting $row) => [
                'code' => $row->code,
                'name' => $row->name,
                'name_th' => $row->name_th,
                'group' => $row->group,
                'is_enabled' => true,
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{code: string, name: string, name_th: string|null, group: string, is_enabled: bool}>
     */
    public function listForApi(?string $group = null): array
    {
        return $this->all()
            ->when($group, fn ($c) => $c->where('group', $group))
            ->map(fn (PaymentMethodSetting $row) => [
                'code' => $row->code,
                'name' => $row->name,
                'name_th' => $row->name_th,
                'group' => $row->group,
                'is_enabled' => $row->isEnabled(),
            ])
            ->values()
            ->all();
    }
}
