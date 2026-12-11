<?php

namespace App\Http\Controllers\Api\Shared;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * "My notifications" — one controller for all three guards (Driver, Carrier,
 * Admin). The guard comes from the route (`defaults('guard', ...)`
 * in routes/api/notifications.php), never guessed from the token.
 *
 * `?filter=cargo` narrows the list to what the notification is about — the
 * `notifiable` morph is the category (`cargo`, `service`, `transport_offer`,
 * `trip_declaration`, `driver`, ...), comma-separated for several. The
 * Driver app's older `?notifiable_type=` is still accepted.
 *
 * Response shapes are the ones the Driver app already consumes.
 *
 * @OA\Tag(
 *     name="Notifications",
 *     description="Notifications of the authenticated Driver / Carrier / Admin"
 * )
 */
class NotificationController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/{guard}/notifications",
     *     summary="List my notifications",
     *     tags={"Notifications"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="guard", in="path", required=true, @OA\Schema(type="string", enum={"driver","carrier","admin"})),
     *     @OA\Parameter(name="filter", in="query", required=false, description="What the notification is about, e.g. `cargo_trip_job`. Comma-separated for several: `cargo_trip_job,service`.", @OA\Schema(type="string", example="cargo_trip_job")),
     *     @OA\Response(response=200, description="Paginated notifications, newest first"),
     *     @OA\Response(response=401, description="Unauthenticated")
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $notifications = $this->forRecipient($request)
            ->latest()
            ->paginate(20);

        return response()->json($notifications);
    }

    /**
     * @OA\Get(
     *     path="/api/{guard}/notifications/undercount",
     *     summary="Unread notification counts, grouped by type",
     *     tags={"Notifications"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="guard", in="path", required=true, @OA\Schema(type="string", enum={"driver","carrier","admin"})),
     *     @OA\Parameter(name="filter", in="query", required=false, @OA\Schema(type="string", example="cargo_trip_job")),
     *     @OA\Response(
     *         response=200,
     *         description="Unread counts",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="data", type="array", @OA\Items(
     *                 @OA\Property(property="service", type="string", example="cargo_offer_received"),
     *                 @OA\Property(property="count", type="integer", example=2)
     *             )),
     *             @OA\Property(property="total", type="integer", example=5)
     *         )
     *     )
     * )
     */
    public function undercount(Request $request): JsonResponse
    {
        $notifications = $this->forRecipient($request)
            ->select('type as service', DB::raw('COUNT(*) as count'))
            ->where('is_read', false)
            ->groupBy('type')
            ->get();

        return response()->json([
            'status' => true,
            'data' => $notifications,
            'total' => $notifications->sum('count'),
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/{guard}/notifications/{id}",
     *     summary="Show one notification (marks it as read)",
     *     tags={"Notifications"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="guard", in="path", required=true, @OA\Schema(type="string", enum={"driver","carrier","admin"})),
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="The notification"),
     *     @OA\Response(response=404, description="Not found")
     * )
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $notification = $this->findOwned($request, $id);

        if (! $notification) {
            return $this->notFound();
        }

        $this->markRead($notification);

        return response()->json($notification);
    }

    /**
     * @OA\Put(
     *     path="/api/{guard}/notifications/{id}",
     *     summary="Mark one notification as read",
     *     tags={"Notifications"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="guard", in="path", required=true, @OA\Schema(type="string", enum={"driver","carrier","admin"})),
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Marked as read"),
     *     @OA\Response(response=404, description="Not found")
     * )
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $notification = $this->findOwned($request, $id);

        if (! $notification) {
            return $this->notFound();
        }

        $this->markRead($notification);

        return $this->markedAsRead();
    }

    /**
     * @OA\Post(
     *     path="/api/{guard}/notifications/mark-all-as-read",
     *     summary="Mark all (or all filtered) notifications as read",
     *     tags={"Notifications"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="guard", in="path", required=true, @OA\Schema(type="string", enum={"driver","carrier","admin"})),
     *     @OA\Parameter(name="filter", in="query", required=false, @OA\Schema(type="string", example="cargo_trip_job")),
     *     @OA\Response(response=200, description="Marked as read")
     * )
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        $this->forRecipient($request)
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => now()]);

        return $this->markedAsRead();
    }

    /**
     * Marks every notification of one `type` as read. `approve_service`
     * and `reject_service` are one badge in the Driver app, so either
     * clears both.
     *
     * @OA\Post(
     *     path="/api/{guard}/notifications/mark-as-read/{type}",
     *     summary="Mark all notifications of one type as read",
     *     tags={"Notifications"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="guard", in="path", required=true, @OA\Schema(type="string", enum={"driver","carrier","admin"})),
     *     @OA\Parameter(name="type", in="path", required=true, @OA\Schema(type="string", example="cargo_offer_received")),
     *     @OA\Response(response=200, description="Marked as read")
     * )
     */
    public function markAllAsReadByType(Request $request, string $type): JsonResponse
    {
        $types = in_array($type, ['approve_service', 'reject_service'], true)
            ? ['approve_service', 'reject_service']
            : [$type];

        $this->recipientQuery($request)
            ->whereIn('type', $types)
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => now()]);

        return $this->markedAsRead();
    }

    private function recipient(Request $request): Model
    {
        return $request->user($request->route('guard')) ?? abort(401, 'Unauthenticated.');
    }

    private function recipientQuery(Request $request): Builder
    {
        $recipient = $this->recipient($request);

        return Notification::query()
            ->where('recipient_type', $recipient->getMorphClass())
            ->where('recipient_id', $recipient->getKey());
    }

    /**
     * The recipient's notifications, narrowed by `?filter=` when given.
     */
    private function forRecipient(Request $request): Builder
    {
        $filter = (string) $request->query('filter', $request->query('notifiable_type', ''));
        $types = array_values(array_filter(array_map('trim', explode(',', $filter))));

        return $this->recipientQuery($request)
            ->when($types, fn (Builder $q) => $q->whereIn('notifiable_type', $types));
    }

    private function findOwned(Request $request, int $id): ?Notification
    {
        return $this->recipientQuery($request)->whereKey($id)->first();
    }

    private function markRead(Notification $notification): void
    {
        if (! $notification->is_read) {
            $notification->update(['is_read' => true, 'read_at' => now()]);
        }
    }

    private function markedAsRead(): JsonResponse
    {
        return response()->json([
            'message' => [
                'key' => 'response.notification.marked_as_read',
                'params' => [],
            ],
        ]);
    }

    private function notFound(): JsonResponse
    {
        return response()->json([
            'status' => false,
            'message' => 'Notification not found',
        ], 404);
    }
}
