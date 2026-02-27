<?php

namespace App\Http\Controllers;

use App\Models\AffiliateAccount;
use App\Models\AccountUserRole;
use App\Models\RevenueDistribution;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * AffiliateAccountController
 *
 * Admin: full CRUD.
 * Manager: read-only on accounts they manage.
 * Role filtering is enforced at the route level via RequireRole middleware.
 */
class AffiliateAccountController extends Controller
{
    /** GET /api/v1/affiliate-accounts */
    public function index(Request $request): JsonResponse
    {
        $user  = $request->user();
        $query = AffiliateAccount::query()->with(['trackingCodes', 'accountUserRoles.user']);

        // Managers only see accounts assigned to them
        if ($user->role === 'manager') {
            $accountIds = $user->accountUserRoles()->pluck('affiliate_account_id');
            $query->whereIn('id', $accountIds);
        }

        $accounts = $query->withCount('trackingCodes')
            ->orderByDesc('created_at')
            ->paginate($request->query('per_page', 25));

        return response()->json(['success' => true, 'data' => $accounts]);
    }

    /** GET /api/v1/affiliate-accounts/{id} */
    public function show(Request $request, int $id): JsonResponse
    {
        $account = AffiliateAccount::with(['trackingCodes', 'accountUserRoles.user'])
            ->withCount('trackingCodes')
            ->findOrFail($id);

        $this->authorizeMangerAccess($request, $account);

        // Attach total revenue
        $totalRevenue = RevenueDistribution::where('affiliate_account_id', $id)
            ->selectRaw('SUM(share_amount_eur) as total')
            ->whereIn('payee_role', ['affiliate', 'referrer', 'manager']) // gross minus admin
            ->value('total') ?? '0.0000';

        $data = $account->toArray();
        $data['total_revenue_eur'] = number_format((float) $totalRevenue, 2, '.', '');

        // Shape members list as per API contract
        $data['members'] = $account->accountUserRoles->map(fn($r) => [
            'user_id' => $r->user_id,
            'name'    => $r->user?->name ?? 'N/A',
            'role'    => $r->role,
        ])->values()->toArray();

        return response()->json(['success' => true, 'data' => $data]);
    }

    /** POST /api/v1/affiliate-accounts */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'account_name' => 'required|string|max:100',
            'notes'        => 'nullable|string',
        ]);

        $account = AffiliateAccount::create($validated);

        return response()->json(['success' => true, 'data' => $account], 201);
    }

    /** PUT /api/v1/affiliate-accounts/{id} */
    public function update(Request $request, int $id): JsonResponse
    {
        $account = AffiliateAccount::findOrFail($id);

        $validated = $request->validate([
            'account_name' => 'sometimes|string|max:100',
            'notes'        => 'nullable|string',
        ]);

        $account->update($validated);

        return response()->json(['success' => true, 'data' => $account]);
    }

    /** DELETE /api/v1/affiliate-accounts/{id} */
    public function destroy(int $id): JsonResponse
    {
        $account = AffiliateAccount::findOrFail($id);
        $account->delete();

        return response()->json(['success' => true, 'message' => 'Affiliate account deleted.']);
    }

    /** POST /api/v1/affiliate-accounts/{id}/members */
    public function addMember(Request $request, int $id): JsonResponse
    {
        $account = AffiliateAccount::findOrFail($id);

        $validated = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'role'    => ['required', \Illuminate\Validation\Rule::in(['affiliate', 'manager', 'referrer'])],
        ]);

        // Check if already a member
        $existing = AccountUserRole::where('affiliate_account_id', $account->id)
            ->where('user_id', $validated['user_id'])
            ->first();

        if ($existing) {
            // Update role if already a member
            $existing->update(['role' => $validated['role']]);
            $member = $existing->load('user:id,name,role');
        } else {
            $member = AccountUserRole::create([
                'affiliate_account_id' => $account->id,
                'user_id'              => $validated['user_id'],
                'role'                 => $validated['role'],
            ])->load('user:id,name,role');
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'user_id' => $member->user_id,
                'name'    => $member->user?->name ?? 'N/A',
                'role'    => $member->role,
            ],
        ], 201);
    }

    /** DELETE /api/v1/affiliate-accounts/{id}/members/{userId} */
    public function removeMember(int $id, int $userId): JsonResponse
    {
        $deleted = AccountUserRole::where('affiliate_account_id', $id)
            ->where('user_id', $userId)
            ->delete();

        if (!$deleted) {
            return response()->json(['success' => false, 'message' => 'Member not found.'], 404);
        }

        return response()->json(['success' => true, 'message' => 'Member removed from account.']);
    }

    private function authorizeMangerAccess(Request $request, AffiliateAccount $account): void
    {
        $user = $request->user();
        if ($user->role === 'manager') {
            $hasAccess = $user->accountUserRoles()
                ->where('affiliate_account_id', $account->id)
                ->exists();
            if (!$hasAccess) {
                abort(403, 'Access denied.');
            }
        }
    }
}
