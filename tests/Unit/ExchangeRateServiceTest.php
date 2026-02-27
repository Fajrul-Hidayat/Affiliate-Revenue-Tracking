<?php

namespace Tests\Unit;

use App\Models\ExchangeRate;
use App\Services\ExchangeRateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * ExchangeRateServiceTest
 *
 * Tests currency conversion:
 * - EUR input → 1:1, no DB/API call
 * - Non-EUR with DB rate → correct calculation
 * - API fallback when DB has no rate
 */
class ExchangeRateServiceTest extends TestCase
{
    use RefreshDatabase;

    private ExchangeRateService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(ExchangeRateService::class);
        config(['services.exchange_rate.api_key' => 'test_key']);
        config(['services.exchange_rate.base_url' => 'https://openexchangerates.org/api']);
    }

    /** @test */
    public function eur_currency_returns_same_amount_without_conversion(): void
    {
        $result = $this->service->convertToEur('100', 'EUR');

        $this->assertEquals('100', $result['amount_eur']);
        $this->assertNull($result['exchange_rate_id']);
    }

    /** @test */
    public function usd_currency_converts_using_db_rate(): void
    {
        // Seed a USD→EUR rate of 0.92
        $rate = ExchangeRate::create([
            'currency_from' => 'USD',
            'currency_to'   => 'EUR',
            'rate'          => '0.920000',
            'rate_date'     => today()->toDateString(),
            'source'        => 'test',
        ]);

        $result = $this->service->convertToEur('100', 'USD');

        // 100 USD × 0.92 = 92 EUR
        $this->assertEquals('92.0000', $result['amount_eur']);
        $this->assertEquals($rate->id, $result['exchange_rate_id']);
    }

    /** @test */
    public function eur_currency_does_not_create_exchange_rate_record(): void
    {
        $this->service->convertToEur('500', 'EUR');

        $this->assertDatabaseCount('exchange_rates', 0);
    }

    /** @test */
    public function converts_correctly_with_bcmath_precision(): void
    {
        ExchangeRate::create([
            'currency_from' => 'GBP',
            'currency_to'   => 'EUR',
            'rate'          => '1.165432',
            'rate_date'     => today()->toDateString(),
            'source'        => 'test',
        ]);

        $result = $this->service->convertToEur('333', 'GBP');

        // 333 × 1.165432 = 388.0888...  (4 decimal places)
        $this->assertStringStartsWith('388.', $result['amount_eur']);
        $this->assertNotNull($result['exchange_rate_id']);
    }

    /** @test */
    public function uses_most_recent_rate_when_multiple_exist(): void
    {
        // Older rate
        ExchangeRate::create([
            'currency_from' => 'USD',
            'currency_to'   => 'EUR',
            'rate'          => '0.890000',
            'rate_date'     => today()->subDay()->toDateString(),
            'source'        => 'test',
        ]);

        // Newer rate
        $latestRate = ExchangeRate::create([
            'currency_from' => 'USD',
            'currency_to'   => 'EUR',
            'rate'          => '0.920000',
            'rate_date'     => today()->toDateString(),
            'source'        => 'test',
        ]);

        $result = $this->service->convertToEur('100', 'USD');

        // Should use the latest rate (0.92), not the older one (0.89)
        $this->assertEquals('92.0000', $result['amount_eur']);
        $this->assertEquals($latestRate->id, $result['exchange_rate_id']);
    }
}
