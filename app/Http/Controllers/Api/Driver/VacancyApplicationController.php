<?php

namespace App\Http\Controllers\Api\Driver;

use App\Domain\Carrier\Drivers\DriverProfile;
use App\Domain\Job\Actions\Application\RespondToOfferAction;
use App\Domain\Job\Actions\Application\UploadApplicationDocumentAction;
use App\Domain\Job\Actions\Application\WithdrawApplicationAction;
use App\Domain\Job\Enums\VacancyApplicationStatus;
use App\Domain\Job\Models\Vacancy;
use App\Domain\Job\Models\VacancyApplication;
use App\Domain\Job\Models\VacancyApplicationDocument;
use App\Domain\Job\Models\VacancyApplicationEvent;
use App\Domain\Job\Support\ApplicationDocumentFiles;
use App\Domain\Job\Support\VacancyNotifier;
use App\Http\Controllers\Controller;
use App\Http\Requests\Job\Application\UploadApplicationDocumentRequest;
use App\Http\Resources\Job\VacancyApplicationResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VacancyApplicationController extends Controller
{
    private const PER_PAGE_MIN = 1;

    private const PER_PAGE_MAX = 100;

    private const DEFAULT_PER_PAGE = 15;

    /** Filters: status (`invited` = interview), group (active | closed), vacancy_id, search. */
    public function index(Request $request): JsonResponse
    {
        $driver = $this->driver();
        $status = $request->filled('status') ? $this->statusFilter((string) $request->get('status')) : null;
        $final = array_values(array_map(
            fn (VacancyApplicationStatus $status) => $status->value,
            array_filter(VacancyApplicationStatus::cases(), fn (VacancyApplicationStatus $status) => $status->isFinal()),
        ));

        $applications = VacancyApplication::query()
            ->with(['vacancy.carrier'])
            ->withCount([
                'documents',
                'documents as documents_approved_count' => fn ($q) => $q->where('status', 'approved'),
                'documents as documents_uploaded_count' => fn ($q) => $q->where('status', 'uploaded'),
                // what the driver still has to send: requested or returned
                'documents as documents_pending_count' => fn ($q) => $q->whereIn('status', ['requested', 'returned']),
            ])
            ->where('driver_id', $driver->id)
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($request->input('group') === 'active', fn ($query) => $query->whereNotIn('status', $final))
            ->when($request->input('group') === 'closed', fn ($query) => $query->whereIn('status', $final))
            ->when($request->filled('vacancy_id'), function ($query) use ($request) {
                $query->where('vacancy_id', $request->integer('vacancy_id'));
            })
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->get('search'));

                $query->whereHas('vacancy', function ($vacancyQuery) use ($search) {
                    $vacancyQuery->where('title', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate($this->perPage($request));

        return $this->responsePagination(
            paginator: $applications,
            data: VacancyApplicationResource::collection($applications),
            message: 'Applications loaded successfully.'
        );
    }

    /**
     * Applies to a published vacancy. A driver who withdrew may apply again:
     * the same application goes back to pending.
     */
    public function store(Request $request, Vacancy $vacancy, VacancyNotifier $notifier): JsonResponse
    {
        $driver = $this->driver();
        if ($vacancy->status !== Vacancy::STATUS_PUBLISHED) {
            return $this->error('Vacancy is not published.', 422);
        }

        $validated = $request->validate([
            'message' => ['nullable', 'string', 'max:5000'],
        ]);

        $existing = VacancyApplication::query()
            ->where('vacancy_id', $vacancy->id)
            ->where('driver_id', $driver->id)
            ->first();

        if ($existing && $existing->status !== VacancyApplicationStatus::WITHDRAWN) {
            return $this->error(
                'You have already applied for this vacancy.',
                409
            );
        }

        $attributes = [
            'status' => VacancyApplicationStatus::PENDING,
            'status_changed_at' => now(),
            'message' => $validated['message'] ?? null,
            'rejection_reason' => null,
            'applied_at' => now(),
        ];

        $from = $existing?->status;
        $application = $existing
            ? tap($existing)->update($attributes)
            : VacancyApplication::create(['vacancy_id' => $vacancy->id, 'driver_id' => $driver->id, ...$attributes]);

        VacancyApplicationEvent::record($application, $from, VacancyApplicationStatus::PENDING, $driver);

        $notifier->applicationReceived($application);

        return $this->success(
            new VacancyApplicationResource($application->load(['vacancy.carrier'])),
            'Application submitted successfully.',
            201
        );
    }

    /** The application with its timeline, requested documents, interview and offer. */
    public function show(VacancyApplication $vacancyApplication): JsonResponse
    {
        if ($response = $this->ensureOwner($vacancyApplication)) {
            return $response;
        }

        return $this->success($this->present($vacancyApplication), 'Application loaded successfully.');
    }

    public function update(Request $request, VacancyApplication $vacancyApplication): JsonResponse
    {
        if ($response = $this->ensureOwner($vacancyApplication)) {
            return $response;
        }

        $validated = $request->validate([
            'message' => ['nullable', 'string', 'max:5000'],
        ]);

        $vacancyApplication->update([
            'message' => $validated['message'] ?? null,
        ]);

        return $this->success(
            new VacancyApplicationResource($vacancyApplication->fresh()->load(['vacancy.carrier'])),
            'Application updated successfully.'
        );
    }

    /** Kept for current app versions: the application is withdrawn, not deleted. */
    public function destroy(VacancyApplication $vacancyApplication, WithdrawApplicationAction $withdraw): JsonResponse
    {
        if ($response = $this->ensureOwner($vacancyApplication)) {
            return $response;
        }

        if ($vacancyApplication->status->isActive()) {
            $withdraw->execute($vacancyApplication, $this->driver());
        }

        return $this->success(
            null,
            'Application withdrawn successfully.'
        );
    }

    public function withdraw(Request $request, VacancyApplication $vacancyApplication, WithdrawApplicationAction $withdraw): JsonResponse
    {
        if ($response = $this->ensureOwner($vacancyApplication)) {
            return $response;
        }

        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $application = $withdraw->execute($vacancyApplication, $this->driver(), $validated['note'] ?? null);

        return $this->success($this->present($application), 'Application withdrawn successfully.');
    }

    /** Answers a document request with a new file or one of the driver's own documents. */
    public function uploadDocument(
        UploadApplicationDocumentRequest $request,
        VacancyApplication $vacancyApplication,
        VacancyApplicationDocument $document,
        UploadApplicationDocumentAction $upload,
    ): JsonResponse {
        if ($response = $this->ensureOwner($vacancyApplication)) {
            return $response;
        }
        abort_if((int) $document->vacancy_application_id !== (int) $vacancyApplication->id, 404, 'Document not found');

        $file = $request->hasFile('file') ? $request->file('file') : $request->integer('driver_file_id');

        $upload->execute($document, $this->driver(), $file);

        return $this->success($this->present($vacancyApplication), 'Document uploaded successfully.');
    }

    public function acceptOffer(Request $request, VacancyApplication $vacancyApplication, RespondToOfferAction $respond): JsonResponse
    {
        return $this->respondToOffer($request, $vacancyApplication, $respond, true);
    }

    public function declineOffer(Request $request, VacancyApplication $vacancyApplication, RespondToOfferAction $respond): JsonResponse
    {
        return $this->respondToOffer($request, $vacancyApplication, $respond, false);
    }

    private function respondToOffer(Request $request, VacancyApplication $application, RespondToOfferAction $respond, bool $accept): JsonResponse
    {
        if ($response = $this->ensureOwner($application)) {
            return $response;
        }

        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $application = $respond->execute($application, $this->driver(), $accept, $validated['note'] ?? null);

        return $this->success(
            $this->present($application),
            $accept ? 'Offer accepted successfully.' : 'Offer declined successfully.'
        );
    }

    private function present(VacancyApplication $application): VacancyApplicationResource
    {
        $application = $application->fresh()->load(['vacancy.carrier', 'documents', 'events.actor']);
        ApplicationDocumentFiles::on($application->documents);

        return VacancyApplicationResource::make($application);
    }

    /** Not memoized: the router keeps one controller instance across requests. */
    private function driver(): DriverProfile
    {
        return DriverProfile::current();
    }

    private function ensureOwner(VacancyApplication $vacancyApplication): ?JsonResponse
    {
        if ($vacancyApplication->driver_id !== $this->driver()->id) {
            return $this->error('Forbidden.', 403);
        }

        return null;
    }

    private function statusFilter(string $value): ?string
    {
        return $value === VacancyApplicationStatus::LEGACY_INVITED
            ? VacancyApplicationStatus::INTERVIEW->value
            : VacancyApplicationStatus::tryFrom($value)?->value;
    }

    private function perPage(Request $request): int
    {
        return min(
            max(
                (int) $request->get('per_page', self::DEFAULT_PER_PAGE),
                self::PER_PAGE_MIN
            ),
            self::PER_PAGE_MAX
        );
    }
}
