<?php

namespace App\Domain\Job\Enums;

/**
 * Hiring pipeline of a vacancy application:
 * pending → screening → interview → documents → (trial) → offer → hired.
 * An active application can also be rejected, withdrawn or put in reserve.
 */
enum VacancyApplicationStatus: string
{
    case PENDING = 'pending';
    case SCREENING = 'screening';
    case INTERVIEW = 'interview';
    case DOCUMENTS = 'documents';
    case TRIAL = 'trial';
    case OFFER = 'offer';
    case HIRED = 'hired';

    case REJECTED = 'rejected';
    case WITHDRAWN = 'withdrawn';
    case RESERVE = 'reserve';

    /** Before the pipeline, the carrier's only answer was `invited`. */
    public const LEGACY_INVITED = 'invited';

    /**
     * @return list<self> the pipeline stages in order
     */
    public static function pipeline(): array
    {
        return [
            self::PENDING,
            self::SCREENING,
            self::INTERVIEW,
            self::DOCUMENTS,
            self::TRIAL,
            self::OFFER,
            self::HIRED,
        ];
    }

    public static function fromInput(string $value): self
    {
        return $value === self::LEGACY_INVITED ? self::INTERVIEW : self::from($value);
    }

    /** Position in the pipeline; null for rejected, withdrawn and reserve. */
    public function position(): ?int
    {
        $index = array_search($this, self::pipeline(), true);

        return $index === false ? null : $index;
    }

    /**
     * Hours an application may stay in this stage before it counts as late;
     * null where no one is expected to act.
     */
    public function slaHours(): ?int
    {
        return match ($this) {
            self::PENDING => 24,
            self::SCREENING => 48,
            self::INTERVIEW => 72,
            self::DOCUMENTS => 96,
            self::TRIAL => 120,
            self::OFFER => 72,
            default => null,
        };
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::HIRED, self::REJECTED, self::WITHDRAWN], true);
    }

    public function isActive(): bool
    {
        return ! $this->isFinal();
    }

    /**
     * Whether the status itself allows the move. Who may make it (only the
     * driver withdraws or accepts an offer) is checked by the actions.
     *
     * - stages move forward only, skipping is allowed;
     * - hired is reached from offer only;
     * - any active application can be rejected or withdrawn;
     * - reserve is left for any stage before hired.
     */
    public function canMoveTo(self $to): bool
    {
        if ($this->isFinal() || $to === $this) {
            return false;
        }

        if ($to === self::REJECTED || $to === self::WITHDRAWN) {
            return true;
        }

        if ($to === self::HIRED) {
            return $this === self::OFFER;
        }

        if ($to === self::RESERVE || $this === self::RESERVE) {
            return $to !== self::PENDING;
        }

        return $to->position() > $this->position();
    }
}
