<?php

namespace App\Console\Commands;

use App\Services\ExchangeRateService;
use Illuminate\Console\Command;

/**
 * UpdateExchangeRatesCommand
 *
 * Fetches the latest exchange rates from Open Exchange Rates API
 * and stores them in the exchange_rates table.
 *
 * Schedule: every day at 01:00
 *
 * Usage: php artisan exchange-rates:update
 */
class UpdateExchangeRatesCommand extends Command
{
    protected $signature   = 'exchange-rates:update';
    protected $description = 'Fetch and store latest exchange rates for configured currencies';

    public function __construct(private readonly ExchangeRateService $exchangeRateService)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $currencies = ['USD', 'GBP', 'JPY', 'AUD', 'CAD', 'CHF', 'CNY', 'SEK', 'NOK', 'DKK', 'PLN', 'HUF'];

        $this->info('Updating exchange rates...');

        foreach ($currencies as $currency) {
            try {
                $rate = $this->exchangeRateService->fetchAndStoreRate($currency);
                $this->line("  ✓ {$currency} → EUR: {$rate->rate} (date: {$rate->rate_date})");
            } catch (\Throwable $e) {
                $this->error("  ✗ {$currency}: {$e->getMessage()}");
            }
        }

        $this->info('Exchange rates update complete.');
        return self::SUCCESS;
    }
}
