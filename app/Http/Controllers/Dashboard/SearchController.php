<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyCategory;
use App\Models\CompanyProduct;
use App\Models\FacilitaVida\Hospital;
use App\Models\HelpRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SearchController extends Controller
{
    public function global(Request $request)
    {
        $authUser = $request->user();
        $q = trim((string) $request->query('q', ''));

        if ($q === '') {
            return response()->json([
                'products' => [],
                'hospitals' => [],
                'companies' => [],
                'users' => [],
                'needy' => [],
                'blood' => [],
                'categories' => [],
                'entertainment' => [],
            ]);
        }

        $products = CompanyProduct::with('company')
            ->where('is_active', true)
            ->whereHas('company', function ($companyQuery) {
                $companyQuery->whereDoesntHave('pharmacy')
                    ->orWhereHas('pharmacy', fn ($pharmacyQuery) => $pharmacyQuery->where('status', 'approved'));
            })
            ->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%")
                    ->orWhereHas('company', function ($companyQuery) use ($q) {
                        $companyQuery->where('company_name', 'like', "%{$q}%");
                    });
            })
            ->latest()
            ->take(6)
            ->get()
            ->map(function (CompanyProduct $product) {
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'company' => $product->company?->company_name,
                    'price' => $product->price,
                    'url' => $product->company
                        ? route('market.company.profile', $product->company).'?produto='.$product->id
                        : null,
                ];
            })
            ->values();

        $companies = Company::with('category')
            ->where(function ($query) {
                $query->whereDoesntHave('pharmacy')
                    ->orWhereHas('pharmacy', fn ($pharmacyQuery) => $pharmacyQuery->where('status', 'approved'));
            })
            ->where(function ($query) use ($q) {
                $query->where('company_name', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%");
            })
            ->latest()
            ->take(6)
            ->get()
            ->map(function (Company $company) {
                return [
                    'id' => $company->id,
                    'name' => $company->company_name,
                    'category' => $company->category?->name,
                    'url' => route('market.company.profile', $company),
                ];
            })
            ->values();

        $hospitals = Hospital::query()
            ->where('status', 'aprovado')
            ->where(function ($query) use ($q) {
                $query->where('nome_oficial', 'like', "%{$q}%")
                    ->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%{$q}%"));
            })
            ->orderBy('nome_oficial')
            ->take(6)
            ->get()
            ->map(fn (Hospital $hospital) => [
                'id' => $hospital->id,
                'name' => $hospital->nome_oficial,
                'location' => trim($hospital->municipio.', '.$hospital->provincia, ', '),
                'url' => route('hospital.public', $hospital->id),
            ])
            ->values();

        $users = User::query()
            ->where(function ($adminQuery) {
                $adminQuery->whereNull('is_admin')
                    ->orWhere('is_admin', false);
            })
            ->where(function ($query) use ($q) {
                $query->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%");
            })
            ->where(function ($query) {
                $query->where(function ($types) {
                    $types->whereNull('type')->orWhereNotIn('type', ['hospital', 'company', 'needy']);
                })->where(function ($types) {
                    $types->whereNull('account_type')->orWhereNotIn('account_type', ['hospital', 'company']);
                })->whereDoesntHave('hospital')->whereDoesntHave('company');
            })
            ->latest()
            ->take(6)
            ->get()
            ->map(function (User $user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'url' => route('profile.public', $user),
                ];
            })
            ->values();

        $needy = User::query()
            ->where('type', 'needy')
            ->where(function ($adminQuery) {
                $adminQuery->whereNull('is_admin')
                    ->orWhere('is_admin', false);
            })
            ->where(function ($query) use ($q) {
                $query->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%");
            })
            ->latest()
            ->take(6)
            ->get()
            ->map(function (User $user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'url' => route('profile.public', $user),
                ];
            })
            ->values();

        $helpRequests = HelpRequest::query()
            ->where('status', 'active')
            ->where(function ($query) use ($q) {
                $query->where('title', 'like', "%{$q}%")
                    ->orWhere('category', 'like', "%{$q}%")
                    ->orWhere('municipio', 'like', "%{$q}%")
                    ->orWhere('provincia', 'like', "%{$q}%");
            })
            ->latest()
            ->take(6)
            ->get(['id', 'title', 'category', 'urgency', 'municipio', 'provincia'])
            ->map(fn (HelpRequest $helpRequest) => [
                'id' => $helpRequest->id,
                'name' => $helpRequest->title,
                'category' => $helpRequest->category,
                'location' => trim($helpRequest->municipio.', '.$helpRequest->provincia, ', '),
                'url' => route('needy.requests.show', $helpRequest->id),
            ])
            ->values();

        $blood = collect();
        if ($authUser) {
            $bloodQuery = User::query()
                ->where('is_donor', true)
                ->where(function ($bloodTypeQuery) {
                    $bloodTypeQuery->where(function ($officialType) {
                        $officialType->whereNotNull('blood_type')->where('blood_type', '!=', '');
                    })->orWhere(function ($legacyType) {
                        $legacyType->where(function ($emptyOfficialType) {
                            $emptyOfficialType->whereNull('blood_type')->orWhere('blood_type', '');
                        })->whereNotNull('blood_group')->where('blood_group', '!=', '');
                    });
                });

            if (!$authUser->isHospitalApproved()) {
                $bloodQuery->where('blood_visibility', true);
            }

            $blood = $bloodQuery
                ->where(function ($adminQuery) {
                    $adminQuery->whereNull('is_admin')
                        ->orWhere('is_admin', false);
                })
                ->where(function ($query) use ($q) {
                    $query->where('name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhereRaw("COALESCE(NULLIF(blood_type, ''), blood_group) like ?", ["%{$q}%"]);
                })
                ->latest()
                ->take(6)
                ->get()
                ->filter(fn (User $user) => Gate::forUser($authUser)->allows('view-user-blood', $user))
                ->map(function (User $user) {
                    return [
                        'id' => $user->id,
                        'blood_group' => $user->blood_type ?: $user->blood_group,
                        'region' => $user->provincia ?: null,
                        'availability' => $user->disponivel_emergencia ? 'Disponivel' : 'Indisponivel',
                        'url' => route('profile.public', $user),
                    ];
                })
                ->values();
        }

        $categories = CompanyCategory::query()
            ->where('name', 'like', "%{$q}%")
            ->orderBy('name')
            ->take(6)
            ->get()
            ->map(function (CompanyCategory $category) {
                return [
                    'id' => $category->id,
                    'name' => $category->name,
                    'type' => $category->type,
                    'url' => route('companies.index').'?categoria='.urlencode($category->name),
                ];
            })
            ->values();

        $entertainment = [];
        $qLower = mb_strtolower($q);
        if (str_contains($qLower, 'entretenimento') || str_contains($qLower, 'entertain')) {
            $entertainment[] = [
                'id' => 1,
                'name' => 'Entretenimento',
                'category' => 'Conteudos',
                'url' => route('entertainment.index'),
            ];
        }

        return response()->json([
            'products' => $products,
            'hospitals' => $hospitals,
            'companies' => $companies,
            'users' => $users,
            'needy' => $needy,
            'help_requests' => $helpRequests,
            'blood' => $blood,
            'categories' => $categories,
            'entertainment' => $entertainment,
        ]);
    }
}
