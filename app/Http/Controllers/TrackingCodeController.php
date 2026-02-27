<?php

namespace App\Http\Controllers;

use App\Models\TrackingCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * TrackingCodeController
 *
 * Admin: full CRUD.
 * Manager: read-only on accounts they manage.
 */
class TrackingCodeController extends Controller
{
    /** GET /api/v1/tracking-codes?account_id= */
    public function index(Request $request): JsonResponse
    {
        $user  = $request->user();
        $query = TrackingCode::query()->with('affiliateAccount');

        if ($request->query('account_id')) {
            $query->where('affiliate_account_id', $request->query('account_id'));
        }

        // Manager: filter to managed accounts only
        if ($user->role === 'manager') {
            $managedIds = $user->accountUserRoles()->pluck('affiliate_account_id');
            $query->whereIn('affiliate_account_id', $managedIds);
        }

        $codes = $query->orderByDesc('created_at')
            ->paginate($request->query('per_page', 25));

        return response()->json(['success' => true, 'data' => $codes]);
    }

    /** POST /api/v1/tracking-codes (Admin only) */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'affiliate_account_id' => 'required|integer|exists:affiliate_accounts,id',
            'code'                 => 'required|string|max:100|unique:tracking_codes,code',
            'description'          => 'nullable|string|max:255',
            'is_active'            => 'boolean',
        ]);

        $code = TrackingCode::create($validated);

        return response()->json(['success' => true, 'data' => $code], 201);
    }

    /** PUT /api/v1/tracking-codes/{id} (Admin only) */
    public function update(Request $request, int $id): JsonResponse
    {
        $code = TrackingCode::findOrFail($id);

        $validated = $request->validate([
            'code'        => "sometimes|string|max:100|unique:tracking_codes,code,{$id}",
            'description' => 'nullable|string|max:255',
            'is_active'   => 'sometimes|boolean',
        ]);

        $code->update($validated);

        return response()->json(['success' => true, 'data' => $code]);
    }

    /** DELETE /api/v1/tracking-codes/{id} (Admin only) */
    public function destroy(int $id): JsonResponse
    {
        $code = TrackingCode::findOrFail($id);
        $code->delete();

        return response()->json(['success' => true, 'message' => 'Tracking code deleted.']);
    }
}
