<?php

namespace App\Http\Controllers;

use App\Models\CommissionRule;
use App\Services\CommissionRuleValidator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * CommissionRuleController (Admin only)
 *
 * Validates that total percentage rules for an account never exceed 100%.
 * Uses CommissionRuleValidator from the Database Agent.
 */
class CommissionRuleController extends Controller
{
    /** GET /api/v1/commission-rules?account_id= */
    public function index(Request $request): JsonResponse
    {
        $request->validate(['account_id' => 'nullable|integer|exists:affiliate_accounts,id']);

        $query = CommissionRule::query()
            ->whereNull('deleted_at')
            ->with('payee:id,name')
            ->orderBy('affiliate_account_id')
            ->orderBy('priority');

        if ($request->filled('account_id')) {
            $query->where('affiliate_account_id', $request->integer('account_id'));
        }

        $rules = $query->get()->map(fn($r) => [
            'id'                   => $r->id,
            'affiliate_account_id' => $r->affiliate_account_id,
            'payee_user_id'        => $r->payee_user_id,
            'payee_name'           => $r->payee?->name ?? 'N/A',
            'payee_role'           => $r->payee_role,
            'type'                 => $r->type,
            'amount'               => $r->amount,
            'priority'             => $r->priority,
        ]);

        $meta = ['remaining_percentage' => null];
        if ($request->filled('account_id')) {
            $meta['remaining_percentage'] = CommissionRuleValidator::getRemainingPercentage(
                $request->integer('account_id')
            );
        }

        return response()->json([
            'success' => true,
            'data'    => $rules,
            'meta'    => $meta,
        ]);
    }

    /** POST /api/v1/commission-rules */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'affiliate_account_id' => 'required|integer|exists:affiliate_accounts,id',
            'payee_user_id'        => 'required|integer|exists:users,id',
            'payee_role'           => ['required', Rule::in(['affiliate', 'referrer', 'manager', 'admin'])],
            'type'                 => ['required', Rule::in(['percentage', 'fixed'])],
            'amount'               => 'required|numeric|min:0.0001|max:100',
            'priority'             => 'integer|min:1',
        ]);

        // Validate total percentage cap
        if ($validated['type'] === 'percentage') {
            if (!CommissionRuleValidator::validateTotalPercentage(
                $validated['affiliate_account_id'],
                (string) $validated['amount'],
                $validated['type']
            )) {
                return response()->json([
                    'success'    => false,
                    'error_code' => 'PERCENTAGE_EXCEEDS_100',
                    'message'    => 'Total percentage for this account would exceed 100%.',
                    'meta'       => [
                        'remaining' => CommissionRuleValidator::getRemainingPercentage($validated['affiliate_account_id']),
                    ],
                ], 422);
            }
        }

        $rule = CommissionRule::create($validated);

        return response()->json(['success' => true, 'data' => $rule], 201);
    }

    /** PUT /api/v1/commission-rules/{id} */
    public function update(Request $request, int $id): JsonResponse
    {
        $rule = CommissionRule::findOrFail($id);

        $validated = $request->validate([
            'payee_user_id' => 'sometimes|integer|exists:users,id',
            'payee_role'    => ['sometimes', Rule::in(['affiliate', 'referrer', 'manager', 'admin'])],
            'type'          => ['sometimes', Rule::in(['percentage', 'fixed'])],
            'amount'        => 'sometimes|numeric|min:0.0001|max:100',
            'priority'      => 'sometimes|integer|min:1',
        ]);

        $newType   = $validated['type']   ?? $rule->type;
        $newAmount = $validated['amount'] ?? $rule->amount;

        if ($newType === 'percentage') {
            if (!CommissionRuleValidator::validateTotalPercentage(
                $rule->affiliate_account_id,
                (string) $newAmount,
                $newType,
                $id // exclude current rule from total
            )) {
                return response()->json([
                    'success'    => false,
                    'error_code' => 'PERCENTAGE_EXCEEDS_100',
                    'message'    => 'Update would push total percentage above 100%.',
                    'meta'       => [
                        'remaining' => CommissionRuleValidator::getRemainingPercentage($rule->affiliate_account_id, $id),
                    ],
                ], 422);
            }
        }

        $rule->update($validated);

        return response()->json(['success' => true, 'data' => $rule]);
    }

    /** DELETE /api/v1/commission-rules/{id} */
    public function destroy(int $id): JsonResponse
    {
        $rule = CommissionRule::findOrFail($id);
        $rule->delete(); // soft delete

        return response()->json(['success' => true, 'message' => 'Commission rule deleted.']);
    }
}
