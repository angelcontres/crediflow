<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\AppNotification;
use App\Models\LoanApplication;
use App\Models\Tenant;
use App\Models\User;

class NotificationService
{
    public function notifyTenantStaff(Tenant $tenant, string $title, string $message, ?string $actionUrl = null, string $type = 'info'): void
    {
        $staffIds = User::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->whereIn('role', [UserRole::ADMIN->value, UserRole::SUPERVISOR->value])
            ->pluck('id');

        foreach ($staffIds as $userId) {
            AppNotification::create([
                'user_id' => $userId,
                'tenant_id' => $tenant->id,
                'title' => $title,
                'message' => $message,
                'type' => $type,
                'action_url' => $actionUrl,
            ]);
        }
    }

    public function notifyClientForApplication(LoanApplication $application, string $title, string $message, string $type = 'success'): void
    {
        $application->loadMissing('applicant');
        $applicant = $application->applicant;
        if (! $applicant) {
            return;
        }

        $doc = trim((string) $applicant->document_number);
        $email = strtolower(trim((string) $applicant->email));

        $clientIds = User::withoutGlobalScopes()
            ->where(function ($q) use ($doc, $email): void {
                $q->whereRaw('LOWER(email) = ?', [$email]);
                if ($doc !== '') {
                    $q->orWhere('document_number', $doc);
                }
            })
            ->pluck('id');

        foreach ($clientIds as $userId) {
            AppNotification::create([
                'user_id' => $userId,
                'tenant_id' => $application->tenant_id,
                'title' => $title,
                'message' => $message,
                'type' => $type,
                'action_url' => '/mi-cuenta?ref='.$application->reference_code,
            ]);
        }
    }
}
