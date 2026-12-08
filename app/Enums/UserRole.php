<?php

namespace App\Enums;

enum UserRole: string
{
    case ANALYST = 'analyst';
    case SUPERVISOR = 'supervisor';
    case ADMIN = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::ANALYST => 'Analista de Crédito',
            self::SUPERVISOR => 'Supervisor de Riesgo',
            self::ADMIN => 'Administrador',
        };
    }
}
