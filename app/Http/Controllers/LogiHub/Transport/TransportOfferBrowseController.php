<?php
// app/Http/Controllers/Api/TransportOfferBrowseController.php

namespace App\Http\Controllers\LogiHub\Transport;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\LogiHub\Transport\ContactTransportOfferRequest;
use App\Http\Resources\LogiHub\Transport\TransportOfferResource;
use App\Models\TransportOffer;
use App\Services\Chat\ChatService;
use App\Services\LogiHub\Transport\TransportOfferService;
use Illuminate\Http\Request;

class TransportOfferBrowseController extends Controller
{
    public function __construct(
        protected TransportOfferService $offerService,
        protected ChatService $chatService,
    ) {}

    private function filtersFromRequest(Request $request): array
    {
        $filters = $request->only([
            'from_city_id', 'to_city_id', 'transport_type_id', 'available_date',
            'has_partial_cargo', 'min_price', 'max_price',
        ]);

        if ($request->filled('to_city_ids')) {
            $filters['to_city_ids'] = is_array($request->to_city_ids)
                ? $request->to_city_ids
                : explode(',', $request->to_city_ids);
        }

        if ($request->filled('from_city_ids')) {
            $filters['from_city_ids'] = is_array($request->from_city_ids)
                ? $request->from_city_ids
                : explode(',', $request->from_city_ids);
        }

        return $filters;
    }

    public function index(Request $request)
    {
        $filters = $this->filtersFromRequest($request);

        $perPage = min(100, (int) ($request->per_page ?? 20));

        if ($request->filled('near_lat') && $request->filled('near_lng')) {
            $offers = $this->offerService->listNearby(
                $filters,
                (float) $request->near_lat,
                (float) $request->near_lng,
                $request->filled('radius_km') ? (float) $request->radius_km : null,
                $perPage
            );
        } else {
            $offers = $this->offerService->listActive($filters, $perPage);
        }

        return TransportOfferResource::collection($offers);
    }

    public function show(int $id)
    {
        $offer = TransportOffer::where('status', 'active')
            ->with(['fromCity', 'toCity', 'transportType', 'currency', 'postable'])
            ->findOrFail($id);

        return new TransportOfferResource($offer);
    }

    /**
     * Map/viewport endpoint — same bbox+zoom clustering pattern as
     * Api\Shared\CargoDashboardController::map(), grouped by each offer's
     * origin-city coordinates (a Transport Offer has no more exact point).
     */
    public function map(Request $request)
    {
        $bounds = $request->validate([
            'min_lat' => ['required', 'numeric', 'between:-90,90'],
            'max_lat' => ['required', 'numeric', 'between:-90,90', 'gte:min_lat'],
            'min_lng' => ['required', 'numeric', 'between:-180,180'],
            'max_lng' => ['required', 'numeric', 'between:-180,180', 'gte:min_lng'],
            'zoom' => ['nullable', 'integer', 'between:0,20'],
        ]);

        $points = $this->offerService->mapActive(
            $this->filtersFromRequest($request),
            [
                'south' => $bounds['min_lat'],
                'north' => $bounds['max_lat'],
                'west' => $bounds['min_lng'],
                'east' => $bounds['max_lng'],
            ],
            $bounds['zoom'] ?? null,
        );

        return response()->json(['data' => $points]);
    }

    /**
     * "Gavjum yo'nalishlar" — active offers grouped by from-city/to-city
     * route, most-offered route first. Mirrors
     * Api\Shared\CargoDashboardController::popularRoutes().
     */
    public function popularRoutes(Request $request)
    {
        $limit = (int) ($request->integer('limit') ?: 10);
        $limit = max(1, min($limit, 50));

        return response()->json(['data' => $this->offerService->popularRoutes($limit)]);
    }

    /**
     * "Similar offers" — other active offers on this exact same
     * from-city/to-city route, for a block under an offer's detail page.
     * Mirrors Api\Shared\CargoDashboardController::similar().
     */
    public function similar(int $id, Request $request)
    {
        $offer = TransportOffer::where('status', 'active')->findOrFail($id);

        $limit = (int) ($request->integer('limit') ?: 10);
        $limit = max(1, min($limit, 50));

        return TransportOfferResource::collection($this->offerService->similarByRoute($offer, $limit));
    }

    public function contact(ContactTransportOfferRequest $request, int $id)
    {
        $offer = TransportOffer::whereIn('status', ['active', 'matched'])
            ->with('postable')
            ->findOrFail($id);

        $owner = $offer->postable;
        $sender = $request->user();

        if (!$owner) {
            throw new ApiException('response.transport_offer.owner_not_found', [], 422);
        }

        if ($owner->getMorphClass() === $sender->getMorphClass() && (string) $owner->getKey() === (string) $sender->getKey()) {
            throw new ApiException('response.transport_offer.cannot_contact_own_offer', [], 422);
        }

        $conversation = $this->chatService->getOrCreatePrivateConversation($sender, $owner);

        $message = $request->validated('message');
        if ($message) {
            $this->chatService->sendMessage($conversation, $sender, [
                'type' => 'text',
                'message' => $message,
            ]);
        }

        return response()->json([
            'message' => 'Suhbat ochildi',
            'data' => ['conversation_id' => $conversation->id],
        ], 201);
    }
}
