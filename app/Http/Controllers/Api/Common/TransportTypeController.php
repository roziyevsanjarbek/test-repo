<?php

namespace App\Http\Controllers\Api\Common;

use App\Domain\Job\Models\TransportType;
use App\Http\Controllers\Controller;
use App\Http\Resources\Common\TransportTypeResource;
use Illuminate\Http\JsonResponse;

class TransportTypeController extends Controller
{
    public function index(): JsonResponse
    {
        $transportTypes = TransportType::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
        return $this->success(
            TransportTypeResource::collection($transportTypes),
            'Transport types loaded successfully.'
        );
    }
}