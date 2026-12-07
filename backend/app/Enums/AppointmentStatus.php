<?php

namespace App\Enums;

enum AppointmentStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case CheckedIn = 'checked_in';
    case Serving = 'serving';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Rejected = 'rejected';
    case NoShow = 'no_show';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Confirmed => 'Confirmed',
            self::CheckedIn => 'Checked-in',
            self::Serving => 'Serving',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
            self::Rejected => 'Rejected',
            self::NoShow => 'No-show',
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [
            self::Completed,
            self::Cancelled,
            self::Rejected,
            self::NoShow,
        ], true);
    }

    public function isBlockingSlot(): bool
    {
        return in_array($this, self::blockingStatuses(), true);
    }

    /**
     * @return list<self>
     */
    public static function blockingStatuses(): array
    {
        return [
            self::Pending,
            self::Confirmed,
            self::CheckedIn,
            self::Serving,
        ];
    }

    /**
     * @return list<string>
     */
    public static function blockingValues(): array
    {
        return array_map(
            static fn (self $status): string => $status->value,
            self::blockingStatuses(),
        );
    }

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Confirmed, self::Rejected, self::Cancelled],
            self::Confirmed => [self::CheckedIn, self::Cancelled, self::NoShow],
            self::CheckedIn => [self::Serving, self::Cancelled, self::NoShow],
            self::Serving => [self::Completed],
            self::Completed, self::Cancelled, self::Rejected, self::NoShow => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }
}
