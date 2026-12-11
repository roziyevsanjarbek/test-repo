<?php

namespace App\Http\Controllers\LogiHub\Transport;

use App\Actions\LogiHub\Transport\AcceptTransportOfferRequestAction;
use App\Exceptions\ApiException;
use App\Actions\LogiHub\Transport\CompleteTransportOfferRequestAction;
use App\Actions\LogiHub\Transport\CreateTransportOfferRequestReviewAction;
use App\Actions\LogiHub\Transport\RejectTransportOfferRequestAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\LogiHub\Transport\RejectTransportOfferRequestRequest;
use App\Http\Requests\LogiHub\Transport\StoreTransportOfferReviewRequest;
use App\Http\Resources\LogiHub\Transport\TransportOfferRequestResource;
use App\Http\Resources\ReviewResource;
use App\Models\TransportOfferRequest;
use App\Repositories\Contracts\LogiHub\Transport\TransportOfferRequestRepositoryInterface;
use Illuminate\Http\Request;

class TransportOfferRequestController extends Controller
{
    public function __construct(
        protected TransportOfferRequestRepositoryInterface $requests,
    ) {
    }

    public function index(Request $request)
    {
        // Drivers and carriers only receive requests on their own offers; the
        // requesters come from another app through the API.
        $filters = $request->only(['status', 'transport_offer_id']);
        $perPage = min(100, (int) $request->query('per_page', 20));

        $items = $this->requests->paginateForOwner($request->user(), $filters, $perPage);

        return TransportOfferRequestResource::collection($items);
    }

    public function accept(Request $request, int $id, AcceptTransportOfferRequestAction $action)
    {
        $offerRequest = $this->findOwnedOrFail($request, $id);

        $offerRequest = $action->execute($offerRequest);

        return response()->json([
            'message' => 'So\'rov qabul qilindi',
            'data' => new TransportOfferRequestResource($offerRequest),
        ]);
    }

    public function reject(RejectTransportOfferRequestRequest $request, int $id, RejectTransportOfferRequestAction $action)
    {
        $offerRequest = $this->findOwnedOrFail($request, $id);

        $offerRequest = $action->execute($offerRequest, $request->validated('rejection_reason'));

        return response()->json([
            'message' => 'So\'rov rad etildi',
            'data' => new TransportOfferRequestResource($offerRequest),
        ]);
    }

    public function complete(Request $request, int $id, CompleteTransportOfferRequestAction $action)
    {
        $offerRequest = $this->findPartyOrFail($request, $id);

        $offerRequest = $action->execute($offerRequest);

        return response()->json([
            'message' => 'Bitim yakunlandi',
            'data' => new TransportOfferRequestResource($offerRequest),
        ]);
    }

    public function storeReview(StoreTransportOfferReviewRequest $request, int $id, CreateTransportOfferRequestReviewAction $action)
    {
        $offerRequest = $this->requests->find($id);

        if (!$offerRequest) {
            throw new ApiException('response.transport_offer.request_not_found', [], 422);
        }

        $review = $action->execute($offerRequest, $request->user(), $request->validated());

        return response()->json([
            'message' => 'Baho qo\'shildi',
            'data' => new ReviewResource($review),
        ], 201);
    }

    protected function findPartyOrFail(Request $request, int $id): TransportOfferRequest
    {
        $offerRequest = $this->requests->find($id);

        if (!$offerRequest) {
            throw new ApiException('response.transport_offer.request_not_found', [], 422);
        }

        $user = $request->user();
        $isParty = $offerRequest->transportOffer->isOwnedBy($user) || $offerRequest->requestedBy($user);

        if (!$isParty) {
            throw new ApiException('response.transport_offer.not_a_party', [], 422);
        }

        return $offerRequest;
    }

    protected function findOwnedOrFail(Request $request, int $id): TransportOfferRequest
    {
        $offerRequest = $this->requests->findForOwner($request->user(), $id);

        if (!$offerRequest) {
            throw new ApiException('response.transport_offer.request_not_found', [], 422);
        }

        return $offerRequest;
    }
}
