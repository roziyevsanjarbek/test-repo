<?php

namespace App\Domain\Job\Support;

use App\Domain\Job\Models\VacancyApplication;

/**
 * How well an applicant fits the vacancy's requirements, out of 100:
 * licence categories 50, experience 30, rating 20.
 *
 * A driver who has not filled in their licence categories gets no score
 * (null) rather than a misleading low one.
 */
class ApplicationMatchScore
{
    private const LICENSE_POINTS = 50;

    private const EXPERIENCE_POINTS = 30;

    private const RATING_POINTS = 20;

    /** Ratings at or below this give no points; 5.0 gives all of them. */
    private const RATING_FLOOR = 3.5;

    /**
     * Expects `vacancy` and `driver` loaded, with DriverResumes::attach() run on them.
     *
     * @return array{score: int|null, license_match: bool|null, missing_licenses: list<string>,
     *     experience_years: int, rating: float|null}
     */
    public static function for(VacancyApplication $application): array
    {
        $vacancy = $application->vacancy;
        $driver = $application->driver;
        $resume = $driver?->resume; // DriverResumeData, put there by DriverResumes::attach()

        $required = array_values($vacancy?->license_categories ?? []);
        $held = $resume?->licenseCategories;
        $missing = $held === null ? $required : array_values(array_diff($required, $held));
        $licenseMatch = $required === [] ? true : ($held === null ? null : $missing === []);

        $experience = (int) ($resume?->experienceYears ?? 0);
        $minExperience = (int) ($vacancy?->min_experience_years ?? 0);

        $rating = $driver?->rating_avg !== null ? round((float) $driver->rating_avg, 1) : null;

        if ($licenseMatch === null) {
            $score = null;
        } else {
            $score = ($licenseMatch ? self::LICENSE_POINTS : 0)
                + (int) round(self::EXPERIENCE_POINTS * ($minExperience === 0 ? 1 : min($experience / $minExperience, 1)))
                + self::ratingPoints($rating);
        }

        return [
            'score' => $score,
            'license_match' => $licenseMatch,
            'missing_licenses' => $missing,
            'experience_years' => $experience,
            'rating' => $rating,
        ];
    }

    /** An unrated driver gets half the points. */
    private static function ratingPoints(?float $rating): int
    {
        if ($rating === null) {
            return intdiv(self::RATING_POINTS, 2);
        }

        $share = ($rating - self::RATING_FLOOR) / (5 - self::RATING_FLOOR);

        return (int) round(self::RATING_POINTS * max(0, min($share, 1)));
    }
}
