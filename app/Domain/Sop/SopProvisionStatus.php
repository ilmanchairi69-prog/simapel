<?php

declare(strict_types=1);

namespace App\Domain\Sop;

enum SopProvisionStatus: string
{
    case Draf = 'draf';
    case Berlaku = 'berlaku';
    case Diganti = 'diganti';

    public function label(): string
    {
        return match ($this) {
            self::Draf => 'Draf',
            self::Berlaku => 'Berlaku',
            self::Diganti => 'Diganti',
        };
    }

    /**
     * Versi yang pernah berlaku dan masih menentukan tanggal sebelum digantikan.
     */
    public function wasInForce(): bool
    {
        return $this !== self::Draf;
    }

    /**
     * State machine linear untuk status ketentuan SOP:
     * Draf -> Berlaku -> Diganti (final, tidak dapat diaktifkan kembali).
     *
     * @return list<self>
     */
    public function allowedNextStatuses(): array
    {
        return match ($this) {
            self::Draf => [self::Draf, self::Berlaku],
            self::Berlaku => [self::Berlaku, self::Diganti],
            self::Diganti => [self::Diganti],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedNextStatuses(), true);
    }
}
