<?php
// app/Services/Search/SavedSearchService.php

namespace App\Services\LogiHub\SavedSearch;

use App\Models\SavedSearch;
use App\Repositories\Contracts\LogiHub\SavedSearch\SavedSearchRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class SavedSearchService
{
    public function __construct(
        protected SavedSearchRepositoryInterface $searches
    ) {}

    public function createForOwner(Model $owner, array $data): SavedSearch
    {
        $data['postable_type'] = $owner->getMorphClass();
        $data['postable_id'] = $owner->id;
        $data['is_active'] = true;

        return $this->searches->create($data);
    }

    public function updateForOwner(Model $owner, int $id, array $data): SavedSearch
    {
        $search = $this->findOwnedOrFail($owner, $id);

        $this->searches->update($search, $data);

        return $search->fresh();
    }

    public function deleteForOwner(Model $owner, int $id): void
    {
        $search = $this->findOwnedOrFail($owner, $id);

        $this->searches->delete($search);
    }

    public function toggleActive(Model $owner, int $id): SavedSearch
    {
        $search = $this->findOwnedOrFail($owner, $id);

        $this->searches->update($search, ['is_active' => !$search->is_active]);

        return $search->fresh();
    }

    public function findOwnedOrFail(Model $owner, int $id): SavedSearch
    {
        $search = $this->searches->findForOwner($owner, $id);

        if (!$search) {
            throw ValidationException::withMessages([
                'search' => ['Qidiruv topilmadi yoki sizga tegishli emas.'],
            ]);
        }

        return $search;
    }

    public function listForOwner(Model $owner, int $perPage = 20): LengthAwarePaginator
    {
        return $this->searches->paginateForOwner($owner, $perPage);
    }
}
