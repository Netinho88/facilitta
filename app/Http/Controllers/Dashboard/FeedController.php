<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\CompanyCategory;
use App\Models\CompanyProduct;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FeedController extends Controller
{
    public function home()
    {
        $companyProducts = $this->eligibleCompanyProducts()
            ->latest()
            ->take(8)
            ->pluck('id');

        $recentUsers = User::query()
            ->select(['id', 'name', 'type'])
            ->latest()
            ->take(6)
            ->get();

        $needyUsers = User::query()
            ->select(['id', 'name', 'description'])
            ->where('type', 'needy')
            ->latest()
            ->take(3)
            ->get();

        return view('dashboard.home', [
            'companyProducts' => $companyProducts,
            'recentUsers' => $recentUsers,
            'needyUsers' => $needyUsers,
        ]);
    }

    public function companies(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $category = trim((string) $request->query('category', ''));

        $query = $this->eligibleCompanyProducts()
            ->select([
                'company_products.id',
                'company_products.company_id',
                'company_products.name',
                'company_products.description',
                'company_products.price',
                'company_products.image',
            ])
            ->with([
                'company:id,company_name,logo,nif,status,company_category_id',
                'company.category:id,name',
            ]);

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%")
                    ->orWhereHas('company', function ($companyQuery) use ($q) {
                        $companyQuery->where('company_name', 'like', "%{$q}%");
                    });
            });
        }

        if ($category !== '') {
            $query->whereHas('company.category', function ($catQuery) use ($category) {
                $catQuery->where('name', $category);
            });
        }

        $companyProducts = $query->latest()->paginate(18)->withQueryString();

        $eligibleCategoryIds = DB::table('company_products')
            ->join('companies', 'companies.id', '=', 'company_products.company_id')
            ->where('company_products.is_active', true)
            ->whereNotNull('companies.company_category_id')
            ->where(function ($query) {
                $query->whereNotExists(function ($pharmacyQuery) {
                    $pharmacyQuery->selectRaw('1')
                        ->from('pharmacies')
                        ->whereColumn('pharmacies.company_id', 'companies.id');
                })->orWhereExists(function ($pharmacyQuery) {
                    $pharmacyQuery->selectRaw('1')
                        ->from('pharmacies')
                        ->whereColumn('pharmacies.company_id', 'companies.id')
                        ->where('pharmacies.status', 'approved');
                });
            })
            ->select('companies.company_category_id')
            ->distinct();

        $categories = CompanyCategory::query()
            ->whereIn('id', $eligibleCategoryIds)
            ->pluck('name')
            ->filter()
            ->unique()
            ->sort()
            ->values();

        return view('dashboard.companies', [
            'companyProducts' => $companyProducts,
            'categories' => $categories,
            'q' => $q,
            'selectedCategory' => $category,
        ]);
    }

    private function eligibleCompanyProducts()
    {
        return CompanyProduct::query()
            ->where('is_active', true)
            ->whereHas('company', function ($companyQuery) {
                $companyQuery->whereDoesntHave('pharmacy')
                    ->orWhereHas('pharmacy', fn ($pharmacyQuery) => $pharmacyQuery->where('status', 'approved'));
            });
    }
}
