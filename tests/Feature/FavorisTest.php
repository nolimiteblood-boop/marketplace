<?php

namespace Tests\Feature;

use App\Models\Boutique;
use App\Models\Produit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class FavorisTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_client_can_add_and_remove_a_product_favorite(): void
    {
        $user = User::factory()->create();
        $produit = $this->createProduct();

        $this->actingAs($user)
            ->post(route('favoris.store', $produit))
            ->assertRedirect();

        $this->assertDatabaseHas('favoris', [
            'user_id' => $user->id,
            'produit_id' => $produit->id,
        ]);

        $this->actingAs($user)
            ->get(route('favoris.index'))
            ->assertOk()
            ->assertSee($produit->nom);

        $this->actingAs($user)
            ->get(route('produits.show', $produit))
            ->assertOk()
            ->assertSee('♥ Retirer des favoris');

        $this->actingAs($user)
            ->delete(route('favoris.destroy', $produit))
            ->assertRedirect();

        $this->assertDatabaseMissing('favoris', [
            'user_id' => $user->id,
            'produit_id' => $produit->id,
        ]);
    }

    public function test_removing_a_favorite_does_not_change_another_users_favorites(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $produit = $this->createProduct();
        $owner->favoris()->attach($produit);

        $this->actingAs($otherUser)
            ->delete(route('favoris.destroy', $produit))
            ->assertNotFound();

        $this->assertDatabaseHas('favoris', [
            'user_id' => $owner->id,
            'produit_id' => $produit->id,
        ]);
    }

    private function createProduct(): Produit
    {
        $boutique = Boutique::create([
            'nom' => 'Boutique favoris',
            'slug' => 'boutique-'.Str::uuid(),
            'statut' => 'active',
        ]);

        return $boutique->produits()->create([
            'nom' => 'Produit favori',
            'slug' => 'produit-'.Str::uuid(),
            'prix' => 19.90,
            'stock' => 4,
            'actif' => true,
        ]);
    }
}
