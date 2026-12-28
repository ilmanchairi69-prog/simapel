<?php

declare(strict_types=1);

namespace App\Domain\Training;

/**
 * Status administrasi pelatihan (K5). Final tidak dapat kembali menjadi Draft.
 */
enum TrainingStatus: string
{
    case Draft = 'draft';
    case Final = 'final';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Final => 'Final',
        };
    }

    /**
     * State machine linear untuk status pelatihan:
     * Draft -> Final (final, tidak dapat kembali ke Draft).
     *
     * @return list<self>
     */
    public function allowedNextStatuses(): array
    {
        return match ($this) {
            self::Draft => [self::Draft, self::Final],
            self::Final => [self::Final],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedNextStatuses(), true);
    }
}
