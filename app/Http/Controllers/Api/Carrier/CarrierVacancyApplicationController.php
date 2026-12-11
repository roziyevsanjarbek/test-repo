<?php

namespace App\Http\Controllers\Api\Carrier;

use App\Domain\Carrier\Drivers\DriverResumes;
use App\Domain\Job\Actions\Application\ChangeVacancyApplicationStatusAction;
use App\Domain\Job\Actions\Application\MoveApplicationAction;
use App\Domain\Job\Actions\Application\RequestApplicationDocumentsAction;
use App\Domain\Job\Actions\Application\ReviewApplicationDocumentAction;
use App\Domain\Job\Actions\Application\ScheduleInterviewAction;
use App\Domain\Job\Actions\Application\SendOfferAction;
use App\Domain\Job\Enums\ApplicationDocumentStatus;
use App\Domain\Job\Enums\InterviewFormat;
use App\Domain\Job\Enums\VacancyApplicationStatus;
use App\Domain\Job\Models\VacancyApplication;
use App\Domain\Job\Models\VacancyApplicationDocument;
use App\Domain\Job\Support\ApplicationDocumentFiles;
use App\Domain\Job\Support\ApplicationGuard;
use App\Domain\Job\Support\VacancyNotifier;
use App\Http\Controllers\Controller;
use App\Http\Requests\Driver\Carrier\Application\ChangeVacancyApplicationStatusRequest;
use App\Http\Requests\Job\Application\MoveApplicationRequest;
use App\Http\Requests\Job\Application\RejectApplicationRequest;
use App\Http\Requests\Job\Application\RequestApplicationDocumentsRequest;
use App\Http\Requests\Job\Application\ReviewApplicationDocumentRequest;
use App\Http\Requests\Job\Application\ScheduleInterviewRequest;
use App\Http\Requests\Job\Application\SendOfferRequest;
use App\Http\Resources\Job\VacancyApplicationEventResource;
use App\Http\Resources\Job\VacancyApplicationResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Throwable;

class CarrierVacancyApplicationController extends Controller
{
    public function __construct(
        protected ChangeVacancyApplicationStatusAction $changeStatusAction
    ) {}

    /**
     * Filters: vacancy_id, status (`invited` = interview), group (active | closed),
     * late=1, search. Each row carries its match score and document counts.
     */
    public function index(Request $request): JsonResponse
    {
        $query = $this->carrierApplications()
            ->with(['vacancy', 'driver.avatar'])
            ->withCount([
                'documents',
                'documents as documents_approved_count' => fn ($q) => $q->where('status', ApplicationDocumentStatus::APPROVED),
                'documents as documents_uploaded_count' => fn ($q) => $q->where('status', ApplicationDocumentStatus::UPLOADED),
            ])
            ->latest();

        if ($request->filled('vacancy_id')) {
            $query->where('vacancy_id', $request->integer('vacancy_id'));
        }

        if ($request->filled('status') && $status = $this->statusFilter($request->string('status')->toString())) {
            $query->where('status', $status);
        }

        if ($request->input('group') === 'active') {
            $query->whereNotIn('status', $this->finalStatuses());
        } elseif ($request->input('group') === 'closed') {
            $query->whereIn('status', [...$this->finalStatuses(), VacancyApplicationStatus::RESERVE->value]);
        }

        if ($request->boolean('late')) {
            $query->late();
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->get('search'));

            $query->where(function ($q) use ($search) {
                $q->whereHas('driver', function ($driverQuery) use ($search) {
                    $driverQuery->where('fio', 'like', "%{$search}%")
                        ->orWhere('phone_number', 'like', "%{$search}%")
                        ->orWhere('number', 'like', "%{$search}%");
                })->orWhereHas('vacancy', function ($vacancyQuery) use ($search) {
                    $vacancyQuery->where('title', 'like', "%{$search}%");
                });
            });
        }

        $applications = $query->paginate(
            min(max((int) $request->get('per_page', 15), 1), 100)
        );
        DriverResumes::on($applications->getCollection());

