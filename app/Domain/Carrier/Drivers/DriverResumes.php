<?php

namespace App\Domain\Carrier\Drivers;

use App\Contracts\Drivers\DriverDirectory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Puts each driver's resume (DriverDirectory D6) on its DriverProfile as the
 * `resume` relation, in one call for a whole list — what
 * `->with('driver.resume')` used to do.
 */
class DriverResumes
{
    public function __construct(private readonly DriverDirectory $drivers) {}

    /**
     * @param  Model|iterable<Model>|null  $models  DriverProfiles, or models
     *                                              with a loaded `driver`
     */
    public function attach(Model|iterable|null $models): void
    {
        $profiles = [];
        foreach ($models instanceof Model ? [$models] : ($models ?? []) as $model) {
            $profile = $model instanceof DriverProfile ? $model : ($model->relationLoaded('driver') ? $model->driver : null);
            if ($profile instanceof DriverProfile) {
                $profiles[] = $profile;
            }
        }
        if ($profiles === []) {
            return;
        }

        $resumes = $this->drivers->resumes(array_map(fn (DriverProfile $p) => (int) $p->id, $profiles));
        foreach ($profiles as $profile) {
            $profile->setRelation('resume', $resumes[(int) $profile->id] ?? null);
        }
    }

    /** @param  Collection<int, Model>  $models */
    public static function on(Model|iterable|null $models): void
    {
        app(self::class)->attach($models);
    }
}
