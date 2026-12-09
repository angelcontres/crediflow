<?php

namespace App\Enums;

enum RiskTier: string
{
    case LOW = 'low';
    case MEDIUM = 'medium';
    case HIGH = 'high';

    public function label(): string
    {
        return match ($this) {
            self::LOW => 'Riesgo Bajo',
            self::MEDIUM => 'Riesgo Medio',
            self::HIGH => 'Riesgo Alto',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::LOW => 'bg-emerald-500/15 text-emerald-300 ring-emerald-500/35',
            self::MEDIUM => 'bg-amber-500/15 text-amber-300 ring-amber-500/35',
            self::HIGH => 'bg-rose-500/15 text-rose-300 ring-rose-500/35',
        };
    }
}
