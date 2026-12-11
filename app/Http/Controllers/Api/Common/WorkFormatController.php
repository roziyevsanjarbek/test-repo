<?php

namespace App\Http\Controllers\Api\Common;

use App\Domain\Job\Models\WorkFormat;
use App\Http\Controllers\Controller;
use App\Http\Resources\Common\WorkFormatResource;
use Illuminate\Http\JsonResponse;

class WorkFormatController extends Controller
{
    public function index(): JsonResponse
    {
        $workFormats = WorkFormat::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        return $this->success(
            WorkFormatResource::collection($workFormats),
            'Work formats loaded successfully.'
        );
    }
}