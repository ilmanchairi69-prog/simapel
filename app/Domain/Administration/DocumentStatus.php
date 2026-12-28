<?php

declare(strict_types=1);

namespace App\Domain\Administration;

enum DocumentStatus: string
{
    case Belum = 'belum';
    case DalamProses = 'dalam_proses';
    case Selesai = 'selesai';

    public function label(): string
    {
        return match ($this) {
            self::Belum => 'Belum',
            self::DalamProses => 'Dalam proses',
            self::Selesai => 'Selesai',
        };
    }

    /**
     * State machine linear untuk status dokumen administrasi:
     * Belum -> Dalam proses -> Selesai (final).
     *
     * @return list<self>
     */
    public function allowedNextStatuses(): array
    {
        return match ($this) {
            self::Belum => [self::Belum, self::DalamProses],
            self::DalamProses => [self::DalamProses, self::Selesai],
            self::Selesai => [self::Selesai],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedNextStatuses(), true);
    }
}
