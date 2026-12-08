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
            self::SUBMITTED => 'bg-slate-100 text-slate-700 ring-slate-300',
            self::SCORING => 'bg-indigo-50 text-indigo-700 ring-indigo-300',
            self::UNDER_REVIEW => 'bg-sky-50 text-sky-700 ring-sky-300',
            self::NEEDS_INFO => 'bg-amber-50 text-amber-800 ring-amber-300',
            self::PENDING_APPROVAL => 'bg-purple-50 text-purple-700 ring-purple-300',
            self::APPROVED => 'bg-emerald-50 text-emerald-700 ring-emerald-300',
            self::DISBURSED => 'bg-teal-100 text-teal-800 ring-teal-400',
            self::REJECTED => 'bg-rose-50 text-rose-700 ring-rose-300',
            self::CANCELLED => 'bg-zinc-100 text-zinc-600 ring-zinc-300',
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
