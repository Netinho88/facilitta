<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\FacilitaVida\Hospital;
use App\Models\HelpRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTypeNavigationFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_and_generic_profile_link_resolve_an_approved_hospital_profile(): void
    {
        $viewer = User::factory()->create();
        $owner = User::factory()->create(['type' => 'hospital', 'account_type' => 'hospital']);
        $hospital = Hospital::create([
            'user_id' => $owner->id,
            'nome_oficial' => 'Hospital Público de Navegação',
            'tipo' => 'publico',
            'nif' => 'TEST-'.uniqid(),
            'licenca_path' => 'test/license.pdf',
            'email_institucional' => 'hospital@example.test',
            'telefone_institucional' => '+244900000000',
            'provincia' => 'Luanda',
            'municipio' => 'Viana',
            'endereco' => 'Endereço de teste',
            'latitude' => -8.9,
            'longitude' => 13.2,
            'status' => 'aprovado',
        ]);

        $this->actingAs($viewer)
            ->getJson(route('search.global', ['q' => 'Hospital Público de Navegação']))
            ->assertOk()
            ->assertJsonPath('hospitals.0.url', route('hospital.public', $hospital->id));

        $this->get(route('profile.public', $owner))
            ->assertRedirect(route('hospital.public', $hospital->id));
    }

    public function test_company_entry_uses_the_existing_company_data_in_the_public_profile(): void
    {
        $owner = User::factory()->create(['type' => 'user', 'account_type' => 'company']);
        $company = Company::create([
            'user_id' => $owner->id,
            'company_name' => 'Empresa de Navegação',
            'description' => 'Perfil público da empresa.',
            'status' => 'active',
            'plan' => 'free',
        ]);

        $this->get(route('market.company.profile', $company))
            ->assertRedirect(route('profile.public', $owner));

        $this->followingRedirects()
            ->get(route('market.company.profile', $company))
            ->assertOk()
            ->assertSee('Empresa de Navegação')
            ->assertSee('Empresa');
    }

    public function test_public_user_profile_links_each_active_help_request_to_its_existing_detail(): void
    {
        $owner = User::factory()->create(['type' => 'user', 'needs_mode_enabled' => true]);
        $helpRequest = HelpRequest::create([
            'user_id' => $owner->id,
            'category' => 'Alimentacao',
            'title' => 'Apoio alimentar para a família',
            'description' => 'Descrição privada que não deve aparecer no cartão do perfil.',
            'urgency' => 'alta',
            'provincia' => 'Luanda',
            'municipio' => 'Viana',
            'status' => 'active',
        ]);

        $this->get(route('profile.public', $owner))
            ->assertOk()
            ->assertSee('Pedidos de ajuda ativos')
            ->assertSee('Ajudar')
            ->assertSee(route('needy.requests.show', $helpRequest))
            ->assertDontSee('Descrição privada que não deve aparecer no cartão do perfil.');
    }
}
