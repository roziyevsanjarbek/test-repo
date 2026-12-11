<?php

namespace App\Http\Resources\Job;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class VacancyCollection extends ResourceCollection
{
    protected bool $hide;

    public function __construct($resource, bool $hide = false)
    {
        parent::__construct($resource);

        $this->hide = $hide;
    }

    public function toArray(Request $request): array
    {
        return $this->collection
            ->map(fn ($vacancy) => (new VacancyResource($vacancy, $this->hide))
                ->toArray($request))
            ->all();
    }
}