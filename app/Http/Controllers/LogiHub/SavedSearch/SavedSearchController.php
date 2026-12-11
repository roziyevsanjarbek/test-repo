<?php
// app/Http/Controllers/Api/SavedSearchController.php

namespace App\Http\Controllers\LogiHub\SavedSearch;

use App\Http\Requests\LogiHub\SavedSearch\StoreSavedSearchRequest;
use App\Http\Requests\LogiHub\SavedSearch\UpdateSavedSearchRequest;
use App\Http\Resources\LogiHub\SavedSearch\SavedSearchResource;
use App\Services\LogiHub\SavedSearch\SavedSearchService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class SavedSearchController extends Controller
{
    public function __construct(
        protected SavedSearchService $searchService
    ) {}

    public function index(Request $request)
    {
        $searches = $this->searchService->listForOwner($request->user(), $request->per_page ?? 20);

        return SavedSearchResource::collection($searches);
    }

    public function store(StoreSavedSearchRequest $request)
    {
        $search = $this->searchService->createForOwner($request->user(), $request->validated());

        return response()->json([
            'message' => 'Qidiruv saqlandi',
            'data' => new SavedSearchResource($search),
        ], 201);
    }

    public function show(Request $request, int $id)
    {
        $search = $this->searchService->findOwnedOrFail($request->user(), $id);

        return new SavedSearchResource($search->load(['fromCity', 'toCity']));
    }

    public function update(UpdateSavedSearchRequest $request, int $id)
    {
        $search = $this->searchService->updateForOwner($request->user(), $id, $request->validated());

        return response()->json([
            'message' => 'Qidiruv yangilandi',
            'data' => new SavedSearchResource($search),
        ]);
    }

    public function destroy(Request $request, int $id)
    {
        $this->searchService->deleteForOwner($request->user(), $id);

        return response()->json(['message' => 'Qidiruv o\'chirildi']);
    }

    public function toggle(Request $request, int $id)
    {
        $search = $this->searchService->toggleActive($request->user(), $id);

        return response()->json([
            'message' => $search->is_active ? 'Qidiruv faollashtirildi' : 'Qidiruv to\'xtatildi',
            'data' => new SavedSearchResource($search),
        ]);
    }
}
