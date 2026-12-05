<?php

namespace Tests\Feature;

use App\Models\Boutique;
use App\Models\Commande;
use App\Models\DeliveryPackage;
use App\Models\DeliveryPackageLine;
use App\Models\LigneCommande;
use App\Models\Produit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MerchantOrderStatusTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
    }

    public function test_merchant_can_move_a_paid_order_through_preparation_and_shipping(): void
    {
        [$merchant, $commande, $package] = $this->merchantOrder();

        $this->actingAs($merchant)
            ->get(route('commercant.commandes.show', $commande))
            ->assertOk()
            ->assertSee('Commencer la préparation');

        $this->actingAs($merchant)
            ->patch(route('commercant.colis.updateStatut', $package), [
                'status' => 'preparing',
            ])
            ->assertRedirect(route('commercant.commandes.show', $commande));

        $this->assertSame('preparing', $package->fresh()->status);

        $this->actingAs($merchant)
            ->patch(route('commercant.colis.updateStatut', $package), [
                'status' => 'ready_for_pickup',
            ])
            ->assertRedirect(route('commercant.commandes.show', $commande));

        $this->assertSame('ready_for_pickup', $package->fresh()->status);
        $this->assertNotNull($package->fresh()->ready_at);
        $this->assertSame('confirmee', $commande->fresh()->statut);
        $this->assertNull($commande->fresh()->shipped_at);

        $this->actingAs(User::findOrFail($commande->user_id))
            ->get(route('commandes.show', $commande))
            ->assertOk()
            ->assertSee('Suivi de la commande')
            ->assertSee('Paiement confirmé');
    }

    public function test_merchant_dashboard_shows_store_sales_products_and_stock(): void
    {
        [$merchant] = $this->merchantOrder();

        $this->actingAs($merchant)
            ->get(route('commercant.dashboard'))
            ->assertOk()
            ->assertSee('Chiffre d’affaires')
            ->assertSee('1 commande payée')
            ->assertSee('Produit commande');
    }

    public function test_merchant_cannot_skip_preparation_or_update_another_shops_order(): void
    {
        [$merchant, $commande, $package] = $this->merchantOrder();

        $this->actingAs($merchant)
            ->from(route('commercant.commandes.show', $commande))
            ->patch(route('commercant.colis.updateStatut', $package), [
                'status' => 'ready_for_pickup',
            ])
            ->assertSessionHasErrors('status');

        $this->actingAs($merchant)
            ->patch(route('commercant.commandes.updateStatut', $commande), [
                'statut' => 'expediee',
            ])
            ->assertSessionHasErrors('statut');

        $otherMerchant = User::factory()->create(['role' => 'commercant']);
        $this->actingAs($otherMerchant)
            ->patch(route('commercant.colis.updateStatut', $package), [
                'status' => 'preparing',
            ])->assertForbidden();

        $this->assertSame('confirmee', $commande->fresh()->statut);
        $this->assertSame('waiting', $package->fresh()->status);
    }

    private function merchantOrder(): array
    {
        $merchant = User::factory()->create(['role' => 'commercant']);
        $client = User::factory()->create();
        $boutique = Boutique::create([
            'user_id' => $merchant->id,
            'nom' => 'Boutique commande',
            'slug' => 'boutique-'.Str::uuid(),
            'statut' => 'active',
        ]);
        $produit = $boutique->produits()->create([
            'nom' => 'Produit commande',
            'slug' => 'produit-'.Str::uuid(),
            'prix' => 24.00,
            'stock' => 5,
            'actif' => true,
            'weight_grams' => 1000,
        ]);
        $commande = Commande::create([
            'user_id' => $client->id,
            'numero' => 'CMD-'.Str::upper(Str::random(10)),
            'total' => 24.00,
            'statut' => 'confirmee',
            'statut_paiement' => 'paye',
        ]);
        LigneCommande::create([
            'commande_id' => $commande->id,
            'produit_id' => $produit->id,
            'boutique_id' => $boutique->id,
            'quantite' => 1,
            'prix_unitaire' => 24.00,
        ]);

        $line = $commande->lignes()->firstOrFail();
        $package = DeliveryPackage::create([
            'commande_id' => $commande->id,
            'boutique_id' => $boutique->id,
            'status' => 'waiting',
            'weight_grams' => 1000,
        ]);
        DeliveryPackageLine::create([
            'package_id' => $package->id,
            'ligne_commande_id' => $line->id,
            'quantity' => 1,
        ]);

        return [$merchant, $commande, $package];
    }
}
