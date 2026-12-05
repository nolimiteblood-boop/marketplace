<?php

namespace Tests\Feature;

use App\Models\Boutique;
use App\Models\CarouselProductImage;
use App\Models\CarouselPromotion;
use App\Models\Commande;
use App\Models\LigneCommande;
use App\Models\Produit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class CarouselTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_homepage_ranks_active_products_by_paid_units_only(): void
    {
        $customer = User::factory()->create();
        $boutique = $this->createBoutique();
        $mostSold = $this->createProduct($boutique, ['nom' => 'Produit vendu cinq fois']);
        $secondMostSold = $this->createProduct($boutique, ['nom' => 'Produit vendu quatre fois']);
        $unpaid = $this->createProduct($boutique, ['nom' => 'Produit impayé']);
        $cancelled = $this->createProduct($boutique, ['nom' => 'Produit annulé']);
        $refunded = $this->createProduct($boutique, ['nom' => 'Produit remboursé']);
        $inactive = $this->createProduct($boutique, ['nom' => 'Produit inactif', 'actif' => false]);

        $this->recordSale($customer, $mostSold, $boutique, 'paye', 2);
        $this->recordSale($customer, $mostSold, $boutique, 'paye', 3);
        $this->recordSale($customer, $secondMostSold, $boutique, 'paye', 4);
        $this->recordSale($customer, $unpaid, $boutique, 'en_attente', 100);
        $this->recordSale($customer, $cancelled, $boutique, 'paye', 200, 'annulee');
        $this->recordSale($customer, $refunded, $boutique, 'rembourse', 150);
        $this->recordSale($customer, $inactive, $boutique, 'paye', 300);

        $response = $this->get(route('accueil'));

        $response->assertOk()
            ->assertSee('Meilleures ventes')
            ->assertSee('aria-label="Meilleures ventes"', false)
            ->assertSeeInOrder([
                'href="'.route('produits.show', $mostSold).'"',
                'href="'.route('produits.show', $secondMostSold).'"',
            ], false);

        $bestSellersSection = Str::before(
            Str::after($response->getContent(), '<section class="carousel-section" aria-labelledby="best-sellers-title">'),
            '<!-- PRODUITS -->'
        );
        $this->assertMatchesRegularExpression('/class="carousel-product-sales">\s*5\s*ventes/s', $bestSellersSection);
        $this->assertMatchesRegularExpression('/class="carousel-product-sales">\s*4\s*ventes/s', $bestSellersSection);
        $this->assertStringNotContainsString(route('produits.show', $unpaid), $bestSellersSection);
        $this->assertStringNotContainsString(route('produits.show', $cancelled), $bestSellersSection);
        $this->assertStringNotContainsString(route('produits.show', $refunded), $bestSellersSection);
        $this->assertStringNotContainsString(route('produits.show', $inactive), $bestSellersSection);
    }

    public function test_homepage_explains_that_no_sales_ranking_exists_without_paid_orders(): void
    {
        $boutique = $this->createBoutique();
        $this->createProduct($boutique, ['nom' => 'Produit sans vente']);

        $response = $this->get(route('accueil'));

        $response->assertOk()
            ->assertSee('Produits populaires')
            ->assertSee('Aucune vente payée n’est enregistrée à ce jour')
            ->assertSee('class="promo-fallback"', false)
            ->assertSee('id="boutiques"', false)
            ->assertSee('id="informations"', false)
            ->assertDontSee('href="#promotions"', false)
            ->assertDontSee('class="carousel-product-link"', false);
    }

    public function test_homepage_renders_active_promotions_in_an_accessible_hero_carousel(): void
    {
        CarouselPromotion::query()->create([
            'text' => 'Première offre administrée',
            'image_path' => 'carrousel/promotions/premiere.jpg',
            'destination_url' => 'https://example.test/premiere',
            'sort_order' => 1,
            'active' => true,
        ]);
        CarouselPromotion::query()->create([
            'text' => 'Deuxième offre administrée',
            'image_path' => 'carrousel/promotions/deuxieme.jpg',
            'destination_url' => 'https://example.test/deuxieme',
            'sort_order' => 2,
            'active' => true,
        ]);
        CarouselPromotion::query()->create([
            'text' => 'Offre désactivée',
            'image_path' => 'carrousel/promotions/inactive.jpg',
            'destination_url' => 'https://example.test/inactive',
            'sort_order' => 0,
            'active' => false,
        ]);

        $response = $this->get(route('accueil'));

        $response->assertOk()
            ->assertSee('id="promotions-carousel"', false)
            ->assertSee('aria-label="Promotions à la une"', false)
            ->assertSee('aria-live="polite"', false)
            ->assertSee('aria-label="Afficher la promotion précédente"', false)
            ->assertSee('aria-label="Afficher la promotion suivante"', false)
            ->assertSee('aria-label="Afficher la diapositive 2"', false)
            ->assertSee('href="https://example.test/premiere"', false)
            ->assertSee('href="https://example.test/deuxieme"', false)
            ->assertSee(asset('storage/carrousel/promotions/premiere.jpg'), false)
            ->assertSee('class="carousel-section" aria-labelledby="best-sellers-title"', false)
            ->assertDontSee('Offre désactivée')
            ->assertDontSee('<article class="promotion-slide"', false);
    }

    public function test_homepage_icon_navigation_uses_valid_routes_and_shows_existing_counts(): void
    {
        $client = User::factory()->create();
        $produitFavori = $this->createProduct($this->createBoutique());
        $client->favoris()->attach($produitFavori);

        $guestResponse = $this->get(route('accueil'));
        $guestResponse->assertOk()
            ->assertSee('aria-label="Compte"', false)
            ->assertSee('aria-label="Favoris"', false)
            ->assertSee('aria-label="Panier"', false)
            ->assertSee('href="'.route('login').'"', false)
            ->assertDontSee('class="home-action-count"', false);

        $response = $this->actingAs($client)
            ->withSession([
                'panier' => [
                    1 => ['quantite' => 3],
                    2 => ['quantite' => 2],
                ],
            ])
            ->get(route('accueil'));

        $response->assertOk()
            ->assertSee('href="'.route('profile.edit').'"', false)
            ->assertSee('href="'.route('favoris.index').'"', false)
            ->assertSee('href="'.route('panier.index').'"', false)
            ->assertSee('<span class="home-action-count">1</span>', false)
            ->assertSee('<span class="home-action-count">5</span>', false);
    }

    public function test_admin_can_customize_best_seller_images_and_restore_product_image_fallback(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create();
        $boutique = $this->createBoutique();
        $produit = $this->createProduct($boutique, [
            'nom' => 'Produit avec image d’origine',
            'image' => 'produits/image-originale.jpg',
        ]);
        $this->recordSale($customer, $produit, $boutique, 'paye', 3);

        $image = $this->fakePng('image-personnalisee.png');
        $this->actingAs($admin)
            ->post(route('admin.carousel.products.image.update', $produit), ['image' => $image])
            ->assertRedirect();

        $override = CarouselProductImage::query()->where('produit_id', $produit->id)->firstOrFail();
        Storage::disk('public')->assertExists($override->image_path);
        $section = $this->bestSellersSection($this->get(route('accueil'))->assertOk()->getContent());
        $this->assertStringContainsString(asset('storage/'.$override->image_path), $section);

        $this->actingAs($admin)
            ->delete(route('admin.carousel.products.image.destroy', $produit))
            ->assertRedirect();

        Storage::disk('public')->assertMissing($override->image_path);
        $this->assertDatabaseMissing('carousel_product_images', ['produit_id' => $produit->id]);
        $section = $this->bestSellersSection($this->get(route('accueil'))->assertOk()->getContent());
        $this->assertStringContainsString(asset('storage/produits/image-originale.jpg'), $section);
    }

    public function test_admin_can_create_reorder_deactivate_and_delete_promotions(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.carousel.index'))
            ->assertOk()
            ->assertSee('Meilleures ventes automatiques')
            ->assertSee('Créer une diapositive promotionnelle');

        $this->postPromotion($admin, 'Deuxième offre <script>alert(1)</script>', 'https://example.test/second', 2);
        $secondPromotion = CarouselPromotion::query()->where('destination_url', 'https://example.test/second')->firstOrFail();
        Storage::disk('public')->assertExists($secondPromotion->image_path);

        $this->postPromotion($admin, 'Première offre', 'https://example.test/first', 1);
        $firstPromotion = CarouselPromotion::query()->where('destination_url', 'https://example.test/first')->firstOrFail();
        Storage::disk('public')->assertExists($firstPromotion->image_path);

        $homepage = $this->get(route('accueil'))->assertOk();
        $homepage->assertSeeInOrder([
            'href="https://example.test/first"',
            'href="https://example.test/second"',
        ], false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);

        $this->actingAs($admin)
            ->patch(route('admin.carousel.promotions.update', $secondPromotion), [
                'text' => 'Deuxième offre désactivée',
                'destination_url' => $secondPromotion->destination_url,
                'sort_order' => 0,
                'active' => '0',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('carousel_promotions', [
            'id' => $secondPromotion->id,
            'sort_order' => 0,
            'active' => false,
        ]);
        $this->get(route('accueil'))
            ->assertOk()
            ->assertDontSee('Deuxième offre désactivée');

        $this->actingAs($admin)
            ->delete(route('admin.carousel.promotions.destroy', $firstPromotion))
            ->assertRedirect();

        $this->assertDatabaseMissing('carousel_promotions', ['id' => $firstPromotion->id]);
        Storage::disk('public')->assertMissing($firstPromotion->image_path);
    }

    public function test_non_admin_cannot_manage_carousel_and_invalid_promotions_are_rejected(): void
    {
        Storage::fake('public');
        $customer = User::factory()->create(['role' => 'client']);

        $this->get(route('admin.carousel.index'))
            ->assertRedirect(route('login'));

        $this->actingAs($customer)
            ->get(route('admin.carousel.index'))
            ->assertForbidden();

        $this->actingAs($customer)
            ->post(route('admin.carousel.promotions.store'), [
                'text' => 'Offre non autorisée',
                'destination_url' => 'http://example.test/promo',
                'sort_order' => 0,
                'active' => '1',
                'image' => UploadedFile::fake()->createWithContent('not-an-image.txt', 'invalid'),
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('carousel_promotions', 0);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->from(route('admin.carousel.index'))
            ->post(route('admin.carousel.promotions.store'), [
                'text' => 'Offre invalide',
                'destination_url' => 'http://example.test/promo',
                'sort_order' => 0,
                'active' => '1',
                'image' => UploadedFile::fake()->createWithContent('not-an-image.txt', 'invalid'),
            ])
            ->assertSessionHasErrors(['destination_url', 'image']);

        $this->assertDatabaseCount('carousel_promotions', 0);
    }

    private function postPromotion(User $admin, string $text, string $url, int $order): void
    {
        $this->actingAs($admin)
            ->post(route('admin.carousel.promotions.store'), [
                'text' => $text,
                'destination_url' => $url,
                'sort_order' => $order,
                'active' => '1',
                'image' => $this->fakePng('promotion.png'),
            ])
            ->assertRedirect();
    }

    private function bestSellersSection(string $content): string
    {
        return Str::before(
            Str::after($content, '<section class="carousel-section" aria-labelledby="best-sellers-title">'),
            '<!-- PRODUITS -->'
        );
    }

    private function fakePng(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $name,
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/l2cAAAAASUVORK5CYII=', true)
        );
    }

    private function createBoutique(): Boutique
    {
        return Boutique::create([
            'nom' => 'Boutique '.Str::random(8),
            'slug' => 'boutique-'.Str::uuid(),
            'description' => 'Boutique de test.',
            'statut' => 'active',
        ]);
    }

    private function createProduct(Boutique $boutique, array $attributes = []): Produit
    {
        return $boutique->produits()->create(array_merge([
            'nom' => 'Produit '.Str::random(8),
            'slug' => 'produit-'.Str::uuid(),
            'prix' => 12.50,
            'stock' => 10,
            'actif' => true,
        ], $attributes));
    }

    private function recordSale(
        User $customer,
        Produit $produit,
        Boutique $boutique,
        string $paymentStatus,
        int $quantity,
        string $orderStatus = 'en_attente'
    ): void {
        $commande = Commande::query()->create([
            'numero' => 'CMD-'.Str::uuid(),
            'user_id' => $customer->id,
            'total' => $produit->prix * $quantity,
            'statut' => $orderStatus,
            'statut_paiement' => $paymentStatus,
        ]);

        LigneCommande::query()->create([
            'commande_id' => $commande->id,
            'produit_id' => $produit->id,
            'boutique_id' => $boutique->id,
            'quantite' => $quantity,
            'prix_unitaire' => $produit->prix,
        ]);
    }
}
