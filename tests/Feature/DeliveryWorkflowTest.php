<?php

namespace Tests\Feature;

use App\Models\Boutique;
use App\Models\Commande;
use App\Models\DeliveryDestination;
use App\Models\DeliveryPackage;
use App\Models\DeliveryPackageLine;
use App\Models\DeliveryRate;
use App\Models\LigneCommande;
use App\Models\PaiementBoutique;
use App\Models\Produit;
use App\Models\User;
use App\Services\DeliveryQuoteService;
use App\Services\TransfertStripeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DeliveryWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
    }

    public function test_free_delivery_threshold_uses_only_product_subtotal_for_modes_and_destinations(): void
    {
        $product = $this->product();
        $service = app(DeliveryQuoteService::class);
        $destinations = DeliveryDestination::whereIn('code', ['MQ', 'FR', 'DM'])->get()->keyBy('code');

        foreach (['MQ', 'FR', 'DM'] as $code) {
            $destination = $destinations->get($code);
            $destination->update(['active' => true]);
            foreach (['normal', 'express'] as $mode) {
                $this->rate($destination, $mode);
            }
        }

        foreach ([100.00, 149.99, 150.00, 200.00] as $subtotal) {
            $product->update(['prix' => $subtotal]);

            foreach (['MQ', 'FR', 'DM'] as $code) {
                foreach (['normal', 'express'] as $mode) {
                    $quote = $service->quote(
                        $code,
                        'Fort-de-France',
                        $mode,
                        [['produit' => $product->fresh(), 'quantite' => 1]]
                    );

                    $this->assertSame(
                        $subtotal >= 150 ? 0.0 : 3.0,
                        $quote['fee'],
                        "{$code} {$mode} at product subtotal {$subtotal}"
                    );
                }
            }
        }
    }

    public function test_destinations_are_seeded_but_not_deliverable_until_configured(): void
    {
        foreach (['MQ', 'GP', 'SX', 'BL', 'DM', 'LC', 'BB', 'AG', 'KN', 'VC', 'GD', 'TT', 'JM', 'DO', 'HT', 'CU', 'PR', 'BS', 'FR', 'DE', 'GB'] as $code) {
            $this->assertDatabaseHas('delivery_destinations', [
                'code' => $code,
                'active' => false,
            ]);
        }

        $this->assertDatabaseHas('delivery_destinations', [
            'code' => 'MQ',
            'region' => 'Caraïbes',
            'classification' => 'Territoire français',
        ]);
    }

    public function test_normal_remains_available_when_express_is_incompatible_and_preparation_is_checked(): void
    {
        $product = $this->product(['express_enabled' => false]);
        $destination = DeliveryDestination::where('code', 'MQ')->firstOrFail();
        $destination->update(['active' => true]);
        $this->rate($destination, 'normal');
        $this->rate($destination, 'express');
        $service = app(DeliveryQuoteService::class);
        $items = [['produit' => $product, 'quantite' => 1]];

        $this->assertSame(3.0, $service->quote('MQ', 'Fort-de-France', 'normal', $items)['fee']);
        try {
            $service->quote('MQ', 'Fort-de-France', 'express', $items);
            $this->fail('An incompatible item must not receive an express quote.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('delivery_mode', $exception->errors());
        }

        $product->update([
            'express_enabled' => true,
            'preparation_delay' => 'custom',
            'preparation_hours' => 50,
        ]);
        try {
            $service->quote('MQ', 'Fort-de-France', 'express', [
                ['produit' => $product->fresh(), 'quantite' => 1],
            ]);
            $this->fail('Preparation taking longer than the configured express ETA must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('livraison', $exception->errors());
        }
    }

    public function test_checkout_quote_is_revalidated_and_shipping_is_separate_from_shop_commission(): void
    {
        $client = User::factory()->create();
        $product = $this->product(['prix' => 24.00]);
        $destination = DeliveryDestination::where('code', 'MQ')->firstOrFail();
        $destination->update(['active' => true]);
        $this->rate($destination, 'normal');
        $cart = [$product->id => ['quantite' => 1]];

        $this->actingAs($client)
            ->withSession(['panier' => $cart])
            ->postJson(route('commandes.quote'), [
                'destination_code' => 'MQ',
                'delivery_mode' => 'normal',
                'ville' => 'Fort-de-France',
            ])
            ->assertOk()
            ->assertJsonPath('delivery_fee', 3)
            ->assertJsonPath('total', 27);

        $this->actingAs($client)
            ->post(route('commandes.store'), [
                'nom_complet' => 'Client Test',
                'telephone' => '0696000000',
                'adresse' => '1 rue du Centre',
                'code_postal' => '97200',
                'ville' => 'Fort-de-France',
                'destination_code' => 'MQ',
                'delivery_mode' => 'normal',
            ])
            ->assertRedirect();

        $commande = Commande::latest('id')->firstOrFail();
        $commande->load('paiementsBoutiques');
        $this->assertSame('27.00', $commande->total);
        $this->assertSame('3.00', $commande->delivery_fee);
        $this->assertSame('24.00', $commande->items_subtotal);
        $this->assertSame('2.40', $commande->commission_plateforme);
        $this->assertSame('21.60', $commande->montant_commercants);
        $this->assertDatabaseHas('delivery_packages', [
            'commande_id' => $commande->id,
            'boutique_id' => $product->boutique_id,
            'weight_grams' => 1000,
        ]);

        $product->update(['prix' => 200]);
        $this->actingAs($client)
            ->withSession(['panier' => $cart])
            ->postJson(route('commandes.quote'), [
                'destination_code' => 'MQ',
                'delivery_mode' => 'normal',
                'ville' => 'Fort-de-France',
            ])
            ->assertOk();
        $product->update(['prix' => 201]);
        $this->actingAs($client)
            ->post(route('commandes.store'), [
                'nom_complet' => 'Client Test',
                'telephone' => '0696000000',
                'adresse' => '1 rue du Centre',
                'code_postal' => '97200',
                'ville' => 'Fort-de-France',
                'destination_code' => 'MQ',
                'delivery_mode' => 'normal',
            ])
            ->assertSessionHasErrors('livraison');

        $this->assertSame(1, Commande::count());
    }

    public function test_only_admin_can_confirm_pickup_and_admin_can_split_real_package_quantities(): void
    {
        [$merchant, $client, $boutique, $product, $commande, $line] = $this->orderWithLine(quantity: 3);
        $package = DeliveryPackage::create([
            'commande_id' => $commande->id,
            'boutique_id' => $boutique->id,
            'status' => 'ready_for_pickup',
            'weight_grams' => 3000,
        ]);
        DeliveryPackageLine::create([
            'package_id' => $package->id,
            'ligne_commande_id' => $line->id,
            'quantity' => 3,
        ]);

        $this->actingAs($merchant)
            ->post(route('admin.livraisons.colis.recuperer', $package))
            ->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->post(route('admin.livraisons.colis.recuperer', $package))
            ->assertSessionHasNoErrors();

        $this->assertSame('picked_up', $package->fresh()->status);
        $this->assertSame($admin->id, $package->fresh()->picked_up_by);

        [, , $splitBoutique, , $splitOrder, $splitLine] = $this->orderWithLine(quantity: 3);
        $waitingPackage = DeliveryPackage::create([
            'commande_id' => $splitOrder->id,
            'boutique_id' => $splitBoutique->id,
            'status' => 'waiting',
            'weight_grams' => 3000,
        ]);
        DeliveryPackageLine::create([
            'package_id' => $waitingPackage->id,
            'ligne_commande_id' => $splitLine->id,
            'quantity' => 3,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.livraisons.colis.diviser', $waitingPackage), [
                'ligne_commande_id' => $splitLine->id,
                'quantity' => 1,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, DeliveryPackageLine::where('package_id', $waitingPackage->id)->value('quantity'));
        $this->assertSame(3, DeliveryPackageLine::where('ligne_commande_id', $splitLine->id)->sum('quantity'));
        $this->assertSame(2, DeliveryPackageLine::where('ligne_commande_id', $splitLine->id)->count());
    }

    public function test_no_order_can_be_created_when_destination_or_rate_has_no_valid_manual_quote(): void
    {
        $client = User::factory()->create();
        $product = $this->product();

        $this->actingAs($client)
            ->withSession(['panier' => [$product->id => ['quantite' => 1]]])
            ->post(route('commandes.store'), [
                'nom_complet' => 'Client Test',
                'telephone' => '0696000000',
                'adresse' => '1 rue du Centre',
                'code_postal' => '97200',
                'ville' => 'Fort-de-France',
                'destination_code' => 'MQ',
                'delivery_mode' => 'normal',
            ])
            ->assertSessionHasErrors('livraison');

        $this->assertSame(0, Commande::count());
        $this->assertSame(5, $product->fresh()->stock);
    }

    public function test_multi_shop_order_creates_a_separate_package_per_shop_and_shipping_is_not_commissionable(): void
    {
        $client = User::factory()->create();
        $firstProduct = $this->product(['prix' => 24.00]);
        $secondProduct = $this->product(['prix' => 24.00]);
        $destination = DeliveryDestination::where('code', 'MQ')->firstOrFail();
        $destination->update(['active' => true]);
        $this->rate($destination, 'normal');
        $cart = [
            $firstProduct->id => ['quantite' => 1],
            $secondProduct->id => ['quantite' => 1],
        ];

        $this->actingAs($client)
            ->withSession(['panier' => $cart])
            ->postJson(route('commandes.quote'), [
                'destination_code' => 'MQ',
                'delivery_mode' => 'normal',
                'ville' => 'Fort-de-France',
            ])
            ->assertOk()
            ->assertJsonPath('delivery_fee', 5)
            ->assertJsonPath('total', 53);

        $this->actingAs($client)
            ->post(route('commandes.store'), [
                'nom_complet' => 'Client Test',
                'telephone' => '0696000000',
                'adresse' => '1 rue du Centre',
                'code_postal' => '97200',
                'ville' => 'Fort-de-France',
                'destination_code' => 'MQ',
                'delivery_mode' => 'normal',
            ])
            ->assertRedirect();

        $commande = Commande::latest('id')->firstOrFail();
        $this->assertSame(2, $commande->deliveryPackages()->count());
        $this->assertEqualsCanonicalizing(
            [$firstProduct->boutique_id, $secondProduct->boutique_id],
            $commande->deliveryPackages()->pluck('boutique_id')->all()
        );
        $this->assertSame('5.00', $commande->delivery_fee);
        $this->assertSame('4.80', $commande->commission_plateforme);
        $this->assertSame('43.20', $commande->montant_commercants);
    }

    public function test_existing_stripe_transfer_id_is_idempotent_after_delivery_confirmation(): void
    {
        [, , $boutique, , $commande] = $this->orderWithLine();
        $commande->update([
            'livraison_confirmee' => true,
            'livraison_confirmee_par' => 'client',
            'stripe_payment_intent_id' => 'pi_already_paid',
        ]);
        $payment = PaiementBoutique::create([
            'commande_id' => $commande->id,
            'boutique_id' => $boutique->id,
            'montant_brut' => 10,
            'commission_plateforme' => 1,
            'montant_net' => 9,
            'statut_paiement' => 'transfere',
            'stripe_transfer_id' => 'tr_already_transferred',
            'stripe_transfer_status' => 'transfere',
        ]);

        $result = app(TransfertStripeService::class)->transferer(
            $payment,
            'pi_already_paid'
        );

        $this->assertSame('tr_already_transferred', $result);
        $this->assertSame('tr_already_transferred', $payment->fresh()->stripe_transfer_id);
    }

    private function rate(DeliveryDestination $destination, string $mode, array $overrides = []): DeliveryRate
    {
        return DeliveryRate::create(array_merge([
            'destination_id' => $destination->id,
            'origin_code' => 'MQ',
            'mode' => $mode,
            'label' => 'Grille manuelle de test',
            'commune' => null,
            'min_weight_grams' => 0,
            'max_weight_grams' => 30000,
            'base_fee' => 1,
            'fee_per_kg' => 2,
            'margin_percent' => 0,
            'minimum_days' => 1,
            'maximum_days' => 3,
            'cutoff_time' => '23:59:00',
            'service_days' => [1, 2, 3, 4, 5, 6, 7],
            'daily_capacity' => 50,
            'active' => true,
        ], $overrides));
    }

    private function product(array $attributes = []): Produit
    {
        $merchant = User::factory()->create(['role' => 'commercant']);
        $boutique = Boutique::create([
            'user_id' => $merchant->id,
            'nom' => 'Boutique livraison',
            'slug' => 'boutique-'.Str::uuid(),
            'statut' => 'active',
        ]);

        return $boutique->produits()->create(array_merge([
            'nom' => 'Produit test',
            'slug' => 'produit-'.Str::uuid(),
            'prix' => 24.00,
            'stock' => 5,
            'actif' => true,
            'express_enabled' => true,
            'preparation_delay' => 'immediate',
            'weight_grams' => 1000,
            'length_cm' => 10,
            'width_cm' => 10,
            'height_cm' => 10,
        ], $attributes));
    }

    private function orderWithLine(int $quantity = 1): array
    {
        $merchant = User::factory()->create(['role' => 'commercant']);
        $client = User::factory()->create();
        $boutique = Boutique::create([
            'user_id' => $merchant->id,
            'nom' => 'Boutique colis',
            'slug' => 'boutique-'.Str::uuid(),
            'statut' => 'active',
        ]);
        $product = $boutique->produits()->create([
            'nom' => 'Produit colis',
            'slug' => 'produit-'.Str::uuid(),
            'prix' => 10.00,
            'stock' => 5,
            'actif' => true,
            'weight_grams' => 1000,
        ]);
        $commande = Commande::create([
            'user_id' => $client->id,
            'numero' => 'CMD-'.Str::upper(Str::random(10)),
            'total' => 10 * $quantity,
            'statut' => 'confirmee',
            'statut_paiement' => 'paye',
        ]);
        $line = LigneCommande::create([
            'commande_id' => $commande->id,
            'produit_id' => $product->id,
            'boutique_id' => $boutique->id,
            'quantite' => $quantity,
            'prix_unitaire' => 10,
        ]);

        return [$merchant, $client, $boutique, $product, $commande, $line];
    }
}
