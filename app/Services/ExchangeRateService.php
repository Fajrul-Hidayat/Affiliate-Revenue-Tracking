<?php

namespace App\Services;

use App\Models\ExchangeRate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

/**
 * ExchangeRateService
 *
 * Converts monetary amounts from any currency to EUR using stored exchange rates.
 * Falls back to Open Exchange Rates API when no stored rate is available.
 *
 * IMPORTANT: All arithmetic uses bcmath — never PHP native float.
 */
class ExchangeRateService
{
    /**
     * Convert an amount to EUR.
     *
     * @param  string $amount    The original amount (string for safe bcmath arithmetic)
     * @param  string $currency  ISO 4217 currency code (e.g. 'USD', 'GBP')
     * @return array{amount_eur: string, exchange_rate_id: int|null}
     */
    public function convertToEur(string $amount, string $currency): array
    {
        // No conversion needed
        if ($currency === 'EUR') {
            return [
                'amount_eur'       => $amount,
                'exchange_rate_id' => null,
            ];
        }

        // Look up the most recent stored rate
        $rate = ExchangeRate::where('currency_from', $currency)
            ->where('currency_to', 'EUR')
            ->orderByDesc('rate_date')
            ->first();

        if (!$rate) {
            // Fetch from API and persist
            $rate = $this->fetchAndStoreRate($currency);
        }

        // Use bcmath: amount_eur = amount × rate (scale = 4 to match DECIMAL(15,4))
        $amountEur = bcmul($amount, (string) $rate->rate, 4);

        return [
            'amount_eur'       => $amountEur,
            'exchange_rate_id' => $rate->id,
        ];
    }

    /**
     * Fetch today's exchange rate for the given currency from Open Exchange Rates
     * and persist it in the database.
     *
     * @param  string $currency  ISO 4217 code
     * @return ExchangeRate
     * @throws \RuntimeException if the API call fails
     */
    public function fetchAndStoreRate(string $currency): ExchangeRate
    {
        $apiKey  = config('postback.exchange_rate_api_key');
        $baseUrl = config('postback.exchange_rate_base_url');

        $response = Http::timeout(10)->get("{$baseUrl}/latest.json", [
            'app_id'  => $apiKey,
            'symbols' => "EUR,{$currency}",
            'base'    => 'USD',
        ]);

        if (!$response->successful()) {
            Log::error('ExchangeRateService: API request failed', [
                'currency' => $currency,
                'status'   => $response->status(),
            ]);
            throw new \RuntimeException("Exchange rate API request failed for currency: {$currency}");
        }

        $data  = $response->json();
        $rates = $data['rates'] ?? [];

        if (!isset($rates['EUR']) || !isset($rates[$currency])) {
            throw new \RuntimeException("Exchange rate API response missing EUR or {$currency} rate");
        }

        // Open Exchange Rates provides rates relative to USD.
        // To get EUR per 1 unit of $currency: (rates['EUR'] / rates[$currency])
        $usdToEur      = (string) $rates['EUR'];
        $usdToCurrency = (string) $rates[$currency];
        $rateToEur     = bcdiv($usdToEur, $usdToCurrency, 8); // 8 digits for intermediate

        $today = Carbon::today()->toDateString();

        // Use updateOrCreate to respect the unique constraint
        $exchangeRate = ExchangeRate::updateOrCreate(
            [
                'currency_from' => $currency,
                'currency_to'   => 'EUR',
                'rate_date'     => $today,
            ],
            [
                'rate'   => $rateToEur,
                'source' => 'open_exchange_rates',
            ]
        );

        Log::info("ExchangeRateService: stored rate {$currency}→EUR = {$rateToEur} for {$today}");

        return $exchangeRate;
    }

    /**
     * Fetch and store rates for a list of currencies (used by the scheduled command).
     *
     * @param  array $currencies  List of ISO 4217 codes
     */
    public function updateRates(array $currencies = ['USD', 'GBP', 'JPY', 'AUD', 'CAD', 'CHF']): void
    {
        foreach ($currencies as $currency) {
            try {
                $this->fetchAndStoreRate($currency);
            } catch (\Throwable $e) {
                Log::error("ExchangeRateService: failed to update rate for {$currency}: {$e->getMessage()}");
            }
        }
    }
}
