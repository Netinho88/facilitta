<?php

namespace App\Http\Controllers;

use App\Models\CompanyReview;
use App\Models\CompanyProduct;
use App\Models\HelpRequest;
use App\Models\Order;
use App\Models\User;
use App\Services\PharmacyInventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class PublicProfileController extends Controller
{
    public function show(Request $request, User $user, PharmacyInventoryService $inventory)
    {
        $user->load(['company.category', 'company.subcategory', 'company.pharmacy', 'hospital', 'userLevel']);

        if ($user->company && $user->company->pharmacy) {
            $pharmacy = $user->company->pharmacy;
            if (!$pharmacy->isApproved()) {
                abort(404);
            }

            $search = trim((string) $request->query('q', ''));
            $offers = $inventory->sellableOffersQuery()
                ->where('pharmacy_id', $pharmacy->id)
                ->when($search !== '', function ($query) use ($search) {
                    $query->whereHas('medicine', function ($medicine) use ($search) {
                        $medicine->where('name', 'like', "%{$search}%")
                            ->orWhere('active_ingredient', 'like', "%{$search}%")
                            ->orWhere('strength', 'like', "%{$search}%")
                            ->orWhere('catalog_code', 'like', "%{$search}%");
                    });
                })
                ->with(['medicine', 'batches' => function ($batches) use ($inventory) {
                    $batches->whereIn('id', $inventory->sellableBatchesQuery()->select('id'))
                        ->orderBy('expires_on');
                }])
                ->orderBy('price')
                ->paginate(18)
                ->withQueryString();

            $companyProducts = CompanyProduct::query()
                ->with('company.pharmacy')
                ->where('company_id', $user->company->id)
                ->where('is_active', true)
                ->latest()
                ->get();

            return view('pharmacy.public-profile', [
                'user' => $user,
                'company' => $user->company,
                'pharmacy' => $pharmacy,
                'offers' => $offers,
                'companyProducts' => $companyProducts,
                'search' => $search,
            ]);
        }

        if ($user->isHospital() || $user->hospital) {
            abort_unless($user->hospital && $user->hospital->isApproved(), 404);

            return redirect()->route('hospital.public', $user->hospital->id);
        }

        $products = collect();
        $reviews = collect();
        $ratingAverage = 0;
        $ratingCount = 0;
        $salesCount = 0;
        if ($user->company) {
            $products = CompanyProduct::query()
                ->where('company_id', $user->company->id)
                ->where('is_active', true)
                ->latest()
                ->take(12)
                ->get();

            $reviewQuery = CompanyReview::query()
                ->with('user:id,name')
                ->where('company_id', $user->company->id)
                ->latest();

            $ratingCount = (clone $reviewQuery)->count();
            $ratingAverage = $ratingCount > 0
                ? round((float) (clone $reviewQuery)->avg('rating'), 1)
                : 0;

            $reviews = $reviewQuery->take(6)->get();

            $salesCount = Order::query()
                ->where('company_id', $user->company->id)
                ->count();
        }

        $followersCount = (int) $user->followers()->count();
        $activeHelpRequests = HelpRequest::query()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->latest()
            ->get(['id', 'user_id', 'category', 'title', 'urgency', 'provincia', 'municipio', 'created_at']);
        $isFollowing = false;
        if ($request->user()) {
            $isFollowing = $request->user()->isFollowingUser($user->id);
        }

        return view('public.profile', [
            'user' => $user,
            'products' => $products,
            'reviews' => $reviews,
            'ratingAverage' => $ratingAverage,
            'ratingCount' => $ratingCount,
            'salesCount' => $salesCount,
            'followersCount' => $followersCount,
            'activeHelpRequests' => $activeHelpRequests,
            'directDonationKey' => (string) Str::uuid(),
            'isFollowing' => $isFollowing,
            'canViewBloodType' => Gate::allows('view-user-blood', $user),
        ]);
    }

    public function toggleFollow(Request $request, User $user)
    {
        $actor = $request->user();

        if ($actor->id === $user->id) {
            return response()->json([
                'ok' => false,
                'message' => 'Nao e possivel seguir o proprio perfil.',
            ], 422);
        }

        $wasFollowing = $actor->isFollowingUser($user->id);

        if ($wasFollowing) {
            $actor->followingUsers()->detach($user->id);
        } else {
            $actor->followingUsers()->syncWithoutDetaching([$user->id]);
        }

        $followersCount = (int) $user->followers()->count();

        return response()->json([
            'ok' => true,
            'is_following' => !$wasFollowing,
            'followers_count' => $followersCount,
        ]);
    }
}
