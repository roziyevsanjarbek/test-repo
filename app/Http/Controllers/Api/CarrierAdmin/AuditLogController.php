<?php

namespace App\Http\Controllers\Api\CarrierAdmin;

use App\Domain\Carrier\Admin\AuditLog;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Section 12: who did what and when, newest first. */
class AuditLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'admin_id' => ['nullable', 'integer'],
            'action' => ['nullable', 'string', 'max:64'],
            'subject_type' => ['nullable', 'string', 'max:64'],
            'subject_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $page = AuditLog::query()
            ->when($filters['admin_id'] ?? null, fn ($q, $v) => $q->where('carrier_admin_id', $v))
            ->when($filters['action'] ?? null, fn ($q, $v) => $q->where('action', 'like', $v.'%'))
            ->when($filters['subject_type'] ?? null, fn ($q, $v) => $q->where('subject_type', $v))
            ->when($filters['subject_id'] ?? null, fn ($q, $v) => $q->where('subject_id', $v))
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->where('created_at', '>=', $v))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->where('created_at', '<', now()->parse($v)->addDay()->startOfDay()))
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 50);

        return $this->responsePagination($page, collect($page->items())->map(fn (AuditLog $log) => [
            'id' => $log->id,
            'admin' => ['id' => $log->carrier_admin_id, 'name' => $log->admin_name],
            'action' => $log->action,
            'subject' => $log->subject_type ? ['type' => $log->subject_type, 'id' => $log->subject_id] : null,
            'changes' => $log->changes,
            'ip' => $log->ip,
            'created_at' => $log->created_at?->toIso8601String(),
        ])->all());
    }
}
