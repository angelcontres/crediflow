<?php

namespace App\Enums;

enum LoanStatus: string
{
    case SUBMITTED = 'submitted';
    case SCORING = 'scoring';
    case UNDER_REVIEW = 'under_review';
    case NEEDS_INFO = 'needs_info';
    case PENDING_APPROVAL = 'pending_approval';
    case APPROVED = 'approved';
    case DISBURSED = 'disbursed';
    case REJECTED = 'rejected';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::SUBMITTED => 'Recibida',
            self::SCORING => 'Evaluando Scoring',
            self::UNDER_REVIEW => 'Revisión Documental',
            self::NEEDS_INFO => 'Subsanación',
            self::PENDING_APPROVAL => 'Aprobación Comité',
            self::APPROVED => 'Aprobada',
            self::DISBURSED => 'Desembolsada',
            self::REJECTED => 'Rechazada',
            self::CANCELLED => 'Cancelada',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::SUBMITTED => 'bg-zinc-800/90 text-zinc-200 ring-zinc-700',
            self::SCORING => 'bg-indigo-500/15 text-indigo-300 ring-indigo-500/35',
            self::UNDER_REVIEW => 'bg-sky-500/15 text-sky-300 ring-sky-500/35',
            self::NEEDS_INFO => 'bg-amber-500/15 text-amber-300 ring-amber-500/35',
            self::PENDING_APPROVAL => 'bg-purple-500/15 text-purple-300 ring-purple-500/35',
            self::APPROVED => 'bg-emerald-500/15 text-emerald-300 ring-emerald-500/35',
            self::DISBURSED => 'bg-teal-500/15 text-teal-300 ring-teal-500/35',
            self::REJECTED => 'bg-rose-500/15 text-rose-300 ring-rose-500/35',
            self::CANCELLED => 'bg-zinc-800/80 text-zinc-400 ring-zinc-700',
        };
    }

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::SUBMITTED => [self::SCORING, self::CANCELLED],
            self::SCORING => [self::UNDER_REVIEW, self::PENDING_APPROVAL, self::REJECTED],
            self::UNDER_REVIEW => [self::NEEDS_INFO, self::PENDING_APPROVAL, self::APPROVED, self::REJECTED, self::CANCELLED],
            self::NEEDS_INFO => [self::UNDER_REVIEW, self::CANCELLED],
            self::PENDING_APPROVAL => [self::APPROVED, self::NEEDS_INFO, self::REJECTED],
            self::APPROVED => [self::DISBURSED, self::CANCELLED],
            self::DISBURSED, self::REJECTED, self::CANCELLED => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }

    public function isTerminal(): bool
    {
        return $this->allowedTransitions() === [];
    }
}
