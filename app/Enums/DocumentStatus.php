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
            self::PENDING => 'bg-slate-100 text-slate-700 ring-slate-300',
            self::VERIFIED => 'bg-emerald-50 text-emerald-700 ring-emerald-300',
            self::REJECTED => 'bg-rose-50 text-rose-700 ring-rose-300',
        };
    }
}
