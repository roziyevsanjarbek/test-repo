<?php

namespace App\Domain\Job\Support;

use App\Domain\Job\Enums\ApplicationDocumentStatus;
use App\Domain\Job\Enums\VacancyApplicationStatus;
use App\Domain\Job\Models\VacancyApplication;
use App\Domain\Job\Models\VacancyApplicationDocument;
use App\Domain\Job\Models\VacancyApplicationEvent;
use App\Domain\Job\Models\VacancyView;

/**
 * Per-vacancy hiring funnel for the vacancies list, in a fixed number of
 * queries however many vacancies are shown:
 * views → applications → reached the interview → hired, plus what needs the
 * carrier's attention (new, late, documents to review).
 */
class VacancyFunnel
{
    /**
     * @param  list<int>  $vacancyIds
     * @return array<int, array{views: int, applications: int, interviewed: int, hired: int,
     *     new: int, late: int, documents_to_review: int}>
     */
    public static function for(array $vacancyIds): array
    {
        $funnel = array_fill_keys($vacancyIds, [
            'views' => 0,
            'applications' => 0,
            'interviewed' => 0,
            'hired' => 0,
            'new' => 0,
            'late' => 0,
            'documents_to_review' => 0,
        ]);

        if ($vacancyIds === []) {
            return $funnel;
        }

        VacancyView::query()
            ->whereIn('vacancy_id', $vacancyIds)
            ->selectRaw('vacancy_id, count(*) as total')
            ->groupBy('vacancy_id')
            ->pluck('total', 'vacancy_id')
            ->each(function ($total, $vacancyId) use (&$funnel) {
                $funnel[$vacancyId]['views'] = (int) $total;
            });

        $applications = VacancyApplication::query()
            ->whereIn('vacancy_id', $vacancyIds)
            ->get(['id', 'vacancy_id', 'status', 'status_changed_at', 'applied_at', 'created_at']);

        if ($applications->isEmpty()) {
            return $funnel;
        }

        // Rejected or withdrawn after the interview still counts as interviewed.
        $interviewStages = array_map(
            fn (VacancyApplicationStatus $status) => $status->value,
            array_slice(VacancyApplicationStatus::pipeline(), VacancyApplicationStatus::INTERVIEW->position()),
        );
        $interviewed = VacancyApplicationEvent::query()
            ->whereIn('vacancy_application_id', $applications->modelKeys())
            ->whereIn('to_status', $interviewStages)
            ->distinct()
            ->pluck('vacancy_application_id')
            ->flip();

        $toReview = VacancyApplicationDocument::query()
            ->whereIn('vacancy_application_id', $applications->modelKeys())
            ->where('status', ApplicationDocumentStatus::UPLOADED)
            ->selectRaw('vacancy_application_id, count(*) as total')
            ->groupBy('vacancy_application_id')
            ->pluck('total', 'vacancy_application_id');

        foreach ($applications as $application) {
            $row = &$funnel[$application->vacancy_id];
            $status = $application->status;

            $row['applications']++;
            if (isset($interviewed[$application->id]) || in_array($status->value, $interviewStages, true)) {
                $row['interviewed']++;
            }
            if ($status === VacancyApplicationStatus::HIRED) {
                $row['hired']++;
            }
            if ($status === VacancyApplicationStatus::PENDING) {
                $row['new']++;
            }
            if ($application->isLate()) {
                $row['late']++;
            }
            $row['documents_to_review'] += (int) ($toReview[$application->id] ?? 0);
            unset($row);
        }

        return $funnel;
    }
}
