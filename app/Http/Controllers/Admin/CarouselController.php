<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CarouselProductImage;
use App\Models\CarouselPromotion;
use App\Models\Produit;
use App\Services\BestSellingProducts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class CarouselController extends Controller
{
    public function index(BestSellingProducts $bestSellingProducts): View
    {
        $produitsLesPlusVendus = $bestSellingProducts->get();
        $promotions = CarouselPromotion::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('admin.carousel.index', compact('produitsLesPlusVendus', 'promotions'));
    }

    public function updateProductImage(Request $request, Produit $produit): RedirectResponse
    {
        $validated = $request->validate([
            'image' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ]);
        $imagePath = $request->file('image')->store('carrousel/produits', 'public');
        $carouselImage = CarouselProductImage::query()->firstOrNew(['produit_id' => $produit->id]);
        $previousImagePath = $carouselImage->image_path;

        try {
            $carouselImage->image_path = $imagePath;
            $carouselImage->save();
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($imagePath);
            throw $exception;
        }

        if ($previousImagePath && $previousImagePath !== $imagePath) {
            Storage::disk('public')->delete($previousImagePath);
        }

        return back()->with('success', 'Image du produit mise à jour.');
    }

    public function destroyProductImage(Produit $produit): RedirectResponse
    {
        $carouselImage = CarouselProductImage::query()
            ->where('produit_id', $produit->id)
            ->firstOrFail();
        $imagePath = $carouselImage->image_path;
        $carouselImage->delete();
        Storage::disk('public')->delete($imagePath);

        return back()->with('success', 'L’image d’origine du produit sera de nouveau utilisée.');
    }

    public function storePromotion(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'text' => ['required', 'string', 'max:500'],
            'destination_url' => ['required', 'url:https', 'max:2048'],
            'sort_order' => ['required', 'integer', 'between:0,9999'],
            'active' => ['required', 'boolean'],
            'image' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ]);
        $imagePath = $request->file('image')->store('carrousel/promotions', 'public');

        try {
            CarouselPromotion::query()->create([
                'text' => $validated['text'],
                'destination_url' => $validated['destination_url'],
                'sort_order' => $validated['sort_order'],
                'active' => $validated['active'],
                'image_path' => $imagePath,
            ]);
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($imagePath);
            throw $exception;
        }

        return back()->with('success', 'Diapositive promotionnelle créée.');
    }

    public function updatePromotion(Request $request, CarouselPromotion $promotion): RedirectResponse
    {
        $validated = $request->validate([
            'text' => ['required', 'string', 'max:500'],
            'destination_url' => ['required', 'url:https', 'max:2048'],
            'sort_order' => ['required', 'integer', 'between:0,9999'],
            'active' => ['required', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ]);
        $previousImagePath = $promotion->image_path;
        $newImagePath = $request->file('image')?->store('carrousel/promotions', 'public');
        $attributes = Arr::except($validated, ['image']);

        if ($newImagePath) {
            $attributes['image_path'] = $newImagePath;
        }

        try {
            $promotion->update($attributes);
        } catch (Throwable $exception) {
            if ($newImagePath) {
                Storage::disk('public')->delete($newImagePath);
            }

            throw $exception;
        }

        if ($newImagePath && $previousImagePath !== $newImagePath) {
            Storage::disk('public')->delete($previousImagePath);
        }

        return back()->with('success', 'Diapositive promotionnelle mise à jour.');
    }

    public function destroyPromotion(CarouselPromotion $promotion): RedirectResponse
    {
        $imagePath = $promotion->image_path;
        $promotion->delete();
        Storage::disk('public')->delete($imagePath);

        return back()->with('success', 'Diapositive promotionnelle supprimée.');
    }
}
