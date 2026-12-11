<?php
// app/Http/Controllers/Api/TransportOfferController.php

namespace App\Http\Controllers\LogiHub\Transport;

use App\Http\Controllers\Controller;
use App\Http\Requests\LogiHub\Transport\StoreTransportOfferRequest;
use App\Http\Requests\LogiHub\Transport\UpdateTransportOfferRequest;
use App\Http\Resources\LogiHub\Transport\TransportOfferResource;
use App\Services\LogiHub\Transport\TransportOfferService;
use Illuminate\Http\Request;

class TransportOfferController extends Controller
{
    public function __construct(
        protected TransportOfferService $offerService
    ) {}

    public function index(Request $request)
    {
        $offers = $this->offerService->listForOwner(
            $request->user(),
            $request->only(['status']),
            min(100, (int) ($request->per_page ?? 20))
        );

        return TransportOfferResource::collection($offers);
    }

    public function store(StoreTransportOfferRequest $request)
    {
        $offer = $this->offerService->createForOwner($request->user(), $request->validated());

        return response()->json([
            'message' => 'E\'lon qo\'shildi',
            'data' => new TransportOfferResource($offer->load(['fromCity', 'toCity', 'transportType', 'currency'])),
        ], 201);
    }

    public function show(Request $request, int $id)
    {
        $offer = $this->offerService->findOwnedOrFail($request->user(), $id);

        return new TransportOfferResource($offer->load(['fromCity', 'toCity', 'transportType', 'currency']));
    }

    public function update(UpdateTransportOfferRequest $request, int $id)
    {
        $offer = $this->offerService->updateForOwner($request->user(), $id, $request->validated());

        return response()->json([
            'message' => 'E\'lon yangilandi',
            'data' => new TransportOfferResource($offer->load(['fromCity', 'toCity', 'transportType', 'currency'])),
        ]);
    }

    public function destroy(Request $request, int $id)
    {
        $this->offerService->deleteForOwner($request->user(), $id);

        return response()->json(['message' => 'E\'lon o\'chirildi']);
    }
}
