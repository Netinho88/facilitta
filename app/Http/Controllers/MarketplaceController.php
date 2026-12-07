<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\CompanyProduct;
use App\Models\CompanyProductReaction;
use App\Models\CompanyProductReview;
use Illuminate\Http\Request;

class MarketplaceController extends Controller
{
    public function companyProfile(Request $request, Company $company)
    {
        $company->load('owner');

        if (!$company->owner) {
            abort(404, 'Perfil da empresa sem utilizador associado.');
        }

        return redirect()->route('profile.public', $company->owner);
    }

    public function reviewProduct(Request $request, CompanyProduct $product)
    {
        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1500'],
        ]);

        CompanyProductReview::updateOrCreate(
            [
                'user_id' => $request->user()->id,
                'company_product_id' => $product->id,
            ],
            [
                'rating' => $validated['rating'],
                'comment' => $validated['comment'] ?? null,
            ]
        );

        return back()->with('status', 'Avaliacao registrada com sucesso.');
    }

    public function reactProduct(Request $request, CompanyProduct $product)
    {
        $validated = $request->validate([
            'reaction' => ['required', 'in:like,love,wow'],
        ]);

        CompanyProductReaction::updateOrCreate(
            [
                'user_id' => $request->user()->id,
                'company_product_id' => $product->id,
            ],
            ['reaction' => $validated['reaction']]
        );

        return back()->with('status', 'Reacao registrada com sucesso.');
    }
}
