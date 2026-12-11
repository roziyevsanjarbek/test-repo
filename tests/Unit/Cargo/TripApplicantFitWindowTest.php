<?php

namespace Tests\Unit\Cargo;

use App\Domain\Cargo\Support\TripApplicantFit;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

/** The date logic behind "busy on these dates": no database, no app. */
class TripApplicantFitWindowTest extends TestCase
{
    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    private static function at(string $time): CarbonImmutable
    {
        return CarbonImmutable::parse($time);
    }

    public function test_overlapping_trips_clash(): void
    {
        $a = TripApplicantFit::window(self::at('2026-12-12 08:00'), self::at('2026-12-14 18:00'));
        $b = TripApplicantFit::window(self::at('2026-12-14 09:00'), self::at('2026-12-15 09:00'));

        $this->assertTrue(TripApplicantFit::overlaps($a, $b));
        $this->assertTrue(TripApplicantFit::overlaps($b, $a));
    }

    public function test_back_to_back_trips_far_apart_do_not_clash(): void
    {
        $a = TripApplicantFit::window(self::at('2026-12-12 08:00'), self::at('2026-12-13 08:00'));
        $b = TripApplicantFit::window(self::at('2026-12-16 08:00'), self::at('2026-12-17 08:00'));

        $this->assertFalse(TripApplicantFit::overlaps($a, $b));
    }

    public function test_a_trip_without_unloading_lasts_a_day(): void
    {
        [$from, $to] = TripApplicantFit::window(self::at('2026-12-12 08:00'), null);

        $this->assertEquals(self::at('2026-12-13 08:00'), $to);
        $this->assertEquals(self::at('2026-12-12 08:00'), $from);
    }

    public function test_an_undated_trip_clashes_with_anything(): void
    {
        $undated = TripApplicantFit::window(null, null);
        $dated = TripApplicantFit::window(self::at('2026-12-12 08:00'), self::at('2026-12-13 08:00'));

        $this->assertTrue(TripApplicantFit::overlaps($undated, $dated));
        $this->assertTrue(TripApplicantFit::overlaps($dated, $undated));
    }

    public function test_a_started_trip_lasts_until_now_past_its_planned_end(): void
    {
        CarbonImmutable::setTestNow(self::at('2026-12-20 12:00'));
        $late = TripApplicantFit::window(self::at('2026-12-10 08:00'), self::at('2026-12-12 08:00'), started: true);
        $today = TripApplicantFit::window(self::at('2026-12-20 10:00'), null);

        $this->assertTrue(TripApplicantFit::overlaps($late, $today));
    }

    public function test_unloading_before_loading_is_ignored(): void
    {
        [, $to] = TripApplicantFit::window(self::at('2026-12-12 08:00'), self::at('2026-12-10 08:00'));

        $this->assertEquals(self::at('2026-12-13 08:00'), $to);
    }
}
