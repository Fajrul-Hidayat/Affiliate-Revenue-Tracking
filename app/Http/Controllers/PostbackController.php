<?php

namespace App\Http\Controllers;

use App\Models\PostbackLog;
use App\Models\TrackingCode;
use App\Services\ExchangeRateService;
use App\Services\RevenueDistributionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

/**
 * PostbackController
 *
 * PUBLIC endpoint — no authentication required.
 * Receives server-to-server conversion pings from ad networks.
 *
 * Route: GET /postback  (defined in routes/web.php)
 *
 * Query params:
 *   - secret    (required) Shared secret token
 *   - code      (required) Tracking code string
 *   - revenue   (required) Numeric amount
 *   - currency  (required) ISO 4217 code
 *   - click_id  (optional) Ad network click ID for deduplication
 */
class PostbackController extends Controller
{
    public function __construct(
        private readonly ExchangeRateService        $exchangeRateService,
        private readonly RevenueDistributionService  $distributionService,
    ) {}

    public function receive(Request $request): JsonResponse
    {
        // ── STEP 0: IP Whitelist (if configured) ──────────────────────────────
        $allowedIps = config('postback.allowed_ips', []);
        if (!empty($allowedIps) && !in_array($request->ip(), $allowedIps)) {
            Log::warning('PostbackController: request from non-whitelisted IP', [
                'ip' => $request->ip(),
            ]);
            $this->logInvalidAttempt($request);
            return response()->json(['status' => 'forbidden'], 403);
        }

        // ── STEP 1: Validate secret or HMAC signature ─────────────────────────
        if (config('postback.use_hmac', false)) {
            // HMAC mode: verify sig = hash_hmac('sha256', canonical_query, hmac_secret)
            if (!$this->validateHmacSignature($request)) {
                $this->logInvalidAttempt($request);
                return response()->json(['status' => 'invalid_signature'], 400);
            }
        } else {
            // Plain secret mode (legacy)
            $secret = config('postback.secret');
            if (empty($secret) || $request->query('secret') !== $secret) {
                $this->logInvalidAttempt($request);
                return response()->json(['status' => 'invalid'], 400);
            }
        }

        // ── STEP 2: Validate required parameters ──────────────────────────────
        $validated = $request->validate([
            'code'     => 'required|string|exists:tracking_codes,code',
            'revenue'  => 'required|numeric|min:0.0001',
            'currency' => ['required', 'string', 'size:3', Rule::in($this->supportedCurrencies())],
        ]);

        // ── STEP 3: Resolve active tracking code → affiliate account ──────────
        $trackingCode = TrackingCode::where('code', $validated['code'])
            ->where('is_active', true)
            ->firstOrFail();

        // ── STEP 4: Convert currency to EUR ───────────────────────────────────
        try {
            $conversion = $this->exchangeRateService->convertToEur(
                (string) $validated['revenue'],
                strtoupper($validated['currency'])
            );
        } catch (\Throwable $e) {
            Log::error('PostbackController: exchange rate conversion failed', [
                'error'    => $e->getMessage(),
                'currency' => $validated['currency'],
            ]);
            return response()->json(['status' => 'error', 'message' => 'Exchange rate unavailable.'], 503);
        }

        // ── STEP 5: Save PostbackLog ───────────────────────────────────────────
        $log = PostbackLog::create([
            'tracking_code_id'   => $trackingCode->id,
            'revenue_amount'     => (string) $validated['revenue'],
            'currency'           => strtoupper($validated['currency']),
            'revenue_amount_eur' => $conversion['amount_eur'],
            'exchange_rate_id'   => $conversion['exchange_rate_id'],
            'click_id'           => $request->query('click_id'),
            'raw_payload'        => $request->query(),
            'ip_address'         => $request->ip(),
            'is_valid'           => true,
            'is_processed'       => false,
            'received_at'        => now(),
        ]);

        // ── STEP 6: Distribute revenue ────────────────────────────────────────
        try {
            $this->distributionService->distribute($log->id, $trackingCode->affiliate_account_id);
        } catch (\Throwable $e) {
            Log::error('PostbackController: distribution failed', [
                'postback_log_id' => $log->id,
                'error'           => $e->getMessage(),
            ]);
            // Return 200 — postback was received; distribution can be retried
        }

        return response()->json(['status' => 'ok'], 200);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function logInvalidAttempt(Request $request): void
    {
        try {
            PostbackLog::create([
                'tracking_code_id'   => null,
                'revenue_amount'     => '0',
                'currency'           => 'EUR',
                'revenue_amount_eur' => null,
                'exchange_rate_id'   => null,
                'click_id'           => null,
                'raw_payload'        => $request->query(),
                'ip_address'         => $request->ip(),
                'is_valid'           => false,
                'is_processed'       => false,
                'received_at'        => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('PostbackController: could not log invalid attempt', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Validate HMAC-SHA256 signature.
     *
     * The sender must compute:
     *   sig = hash_hmac('sha256', canonical_query_string, POSTBACK_HMAC_SECRET)
     *
     * Canonical query string = all params EXCEPT `sig`, sorted alphabetically, url-encoded.
     * Example: code=zyanis&currency=EUR&revenue=100.00
     */
    private function validateHmacSignature(Request $request): bool
    {
        $hmacSecret = config('postback.hmac_secret', '');
        if (empty($hmacSecret)) {
            Log::error('PostbackController: HMAC mode enabled but POSTBACK_HMAC_SECRET is empty.');
            return false;
        }

        $providedSig = $request->query('sig', '');
        if (empty($providedSig)) {
            return false;
        }

        // Build canonical query string from all params except `sig`
        $params = $request->query();
        unset($params['sig']);
        ksort($params); // sort alphabetically
        $canonical = http_build_query($params);

        $expectedSig = hash_hmac('sha256', $canonical, $hmacSecret);

        return hash_equals($expectedSig, $providedSig);
    }

    private function supportedCurrencies(): array
    {
        return ['EUR', 'USD', 'GBP', 'JPY', 'AUD', 'CAD', 'CHF', 'CNY', 'SEK', 'NZD', 'NOK', 'DKK', 'PLN', 'HUF'];
    }
}
