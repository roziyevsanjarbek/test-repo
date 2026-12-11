<?php

namespace App\Http\Controllers\Api\TruckMarket;

use App\Domain\TruckMarket\Models\TruckListing;
use App\Http\Controllers\Controller;
use App\Http\Resources\TruckMarket\TruckListingResource;
use Illuminate\Http\Request;

/**
 * Buyer-facing browse/search — no auth, only ever sees `faol` listings.
 * Uses the (transport_type_id, brand, state_id, price) index from the
 * truck_listings migration.
 */
class PublicTruckListingController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search'));

        $listings = TruckListing::query()
            ->with(TruckListingResource::listRelations())
            ->publiclyVisible()
            ->when($request->filled('transport_type_id'), fn ($q) => $q->where('transport_type_id', $request->integer('transport_type_id')))
            ->when($request->filled('brand'), fn ($q) => $q->where('brand', $request->input('brand')))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('brand', 'like', "%{$search}%")
                ->orWhere('model', 'like', "%{$search}%")))
            ->when($request->filled('country_id'), fn ($q) => $q->where('country_id', $request->integer('country_id')))
            ->when($request->filled('state_id'), fn ($q) => $q->where('state_id', $request->integer('state_id')))
            ->when($request->filled('city_id'), fn ($q) => $q->where('city_id', $request->integer('city_id')))
            ->when($request->filled('currency_id'), fn ($q) => $q->where('currency_id', $request->integer('currency_id')))
            ->when($request->filled('price_min'), fn ($q) => $q->where('price', '>=', $request->float('price_min')))
            ->when($request->filled('price_max'), fn ($q) => $q->where('price', '<=', $request->float('price_max')))
            ->when($request->filled('year_min'), fn ($q) => $q->where('year_manufactured', '>=', $request->integer('year_min')))
            ->when($request->filled('year_max'), fn ($q) => $q->where('year_manufactured', '<=', $request->integer('year_max')))
            ->when($request->filled('mileage_max'), fn ($q) => $q->where('mileage_km', '<=', $request->integer('mileage_max')))
            ->when($request->filled('seller_type'), fn ($q) => $q->where('seller_type', $request->input('seller_type')))
            ->tap(fn ($q) => match ($request->input('sort')) {
                'price_asc' => $q->orderBy('price'),
                'price_desc' => $q->orderByDesc('price'),
                'year_desc' => $q->orderByDesc('year_manufactured'),
                'mileage_asc' => $q->orderBy('mileage_km'),
                default => $q->latest('published_at'),
            })
            ->orderByDesc('id')
            ->paginate(min(max($request->integer('per_page', 20), 1), 100));

        return $this->responsePagination(
            $listings,
            $listings->getCollection()->map(fn ($listing) => TruckListingResource::make($listing))
        );
    }

    /**
     * The one place a buyer gets the seller's phone — a single listing, never
     * a list (see TruckListingResource::withContact()).
     */
    public function show(int $id)
    {
        $listing = TruckListing::query()
            ->with(TruckListingResource::detailRelations())
            ->publiclyVisible()
            ->findOrFail($id);

        return $this->success(TruckListingResource::make($listing)->withContact());
    }

    /**
     * "Similar listings" — other publicly visible listings of the exact
     * same transport type (e.g. other "Tent Fura" trucks), excluding this
     * one, most recently published first. For a block under a listing's
     * detail page.
     */
    public function similar(int $id, Request $request)
    {
        $listing = TruckListing::query()->publiclyVisible()->findOrFail($id);

        $limit = (int) ($request->integer('limit') ?: 10);
        $limit = max(1, min($limit, 50));

        $similar = TruckListing::query()
            ->with(TruckListingResource::listRelations())
            ->publiclyVisible()
            ->where('id', '!=', $listing->id)
            ->where('transport_type_id', $listing->transport_type_id)
            ->latest('published_at')
            ->limit($limit)
            ->get();

        return $this->success(TruckListingResource::collection($similar));
    }
}
