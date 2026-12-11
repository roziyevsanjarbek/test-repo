<?php

namespace App\Repositories\Contracts\LogiHub\SavedSearch;

use App\Models\SavedSearch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

interface SavedSearchRepositoryInterface
{
    public function create(array $data): SavedSearch;

    public function update(SavedSearch $search, array $data): bool;

    public function delete(SavedSearch $search): bool;

    public function findForOwner(Model $owner, int $id): ?SavedSearch;

    public function paginateForOwner(Model $owner, int $perPage): LengthAwarePaginator;
}
