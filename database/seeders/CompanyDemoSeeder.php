<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\CompanyCategory;
use App\Models\CompanyProduct;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CompanyDemoSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        $dataset = [
            ['company' => 'Farmacia Central Plus', 'category' => 'Farmacia', 'email' => 'farmacia.central@example.com'],
            ['company' => 'Mercado Bom Preco', 'category' => 'Supermercado', 'email' => 'mercado.bompreco@example.com'],
            ['company' => 'Clinica Vida Segura', 'category' => 'Clinica', 'email' => 'clinica.vida@example.com'],
            ['company' => 'Restaurante Sabor da Casa', 'category' => 'Restaurante', 'email' => 'restaurante.sabor@example.com'],
            ['company' => 'Oficina Rapida Motors', 'category' => 'Oficina Mecanica', 'email' => 'oficina.rapida@example.com'],
            ['company' => 'Padaria Pao Quente', 'category' => 'Padaria', 'email' => 'padaria.paoquente@example.com'],
            ['company' => 'Tech Angola Store', 'category' => 'Loja de Eletronicos', 'email' => 'tech.angola@example.com'],
            ['company' => 'Academia Corpo Ativo', 'category' => 'Academia', 'email' => 'academia.corpoativo@example.com'],
            ['company' => 'Construtora Horizonte', 'category' => 'Construcao Civil', 'email' => 'construtora.horizonte@example.com'],
            ['company' => 'Imobiliaria Lar Certo', 'category' => 'Imobiliaria', 'email' => 'imobiliaria.larcerto@example.com'],
        ];

        foreach ($dataset as $index => $item) {
            $category = CompanyCategory::firstOrCreate(
                ['name' => $item['category']],
                ['type' => 'empresa']
            );

            $user = User::updateOrCreate(
                ['email' => $item['email']],
                [
                    'name' => $item['company'].' Admin',
                    'password' => Hash::make('12345678'),
                    'type' => 'company',
                    'company_name' => $item['company'],
                    'nif' => (string) (900000000 + $index),
                    'category' => $item['category'],
                    'email_verified_at' => now(),
                ]
            );

            $company = Company::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'company_name' => $item['company'],
                    'nif' => (string) (900000000 + $index),
                    'company_category_id' => $category->id,
                    'description' => 'Perfil demo de '.$item['company'].' no sistema Facilita.',
                    'business_phone' => '+244900000'.str_pad((string) $index, 2, '0', STR_PAD_LEFT),
                    'business_email' => $item['email'],
                    'address' => 'Rua Principal, '.($index + 1),
                    'province' => 'Luanda',
                    'municipality' => 'Talatona',
                    'status' => 'active',
                    'plan' => $index % 2 === 0 ? 'premium' : 'free',
                ]
            );

            $products = [
                [
                    'name' => $item['category'].' Produto 1',
                    'description' => 'Produto 1 da empresa '.$item['company'],
                    'price' => 1200 + ($index * 100),
                    'stock' => 20 + $index,
                ],
                [
                    'name' => $item['category'].' Produto 2',
                    'description' => 'Produto 2 da empresa '.$item['company'],
                    'price' => 1800 + ($index * 100),
                    'stock' => 15 + $index,
                ],
                [
                    'name' => $item['category'].' Produto 3',
                    'description' => 'Produto 3 da empresa '.$item['company'],
                    'price' => 2400 + ($index * 100),
                    'stock' => 10 + $index,
                ],
            ];

            foreach ($products as $productData) {
                CompanyProduct::updateOrCreate(
                    [
                        'company_id' => $company->id,
                        'name' => $productData['name'],
                    ],
                    [
                        'description' => $productData['description'],
                        'price' => $productData['price'],
                        'stock' => $productData['stock'],
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