        return $this->responsePagination(
            $applications,
            VacancyApplicationResource::collection($applications->items()),
            'Applications loaded successfully.'
        );
    }

    /**
     * Kanban header: how many applications sit in each status, and how many
     * of them are late. Optional vacancy_id.
     */
    public function board(Request $request): JsonResponse
    {
        $scope = fn () => $this->carrierApplications()
            ->when($request->filled('vacancy_id'), fn ($q) => $q->where('vacancy_id', $request->integer('vacancy_id')));

        $counts = $scope()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $late = $scope()
            ->late()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statuses = collect(VacancyApplicationStatus::cases())->map(fn (VacancyApplicationStatus $status) => [
            'status' => $status->value,
            'count' => (int) ($counts[$status->value] ?? 0),
            'late' => (int) ($late[$status->value] ?? 0),
            'sla_hours' => $status->slaHours(),
            'is_final' => $status->isFinal(),
        ])->values();

        return $this->success([
            'statuses' => $statuses,
            'active' => $statuses->where('is_final', false)->where('status', '!=', VacancyApplicationStatus::RESERVE->value)->sum('count'),
            'late' => $statuses->sum('late'),
        ], 'Board loaded successfully.');
    }

    public function show(VacancyApplication $vacancyApplication): JsonResponse
    {
        if ($response = $this->forbiddenUnlessOwned($vacancyApplication)) {
            return $response;
        }

        return $this->success($this->present($vacancyApplication), 'Application loaded successfully.');
    }

    public function events(VacancyApplication $vacancyApplication): JsonResponse
    {
        if ($response = $this->forbiddenUnlessOwned($vacancyApplication)) {
            return $response;
        }

        return $this->success(
            VacancyApplicationEventResource::collection($vacancyApplication->events()->with('actor')->get()),
            'Events loaded successfully.'
        );
    }

    /** screening, documents, trial or reserve. */
    public function move(MoveApplicationRequest $request, VacancyApplication $vacancyApplication, MoveApplicationAction $move): JsonResponse
    {
        if ($response = $this->forbiddenUnlessOwned($vacancyApplication)) {
            return $response;
        }

        $application = $move->execute(
            $vacancyApplication,
            VacancyApplicationStatus::from($request->string('status')->toString()),
            $request->user('carrier'),
            $request->input('note'),
        );

        return $this->success($this->present($application), 'Application moved successfully.');
    }

    public function interview(ScheduleInterviewRequest $request, VacancyApplication $vacancyApplication, ScheduleInterviewAction $schedule): JsonResponse
    {
        if ($response = $this->forbiddenUnlessOwned($vacancyApplication)) {
            return $response;
        }

        $application = $schedule->execute(
            $vacancyApplication,
            $request->user('carrier'),
            Carbon::parse($request->input('at')),
            InterviewFormat::from($request->input('format')),
            $request->input('address'),
            $request->input('note'),
        );

        return $this->success($this->present($application), 'Interview scheduled successfully.');
    }

    public function requestDocuments(
        RequestApplicationDocumentsRequest $request,
        VacancyApplication $vacancyApplication,
        RequestApplicationDocumentsAction $requestDocuments,
        VacancyNotifier $notifier,
    ): JsonResponse {
        if ($response = $this->forbiddenUnlessOwned($vacancyApplication)) {
            return $response;
        }

        $requested = $requestDocuments->execute($vacancyApplication, $request->input('types'));
        if ($requested->isNotEmpty()) {
            $notifier->documentsRequested($vacancyApplication, $requested->count());
        }

        return $this->success($this->present($vacancyApplication), 'Documents requested successfully.');
    }

    public function reviewDocument(
        ReviewApplicationDocumentRequest $request,
        VacancyApplication $vacancyApplication,
        VacancyApplicationDocument $document,
        ReviewApplicationDocumentAction $review,
    ): JsonResponse {
        if ($response = $this->forbiddenUnlessOwned($vacancyApplication)) {
            return $response;
        }

        abort_if((int) $document->vacancy_application_id !== (int) $vacancyApplication->id, 404, 'Document not found');

        $review->execute(
            $document,
            $request->user('carrier'),
            ApplicationDocumentStatus::from($request->input('status')),
            $request->input('comment'),
        );

        return $this->success($this->present($vacancyApplication), 'Document reviewed successfully.');
    }

    public function offer(SendOfferRequest $request, VacancyApplication $vacancyApplication, SendOfferAction $sendOffer): JsonResponse
    {
        if ($response = $this->forbiddenUnlessOwned($vacancyApplication)) {
            return $response;
        }

        $application = $sendOffer->execute($vacancyApplication, $request->user('carrier'), $request->validated());

        return $this->success($this->present($application), 'Offer sent successfully.');
    }

    public function reject(RejectApplicationRequest $request, VacancyApplication $vacancyApplication, MoveApplicationAction $move): JsonResponse
    {
        if ($response = $this->forbiddenUnlessOwned($vacancyApplication)) {
            return $response;
        }

        $reason = $request->string('reason')->toString();
        $application = $move->execute(
            $vacancyApplication,
            VacancyApplicationStatus::REJECTED,
            $request->user('carrier'),
            $reason,
            ['rejection_reason' => $reason],
        );

        return $this->success($this->present($application), 'Application rejected successfully.');
    }

    /** The former two-answer endpoint (invited / rejected), kept for current clients. */
    public function changeStatus(
        ChangeVacancyApplicationStatusRequest $request,
        VacancyApplication $vacancyApplication
    ): JsonResponse {
        $carrier = auth('carrier')->user();

        try {
            $updated = $this->changeStatusAction->execute(
                vacancyApplication: $vacancyApplication,
                carrier: $carrier,
                status: $request->string('status')->toString(),
                rejection_reason: $request->input('rejection_reason')
            );

            return $this->success(
                VacancyApplicationResource::make($updated),
                'Application status updated successfully.'
            );
        } catch (Throwable $e) {
            if ($e->getCode() === 403 || $e instanceof \Illuminate\Auth\Access\AuthorizationException) {
                return $this->error('Forbidden.', 403);
            }

            throw $e;
        }
    }

    /** Everything the candidate drawer shows, plus warnings for the carrier. */
    private function present(VacancyApplication $application): VacancyApplicationResource
    {
        $application = $application->fresh()->load([
            'vacancy',
            'driver.avatar',
            'documents',
            'events.actor',
        ]);
        DriverResumes::on($application);
        ApplicationDocumentFiles::on($application->documents);

        $elsewhere = ApplicationGuard::employedElsewhere($application->driver_id, $application->vacancy->carrier_id);
        $application->warnings = $elsewhere ? [[
            'code' => 'employed_elsewhere',
            'carrier_id' => $elsewhere->carrier_id,
            'carrier_name' => $elsewhere->carrier?->company_name,
            'started_at' => $elsewhere->started_at?->format('Y-m-d'),
        ]] : [];

        return VacancyApplicationResource::make($application);
    }

    private function carrierApplications(): Builder
    {
        $carrierId = auth('carrier')->id();

        return VacancyApplication::query()->whereHas('vacancy', fn ($q) => $q->where('carrier_id', $carrierId));
    }

    private function forbiddenUnlessOwned(VacancyApplication $application): ?JsonResponse
    {
        $application->loadMissing('vacancy');

        return (int) $application->vacancy?->carrier_id === (int) auth('carrier')->id()
            ? null
            : $this->error('Forbidden.', 403);
    }

    private function statusFilter(string $value): ?string
    {
        if ($value === VacancyApplicationStatus::LEGACY_INVITED) {
            return VacancyApplicationStatus::INTERVIEW->value;
        }

        return VacancyApplicationStatus::tryFrom($value)?->value;
    }

    /** @return list<string> */
    private function finalStatuses(): array
    {
        return collect(VacancyApplicationStatus::cases())
            ->filter(fn (VacancyApplicationStatus $status) => $status->isFinal())
            ->map(fn (VacancyApplicationStatus $status) => $status->value)
            ->values()
            ->all();
    }
}
