<?php

namespace App\Enums;

enum DocumentStatus: string
{
    case PENDING = 'pending';
    case VERIFIED = 'verified';
    case REJECTED = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Pendiente',
            self::VERIFIED => 'Verificado',
            self::REJECTED => 'Rechazado',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::PENDING => 'bg-amber-500/15 text-amber-300 ring-amber-500/35',
            self::VERIFIED => 'bg-emerald-500/15 text-emerald-300 ring-emerald-500/35',
            self::REJECTED => 'bg-rose-500/15 text-rose-300 ring-rose-500/35',
        };
    }
}
