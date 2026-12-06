<?php

namespace Tests\Feature;

use App\Mail\GuestOrderConfirmation;
use App\Models\Boutique;
use App\Models\Commande;
use App\Models\DeliveryDestination;
use App\Models\DeliveryPackage;
use App\Models\DeliveryPackageLine;
use App\Models\DeliveryRate;
use App\Models\DeliverySetting;
use App\Models\LigneCommande;
use App\Models\PaiementBoutique;
use App\Models\Produit;
use App\Models\User;
use App\Services\DeliveryQuoteService;
use App\Services\ExchangeRateService;
use App\Services\TransfertStripeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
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

    public function test_guest_can_buy_directly_without_changing_cart_and_webhook_confirms_payment(): void
    {
        Mail::fake();
        config([
            'services.stripe.currency' => 'eur',
            'services.stripe.secret' => 'sk_test_checkout',
            'services.stripe.webhook_secret' => 'whsec_guest_test',
        ]);
        $product = $this->product(['prix' => 24.00]);
        $cartProduct = $this->product(['prix' => 12.00]);
        $destination = DeliveryDestination::where('code', 'MQ')->firstOrFail();
        $destination->update(['active' => true]);
        $this->rate($destination, 'normal');
        DeliverySetting::updateOrCreate(['key' => 'fedex_enabled'], ['value' => '1']);
        Http::fake();
        $cart = [$cartProduct->id => [
            'id' => $cartProduct->id,
            'nom' => $cartProduct->nom,
            'prix' => (float) $cartProduct->prix,
            'quantite' => 1,
            'stock' => $cartProduct->stock,
        ]];

        $this->withSession(['panier' => $cart])
            ->get(route('produits.show', $product))
            ->assertOk()
            ->assertSee('Payer maintenant')
            ->assertSee('name="quantite"', false);

        $this->withSession(['panier' => $cart])
            ->from(route('produits.show', $product))
            ->post(route('panier.acheter-direct', $product), [
                'quantite' => 2,
                'prix' => 0.01,
            ])
            ->assertRedirect(route('commandes.create', ['source' => 'direct']))
            ->assertSessionHas('panier', $cart);

        $this->get(route('commandes.create', ['source' => 'direct']))
            ->assertOk()
            ->assertSee('Frais de livraison')
            ->assertDontSee('Calculer un devis')
            ->assertDontSee('Demander un devis');

        $this->postJson(route('commandes.delivery-rates'), [
            'destination_code' => 'MQ',
            'delivery_mode' => 'normal',
            'ville' => 'Fort-de-France',
            'code_postal' => '97200',
            'prix' => 0.01,
        ])
            ->assertOk()
            ->assertJsonPath('items_subtotal', 48)
            ->assertJsonPath('total', 53);

        $this->post(route('commandes.store'), [
            'first_name' => 'Sam',
            'last_name' => 'Client',
            'email' => 'sam@example.test',
            'telephone' => '0696000000',
            'adresse' => '1 rue du Centre',
            'complement_adresse' => 'Bâtiment A',
            'code_postal' => '97200',
            'ville' => 'Fort-de-France',
            'destination_code' => 'MQ',
            'delivery_mode' => 'normal',
            'prix' => 0.01,
        ])->assertRedirect();

        $commande = Commande::latest('id')->firstOrFail();
        $this->assertNull($commande->user_id);
        $this->assertSame('sam@example.test', $commande->customer_email);
        $this->assertDatabaseMissing('users', ['email' => 'sam@example.test']);
        $this->assertSame('53.00', $commande->total);
        $this->assertSame('4.80', $commande->commission_plateforme);
        $this->assertSame('43.20', $commande->montant_commercants);
        $this->assertSame('en_attente', $commande->statut_paiement);
        $this->assertSame(3, $product->fresh()->stock);
        $this->assertDatabaseHas('adresse_livraisons', [
            'commande_id' => $commande->id,
            'complement_adresse' => 'Bâtiment A',
        ]);
        $this->assertEquals($cart, session('panier'));

        $token = $commande->tracking_token;
        $this->get(route('commandes.tracking', $token))
            ->assertOk()
            ->assertSee('sam@example.test')
            ->assertSee('En attente');
        $this->get(route('commandes.tracking', str_repeat('a', 64)))
            ->assertNotFound();
        $this->get(route('paiements.create', $commande))
            ->assertOk()
            ->assertSee('1 rue du Centre')
            ->assertSee('sam@example.test');
        $this->post(route('panier.ajouter', $product), ['quantite' => 2])
            ->assertSessionHas('success', 'Produit ajouté au panier !');
        $this->assertSame(2, session('panier')[$product->id]['quantite']);
        $this->get(route('panier.index'))->assertOk();

        $commande->update(['stripe_checkout_session_id' => 'cs_guest_checkout']);
        $unpaidPayload = $this->stripeWebhookPayload([
            'id' => 'cs_guest_checkout',
            'payment_status' => 'unpaid',
            'payment_intent' => 'pi_guest_checkout',
            'metadata' => ['commande_id' => (string) $commande->id],
            'client_reference_id' => (string) $commande->id,
            'amount_total' => 5300,
            'currency' => 'eur',
        ], 'evt_guest_unpaid');
        $this->call('POST', route('stripe.webhook'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => $unpaidPayload['signature'],
        ], $unpaidPayload['body'])->assertOk();
        $this->assertSame('en_attente', $commande->fresh()->statut_paiement);

        $paidPayload = $this->stripeWebhookPayload([
            'id' => 'cs_guest_checkout',
            'payment_status' => 'paid',
            'payment_intent' => 'pi_guest_checkout',
            'metadata' => ['commande_id' => (string) $commande->id],
            'client_reference_id' => (string) $commande->id,
            'amount_total' => 5300,
            'currency' => 'eur',
        ], 'evt_guest_paid');
        $this->call('POST', route('stripe.webhook'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => $paidPayload['signature'],
        ], $paidPayload['body'])->assertOk();

        $this->assertSame('paye', $commande->fresh()->statut_paiement);
        $this->assertFalse($commande->fresh()->livraison_confirmee);
        Mail::assertSent(GuestOrderConfirmation::class);
        $this->assertSame('paye', $commande->paiementsBoutiques()->value('statut_paiement'));
        $this->assertNull($commande->paiementsBoutiques()->value('stripe_transfer_id'));
        Http::assertNothingSent();
    }

    public function test_checkout_displays_only_delivery_modes_with_a_valid_configured_rate(): void
    {
        $product = $this->product(['express_enabled' => false]);
        $destination = DeliveryDestination::where('code', 'MQ')->firstOrFail();
        $destination->update(['active' => true]);
        $this->rate($destination, 'normal');
        $this->rate($destination, 'express');

        $this->withSession([
            'panier' => [$product->id => ['quantite' => 1]],
        ])->postJson(route('commandes.delivery-rates'), [
            'destination_code' => 'MQ',
            'ville' => 'Fort-de-France',
            'code_postal' => '97200',
        ])
            ->assertOk()
            ->assertJsonPath('mode', 'normal')
            ->assertJsonCount(1, 'available_modes')
            ->assertJsonPath('available_modes.0.mode', 'normal');
    }

    public function test_checkout_detects_the_only_destination_configured_for_the_commune(): void
    {
        $product = $this->product(['express_enabled' => false]);
        $destination = DeliveryDestination::where('code', 'MQ')->firstOrFail();
        $destination->update(['active' => true]);
        $this->rate($destination, 'normal', ['commune' => 'Fort-de-France']);

        $this->withSession([
            'panier' => [$product->id => ['quantite' => 1]],
        ])->postJson(route('commandes.delivery-rates'), [
            'ville' => 'Fort-de-France',
            'code_postal' => '97200',
        ])
            ->assertOk()
            ->assertJsonPath('destination_code', 'MQ')
            ->assertJsonPath('destination_detected', true)
            ->assertJsonPath('destination_name', $destination->name)
            ->assertJsonPath('mode', 'normal');
    }

    public function test_checkout_requires_destination_selection_when_commune_matches_multiple_destinations(): void
    {
        $product = $this->product(['express_enabled' => false]);
        $destinations = DeliveryDestination::whereIn('code', ['MQ', 'GP'])->get();

        foreach ($destinations as $destination) {
            $destination->update(['active' => true]);
            $this->rate($destination, 'normal', ['commune' => 'Fort-de-France']);
        }

        $this->withSession([
            'panier' => [$product->id => ['quantite' => 1]],
        ])->postJson(route('commandes.delivery-rates'), [
            'ville' => 'Fort-de-France',
            'code_postal' => '97200',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('destination_code')
            ->assertJsonFragment(['destination_code' => [
                'Plusieurs destinations correspondent à cette commune. Choisis ta destination.',
            ]]);
    }

    public function test_guest_cannot_directly_buy_an_unavailable_product(): void
    {
        $product = $this->product(['stock' => 0]);
        $cart = ['existing-item' => ['id' => 999, 'quantite' => 1]];

        $this->withSession(['panier' => $cart])
            ->from(route('produits.show', $product))
            ->post(route('panier.acheter-direct', $product), ['quantite' => 1])
            ->assertRedirect(route('produits.show', $product))
            ->assertSessionHas('erreur', 'Ce produit n’est pas disponible.');

        $this->assertSame($cart, session('panier'));
        $this->assertSame(0, Commande::count());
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
            ->postJson(route('commandes.delivery-rates'), [
                'destination_code' => 'MQ',
                'delivery_mode' => 'normal',
                'ville' => 'Fort-de-France',
                'code_postal' => '97200',
            ])
            ->assertOk()
            ->assertJsonPath('delivery_fee', 3)
            ->assertJsonPath('total', 27);

        $this->travel(2)->seconds();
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
            ->postJson(route('commandes.delivery-rates'), [
                'destination_code' => 'MQ',
                'delivery_mode' => 'normal',
                'ville' => 'Fort-de-France',
                'code_postal' => '97200',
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

    public function test_no_order_can_be_created_when_destination_or_rate_has_no_valid_tariff(): void
    {
        $client = User::factory()->create();
        $product = $this->product();
        $destination = DeliveryDestination::where('code', 'MQ')->firstOrFail();
        $destination->update(['active' => true]);
        $cart = [$product->id => ['quantite' => 1]];

        $this->actingAs($client)
            ->withSession(['panier' => $cart])
            ->postJson(route('commandes.delivery-rates'), [
                'destination_code' => 'MQ',
                'delivery_mode' => 'normal',
                'ville' => 'Fort-de-France',
                'code_postal' => '97200',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('livraison');

        $this->actingAs($client)
            ->withSession(['panier' => $cart])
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
            ->postJson(route('commandes.delivery-rates'), [
                'destination_code' => 'MQ',
                'delivery_mode' => 'normal',
                'ville' => 'Fort-de-France',
                'code_postal' => '97200',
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

    public function test_shop_transfer_is_blocked_until_delivery_is_confirmed(): void
    {
        [, , $boutique, , $commande] = $this->orderWithLine();
        $commande->update([
            'statut_paiement' => 'paye',
            'stripe_payment_intent_id' => 'pi_paid_order',
            'livraison_confirmee' => false,
        ]);
        $payment = PaiementBoutique::create([
            'commande_id' => $commande->id,
            'boutique_id' => $boutique->id,
            'montant_brut' => 10,
            'commission_plateforme' => 1,
            'montant_net' => 9,
            'statut_paiement' => 'paye',
        ]);

        try {
            app(TransfertStripeService::class)->transferer($payment, 'pi_paid_order');
            $this->fail('A shop transfer must wait for delivery confirmation.');
        } catch (\RuntimeException $exception) {
            $this->assertSame(
                'La livraison doit être confirmée avant le transfert.',
                $exception->getMessage()
            );
        }

        $this->assertNull($payment->fresh()->stripe_transfer_id);
    }

    public function test_fedex_sandbox_quote_uses_official_api_response_and_ecb_conversion(): void
    {
        Cache::forget('delivery.fx.ecb.USD');
        $product = $this->product();
        $destination = DeliveryDestination::where('code', 'MQ')->firstOrFail();
        $destination->update(['active' => true]);
        $rate = $this->rate($destination, 'normal');

        DeliverySetting::updateOrCreate(['key' => 'fedex_enabled'], ['value' => '1']);
        DeliverySetting::updateOrCreate(['key' => 'fedex_test_mode'], ['value' => '1']);
        DeliverySetting::updateOrCreate(['key' => 'fedex_margin_percent'], ['value' => '0']);
        DeliverySetting::updateOrCreate([
            'key' => 'fedex_normal_service_types',
        ], ['value' => '["INTERNATIONAL_ECONOMY"]']);
        DeliverySetting::updateOrCreate(['key' => 'fx_enabled'], ['value' => '1']);

        config([
            'services.stripe.currency' => 'eur',
            'services.fedex.sandbox.client_id' => 'sandbox-client-test',
            'services.fedex.sandbox.client_secret' => 'sandbox-secret-test',
            'services.fedex.sandbox.account_number' => '123456789',
            'services.delivery.fedex_origin_postal_code' => '97200',
            'services.delivery.fedex_origin_city' => 'Fort-de-France',
            'services.delivery.fedex_pickup_type' => 'DROPOFF_AT_FEDEX_LOCATION',
        ]);

        $ecbDate = now('UTC')->format('Y-m-d');
        $ecbXml = '<Envelope><Cube><Cube time="'.$ecbDate.'"><Cube currency="USD" rate="1.1"/></Cube></Cube></Envelope>';
        Http::fake([
            'https://apis-sandbox.fedex.com/oauth/token' => Http::response([
                'access_token' => 'sandbox-access-token',
                'expires_in' => 3600,
            ]),
            'https://apis-sandbox.fedex.com/rate/v1/rates/quotes' => Http::response([
                'output' => [
                    'rateReplyDetails' => [[
                        'serviceType' => 'INTERNATIONAL_ECONOMY',
                        'serviceName' => 'FedEx International Economy',
                        'ratedShipmentDetails' => [[
                            'rateType' => 'ACCOUNT',
                            'totalNetCharge' => 110,
                            'currency' => 'USD',
                            'quoteNumber' => 'test-quote-123',
                        ]],
                    ]],
                ],
            ]),
            'https://www.ecb.europa.eu/stats/eurofxref/eurofxref-daily.xml' => Http::response($ecbXml),
        ]);

        $quote = app(DeliveryQuoteService::class)->quote(
            'MQ',
            'Fort-de-France',
            'normal',
            [['produit' => $product, 'quantite' => 1]],
            null,
            1200,
            '97200',
            [[
                'weight_grams' => 1200,
                'length_cm' => 20,
                'width_cm' => 10,
                'height_cm' => 8,
            ]]
        );

        $this->assertSame('fedex', $quote['provider']);
        $this->assertSame('INTERNATIONAL_ECONOMY', $quote['service_code']);
        $this->assertSame('USD', $quote['provider_currency']);
        $this->assertSame('0.9090909091', $quote['provider_fx_rate_to_eur']);
        $this->assertSame('100.00', number_format($quote['fee'], 2, '.', ''));
        $this->assertSame($rate->id, $quote['rate']->id);
        Http::assertSent(fn (HttpRequest $request) => str_ends_with(
            $request->url(),
            '/rate/v1/rates/quotes'
        ) && $request->data()['requestedShipment']['requestedPackageLineItems'][0]['weight']['value'] === 1.2);
    }

    public function test_fedex_without_a_matching_rate_fails_closed_instead_of_using_manual_price(): void
    {
        $product = $this->product();
        $destination = DeliveryDestination::where('code', 'MQ')->firstOrFail();
        $destination->update(['active' => true]);
        $this->rate($destination, 'normal', ['base_fee' => 1]);
        DeliverySetting::updateOrCreate(['key' => 'fedex_enabled'], ['value' => '1']);
        DeliverySetting::updateOrCreate(['key' => 'fedex_test_mode'], ['value' => '1']);
        DeliverySetting::updateOrCreate([
            'key' => 'fedex_normal_service_types',
        ], ['value' => '["INTERNATIONAL_ECONOMY"]']);
        config([
            'services.fedex.sandbox.client_id' => 'sandbox-client-no-rate',
            'services.fedex.sandbox.client_secret' => 'sandbox-secret-test',
            'services.fedex.sandbox.account_number' => '123456789',
            'services.delivery.fedex_origin_postal_code' => '97200',
            'services.delivery.fedex_origin_city' => 'Fort-de-France',
            'services.delivery.fedex_pickup_type' => 'DROPOFF_AT_FEDEX_LOCATION',
        ]);
        Http::fake([
            'https://apis-sandbox.fedex.com/oauth/token' => Http::response([
                'access_token' => 'sandbox-access-token',
                'expires_in' => 3600,
            ]),
            'https://apis-sandbox.fedex.com/rate/v1/rates/quotes' => Http::response([
                'output' => ['rateReplyDetails' => []],
            ]),
        ]);

        try {
            app(DeliveryQuoteService::class)->quote(
                'MQ',
                'Fort-de-France',
                'normal',
                [['produit' => $product, 'quantite' => 1]],
                null,
                null,
                '97200'
            );
            $this->fail('A missing carrier quote must not fall back to the manual rate.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('livraison', $exception->errors());
        }
    }

    public function test_ecb_rate_must_be_fresh_and_enabled_for_non_eur_checkout(): void
    {
        Cache::forget('delivery.fx.ecb.USD');
        DeliverySetting::updateOrCreate(['key' => 'fx_enabled'], ['value' => '1']);
        config(['services.delivery.fx_max_age_hours' => 120]);
        Http::fake([
            'https://www.ecb.europa.eu/stats/eurofxref/eurofxref-daily.xml' => Http::response(
                '<Envelope><Cube><Cube time="'.now('UTC')->subDays(10)->format('Y-m-d')
                    .'"><Cube currency="USD" rate="1.1"/></Cube></Cube></Envelope>'
            ),
        ]);

        try {
            app(ExchangeRateService::class)->rateToEur('USD');
            $this->fail('A stale ECB rate must not be used to calculate a checkout price.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('livraison', $exception->errors());
        }
    }

    public function test_free_delivery_threshold_converts_non_eur_subtotal_using_the_ecb_rate(): void
    {
        Cache::forget('delivery.fx.ecb.USD');
        DeliverySetting::updateOrCreate(['key' => 'fx_enabled'], ['value' => '1']);
        config([
            'services.stripe.currency' => 'usd',
            'services.delivery.fx_max_age_hours' => 120,
        ]);
        $ecbDate = now('UTC')->format('Y-m-d');
        Http::fake([
            'https://www.ecb.europa.eu/stats/eurofxref/eurofxref-daily.xml' => Http::response(
                '<Envelope><Cube><Cube time="'.$ecbDate.'"><Cube currency="USD" rate="1.1"/></Cube></Cube></Envelope>'
            ),
        ]);

        $product = $this->product(['prix' => 165]);
        $destination = DeliveryDestination::where('code', 'MQ')->firstOrFail();
        $destination->update(['active' => true]);
        $this->rate($destination, 'normal');

        $quote = app(DeliveryQuoteService::class)->quote(
            'MQ',
            'Fort-de-France',
            'normal',
            [['produit' => $product, 'quantite' => 1]]
        );

        $this->assertSame(0.0, $quote['fee']);
        $this->assertSame('USD', $quote['fx']['currency']);
        $this->assertSame('0.9090909091', $quote['fx']['rate_to_eur']);
    }

    public function test_non_eur_quote_is_blocked_when_exchange_conversion_is_disabled(): void
    {
        DeliverySetting::updateOrCreate(['key' => 'fx_enabled'], ['value' => '0']);
        config(['services.stripe.currency' => 'usd']);

        try {
            app(DeliveryQuoteService::class)->quote(
                'MQ',
                'Fort-de-France',
                'normal',
                []
            );
            $this->fail('A non-EUR quote must require a reliable exchange-rate source.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('livraison', $exception->errors());
        }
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

    /**
     * @param  array<string, mixed>  $session
     * @return array{body: string, signature: string}
     */
    private function stripeWebhookPayload(array $session, string $eventId): array
    {
        $body = json_encode([
            'id' => $eventId,
            'object' => 'event',
            'api_version' => '2025-03-31.basil',
            'created' => now()->timestamp,
            'data' => ['object' => $session],
            'livemode' => false,
            'pending_webhooks' => 1,
            'type' => 'checkout.session.completed',
        ], JSON_THROW_ON_ERROR);
        $timestamp = (string) now()->timestamp;
        $signature = hash_hmac(
            'sha256',
            $timestamp.'.'.$body,
            (string) config('services.stripe.webhook_secret')
        );

        return [
            'body' => $body,
            'signature' => 't='.$timestamp.',v1='.$signature,
        ];
    }
}
