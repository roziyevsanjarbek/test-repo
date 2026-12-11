<?php

namespace App\Repositories\LogiHub\SavedSearch;

use App\Models\SavedSearch;
use App\Repositories\Contracts\LogiHub\SavedSearch\SavedSearchRepositoryInterface;
use Illuminate\Database\Eloquent\Model;
use \Illuminate\Pagination\LengthAwarePaginator;
class SavedSearchRepository implements SavedSearchRepositoryInterface
{

    public function create(array $data): SavedSearch
    {
        return SavedSearch::query()->create($data);
    }

    public function update(SavedSearch $search, array $data): bool
    {
        return $search->update($data);
    }

    public function delete(SavedSearch $search): bool
    {
        return $search->delete();
    }

    public function findForOwner(Model $owner, int $id): ?SavedSearch
    {
        return SavedSearch::query()
            ->where('postable_type', $owner->getMorphClass())
            ->where('postable_id', $owner->id)
            ->find($id);
    }

    public function paginateForOwner(Model $owner, int $perPage): LengthAwarePaginator
    {
        return SavedSearch::query()
            ->where('postable_type', $owner->getMorphClass())
            ->where('postable_id', $owner->id)
            ->latest()
            ->paginate($perPage);
    }
}
