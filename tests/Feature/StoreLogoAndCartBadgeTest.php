<?php

namespace Tests\Feature;

use App\Models\Boutique;
use App\Models\Categorie;
use App\Models\DemandeCommercant;
use App\Models\Produit;
use App\Models\User;
use Database\Seeders\CategorieSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class StoreLogoAndCartBadgeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(CategorieSeeder::class);
    }

    public function test_merchant_application_saves_logo_and_approved_shop_keeps_it(): void
    {
        Storage::fake('public');
        $merchant = User::factory()->create();
        $logo = UploadedFile::fake()->image('store-logo.png');
        $formData = array_merge([
            'nom_boutique' => 'Atelier Test',
            'description' => 'Une boutique de test.',
            'telephone' => '0696000000',
            'logo' => $logo,
        ], $this->applicationClassification());

        $this->actingAs($merchant)
            ->post(route('commercant.demande.store'), $formData)
            ->assertRedirect(route('commercant.demande'));

        $demande = DemandeCommercant::where('user_id', $merchant->id)->firstOrFail();
        $this->assertNotNull($demande->logo);
        Storage::disk('public')->assertExists($demande->logo);
        $this->assertSame('client', $merchant->fresh()->role);

        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.demandes.accepter', $demande), $this->applicationClassification())
            ->assertRedirect();

        $boutique = Boutique::where('user_id', $merchant->id)->firstOrFail();
        $this->assertSame($demande->logo, $boutique->logo);
        $this->assertSame('1 rue du Commerce', $boutique->address_line_1);
        $this->assertSame('Fort-de-France', $boutique->address_city);
        $this->assertSame('commercant', $merchant->fresh()->role);
    }

    public function test_merchant_application_rejects_non_image_logo(): void
    {
        Storage::fake('public');
        $merchant = User::factory()->create();
        $formData = array_merge([
            'nom_boutique' => 'Atelier Test',
            'logo' => UploadedFile::fake()->createWithContent('logo.txt', 'not an image'),
        ], $this->applicationClassification());

        $this->actingAs($merchant)
            ->from(route('commercant.demande'))
            ->post(route('commercant.demande.store'), $formData)
            ->assertSessionHasErrors('logo');

        $this->assertDatabaseMissing('demande_commercants', [
            'user_id' => $merchant->id,
        ]);
    }

    public function test_merchant_application_does_not_require_a_logo(): void
    {
        $merchant = User::factory()->create();
        $formData = array_merge([
            'nom_boutique' => 'Atelier Sans Logo',
        ], $this->applicationClassification());

        $this->actingAs($merchant)
            ->post(route('commercant.demande.store'), $formData)
            ->assertRedirect(route('commercant.demande'));

        $this->assertDatabaseHas('demande_commercants', [
            'user_id' => $merchant->id,
            'logo' => null,
        ]);
    }

    public function test_homepage_and_storefront_show_shop_logos_and_use_a_fallback(): void
    {
        $avecLogo = $this->createBoutique([
            'nom' => 'Boutique avec logo',
            'slug' => 'boutique-avec-logo',
            'logo' => 'boutiques/logos/atelier.png',
        ]);
        $sansLogo = $this->createBoutique([
            'nom' => 'Boutique sans logo',
            'slug' => 'boutique-sans-logo',
        ]);

        $this->createProduct($avecLogo);
        $this->createProduct($sansLogo);

        $homepage = $this->get(route('accueil'));

        $homepage->assertOk()
            ->assertSee(asset('storage/boutiques/logos/atelier.png'), false)
            ->assertSee('<span class="shop-icon">✦</span>', false);

        $this->get(route('boutiques.show', $avecLogo->slug))
            ->assertOk()
            ->assertSee(asset('storage/boutiques/logos/atelier.png'), false);

        $this->get(route('boutiques.show', $sansLogo->slug))
            ->assertOk()
            ->assertSee('<div class="shop-logo-placeholder">✦</div>', false);
    }

    public function test_cart_badge_sums_units_and_keeps_desktop_and_mobile_links(): void
    {
        $user = User::factory()->create();
        $panier = [
            1 => ['id' => 1, 'quantite' => 3],
            2 => ['id' => 2, 'quantite' => 2],
        ];

        $response = $this->actingAs($user)
            ->withSession(['panier' => $panier])
            ->get(route('dashboard'));

        $badge = '<span class="ma-cart-count">5</span>';
        $cartLink = 'href="'.route('panier.index').'"';

        $response->assertOk()
            ->assertSee($badge, false)
            ->assertSee($cartLink, false);

        $this->assertSame(2, substr_count($response->getContent(), $badge));
        $this->assertSame(3, substr_count($response->getContent(), $cartLink));
    }

    public function test_cart_badge_is_hidden_when_empty_and_product_page_badge_uses_same_total(): void
    {
        $user = User::factory()->create();
        $boutique = $this->createBoutique();
        $produit = $this->createProduct($boutique);

        $this->actingAs($user)
            ->withSession(['panier' => []])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('<span class="ma-cart-count">', false);

        $response = $this->actingAs($user)
            ->withSession([
                'panier' => [
                    1 => ['id' => 1, 'quantite' => 4],
                    2 => ['id' => 2, 'quantite' => 1],
                ],
            ])
            ->get(route('produits.show', $produit));

        $response->assertOk()
            ->assertSee('<span class="panier-count">5</span>', false);
    }

    private function createBoutique(array $attributes = []): Boutique
    {
        return Boutique::create(array_merge([
            'nom' => 'Boutique test',
            'slug' => 'boutique-test-'.Str::uuid(),
            'description' => 'Description de test.',
            'statut' => 'active',
        ], $attributes));
    }

    private function createProduct(Boutique $boutique): Produit
    {
        return $boutique->produits()->create([
            'nom' => 'Produit test',
            'slug' => 'produit-test-'.Str::uuid(),
            'prix' => 12.50,
            'stock' => 5,
            'actif' => true,
        ]);
    }

    private function applicationClassification(): array
    {
        return [
            'address_line_1' => '1 rue du Commerce',
            'address_postal_code' => '97200',
            'address_city' => 'Fort-de-France',
            'address_country' => 'Martinique',
            'type_boutique' => 'artisan',
            'categorie_boutique' => 'Artisanat et créations',
            'specialites' => [
                Categorie::where('nom', 'Bijoux faits main')->firstOrFail()->id,
            ],
        ];
    }
}
