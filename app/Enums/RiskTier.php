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
            self::LOW => 'bg-emerald-50 text-emerald-700 ring-emerald-300',
            self::MEDIUM => 'bg-amber-50 text-amber-800 ring-amber-300',
            self::HIGH => 'bg-rose-50 text-rose-700 ring-rose-300',
        };
    }
}
