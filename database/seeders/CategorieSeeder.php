<?php

namespace Database\Seeders;

use App\Models\Categorie;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorieSeeder extends Seeder
{
    private const HIERARCHIE = [
        'Mode et accessoires' => [
            'Vêtements femme', 'Vêtements homme', 'Vêtements enfant et bébé', 'Chaussures',
            'Sacs et maroquinerie', 'Bijoux et montres', 'Lunettes', 'Accessoires de mode',
        ],
        'High-tech et électronique' => [
            'Téléphones et smartphones', 'Ordinateurs et tablettes', 'Télévisions',
            'Audio et écouteurs', 'Appareils photo', 'Consoles et jeux vidéo',
            'Accessoires électroniques',
        ],
        'Maison et décoration' => [
            'Meubles', 'Décoration', 'Linge de maison', 'Cuisine et vaisselle', 'Éclairage',
            'Rangement', 'Jardin et extérieur',
        ],
        'Beauté et bien-être' => [
            'Maquillage', 'Soins du visage', 'Soins du corps', 'Cheveux', 'Parfums',
            'Produits d’hygiène', 'Accessoires beauté',
        ],
        'Bébé et enfant' => [
            'Puériculture', 'Vêtements bébé', 'Jouets', 'Poussettes et sièges auto',
            'Mobilier enfant', 'Éveil et apprentissage',
        ],
        'Sport et loisirs' => [
            'Fitness et musculation', 'Sports collectifs', 'Randonnée et camping', 'Vélo',
            'Natation', 'Équipements sportifs', 'Loisirs créatifs',
        ],
        'Alimentation et épicerie' => [
            'Épicerie', 'Produits frais', 'Fruits et légumes', 'Boissons', 'Produits locaux',
            'Produits artisanaux alimentaires', 'Épicerie fine',
        ],
        'Automobile et mobilité' => [
            'Accessoires auto', 'Pièces détachées', 'Équipements moto',
            'Vélo et mobilité électrique', 'Entretien automobile',
        ],
        'Animaux' => [
            'Chiens', 'Chats', 'Oiseaux', 'Poissons et aquariophilie', 'Nourriture animale',
            'Accessoires et jouets',
        ],
        'Artisanat et créations' => [
            'Bijoux faits main', 'Objets personnalisés', 'Créations artisanales',
            'Bougies et savons', 'Art et tableaux', 'Produits faits maison',
        ],
        'Livres et fournitures' => [
            'Livres', 'Papeterie', 'Fournitures scolaires', 'Fournitures de bureau', 'Magazines',
        ],
        'Voyage et accessoires' => [
            'Valises et bagages', 'Sacs de voyage', 'Accessoires de voyage',
            'Équipement de vacances', 'Souvenirs',
        ],
    ];

    public function run(): void
    {
        foreach (self::HIERARCHIE as $nomParent => $nomsEnfants) {
            $parent = $this->enregistrerCategorie($nomParent, null);

            foreach ($nomsEnfants as $nomEnfant) {
                $this->enregistrerCategorie($nomEnfant, $parent->id);
            }
        }
    }

    private function enregistrerCategorie(string $nom, ?int $parentId): Categorie
    {
        $categorie = Categorie::firstOrNew(['nom' => $nom]);
        $categorie->parent_id = $parentId;

        if (! $categorie->exists) {
            $categorie->slug = Str::slug($nom).'-'.substr(sha1($nom), 0, 8);
            $categorie->active = true;
        }

        $categorie->save();

        return $categorie;
    }
}
