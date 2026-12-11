<?php

namespace App\Http\Controllers\Api\CarrierAdmin;

use App\Domain\Carrier\Admin\AuditLog;
use App\Domain\Carrier\Admin\SendCarrierAnnouncement;
use App\Domain\Carrier\Models\Carrier;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Section 6: send a message to every carrier, to carriers of one status, or to chosen ones. */
class AnnouncementController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:2000'],
            'audience' => ['required', Rule::in(['all', 'status', 'carriers'])],
            'status' => ['required_if:audience,status', 'nullable', Rule::in([Carrier::STATUS_PENDING, Carrier::STATUS_APPROVED, Carrier::STATUS_REJECTED])],
            'carrier_ids' => ['required_if:audience,carriers', 'nullable', 'array', 'max:1000'],
            'carrier_ids.*' => ['integer', 'distinct'],
        ]);

        $audience = ['audience' => $data['audience'], 'status' => $data['status'] ?? null, 'carrier_ids' => $data['carrier_ids'] ?? null];
        $recipients = SendCarrierAnnouncement::recipients($audience)->count();
        if ($recipients === 0) {
            throw new ApiException('response.carrier_admin.no_recipients', [], 422);
        }

        $admin = $request->user(); // IziCarrier's own, or IziDriver's through the admin gateway
        SendCarrierAnnouncement::dispatch((int) $admin->getKey(), $data['title'], $data['message'], $audience, $admin->getMorphClass());
        AuditLog::ifCarrierAdmin('announcement.sent', null, [...$audience, 'title' => $data['title'], 'recipients' => $recipients]);

        return $this->success(['recipients' => $recipients], 'carrier_admin.done.announcement_queued', 202);
    }
}
