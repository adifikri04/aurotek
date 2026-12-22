<?php

namespace App\Services;

use App\Models\Equipment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class NotificationService
{
    /**
     * Fan out an in-app notification to all users matching the given roles and optional explicit user IDs.
     *
     * @param  array<int, string>  $roles
     * @param  array{
     *     type: string,
     *     severity: string,
     *     title: string,
     *     message: string,
     *     equipment_id?: int|null,
     *     request_id?: int|null,
     *     link?: string|null
     * }  $payload
     * @param  array<int, int|string|null>  $extraUserIds
     */
    public static function notifyRoles(array $roles, array $payload, array $extraUserIds = []): int
    {
        if (! Schema::hasTable('notifications') || ! Schema::hasTable('users')) {
            return 0;
        }

        $normalizedRoles = array_values(array_unique(array_filter(array_map(
            fn (string $role): string => strtolower(trim($role)),
            $roles
        ))));

        $roleUserIds = [];
        if ($normalizedRoles !== []) {
            $placeholders = implode(', ', array_fill(0, count($normalizedRoles), '?'));
            $roleUserIds = DB::table('users')
                ->whereRaw("LOWER(role) IN ({$placeholders})", $normalizedRoles)
                ->pluck('user_id')
                ->all();
        }

        $explicitIds = array_values(array_filter(array_map(
            fn ($id): int => (int) $id,
            $extraUserIds
        ), fn (int $id): bool => $id > 0));

        $recipientIds = array_values(array_unique(array_merge(
            array_map('intval', $roleUserIds),
            $explicitIds
        )));

        if ($recipientIds === []) {
            return 0;
        }

        $now = now();
        $rows = [];
        foreach ($recipientIds as $userId) {
            $rows[] = [
                'user_id' => $userId,
                'equipment_id' => $payload['equipment_id'] ?? null,
                'request_id' => $payload['request_id'] ?? null,
                'type' => $payload['type'],
                'severity' => $payload['severity'],
                'title' => $payload['title'],
                'message' => $payload['message'],
                'link' => $payload['link'] ?? null,
                'is_read' => false,
                'read_at' => null,
                'created_at' => $now,
            ];
        }

        DB::table('notifications')->insert($rows);

        return count($rows);
    }

    /**
     * Notify all Admins and Technicians when equipment usage reaches or exceeds its limit.
     */
    public static function notifyUsageLimitExceeded(Equipment $equipment, ?int $requestId = null, ?string $actorName = null): int
    {
        $byText = $actorName ? " Logged by {$actorName}." : '';
        $area = $equipment->geographical_area ? " ({$equipment->geographical_area})" : '';

        return self::notifyRoles(['admin', 'technician'], [
            'type' => 'usage_limit',
            'severity' => 'critical',
            'title' => "Maintenance Required: {$equipment->name}",
            'message' => "Equipment #EQ-{$equipment->equipment_id}{$area} reached {$equipment->usage_count} / {$equipment->max_usage_limit} uses and was automatically flagged for maintenance.{$byText}",
            'equipment_id' => (int) $equipment->equipment_id,
            'request_id' => $requestId,
            'link' => '/technician',
        ]);
    }

    /**
     * Notify all Admins and Technicians when a new maintenance request is submitted.
     */
    public static function notifyRequestSubmitted(
        int $equipmentId,
        string $equipmentName,
        int $requestId,
        string $priority,
        string $description,
        ?string $reporterName = null
    ): int {
        $normalizedPriority = strtolower(trim($priority));
        $severity = match ($normalizedPriority) {
            'critical' => 'critical',
            'high' => 'warning',
            default => 'info',
        };

        $reqCode = 'REQ-'.str_pad((string) $requestId, 4, '0', STR_PAD_LEFT);
        $byText = $reporterName ? " Reported by {$reporterName}." : '';

        return self::notifyRoles(['admin', 'technician'], [
            'type' => 'request_submitted',
            'severity' => $severity,
            'title' => "New {$priority} Priority Ticket ({$reqCode}): {$equipmentName}",
            'message' => "{$description}{$byText}",
            'equipment_id' => $equipmentId,
            'request_id' => $requestId,
            'link' => '/technician',
        ]);
    }

    /**
     * Notify all Admins and the original requester when a technician updates or completes a request.
     */
    public static function notifyRequestUpdated(
        object $maintenanceReq,
        ?string $equipmentName,
        string $newStatus,
        ?string $technicianName = null,
        ?string $notes = null
    ): int {
        $reqCode = 'REQ-'.str_pad((string) $maintenanceReq->request_id, 4, '0', STR_PAD_LEFT);
        $assetLabel = $equipmentName ?: "Equipment #EQ-{$maintenanceReq->equipment_id}";
        $isCompleted = in_array($newStatus, ['Completed', 'Resolved'], true);
        $isUsageAlert = isset($maintenanceReq->description)
            && str_starts_with((string) $maintenanceReq->description, 'AUTOMATED ALERT: Usage threshold exceeded');

        $severity = match (true) {
            $isCompleted => 'success',
            $newStatus === 'Waiting for Parts' => 'warning',
            default => 'info',
        };

        $byText = $technicianName ? " Updated by {$technicianName}." : '';
        $notesSnippet = is_string($notes) && trim($notes) !== '' ? ' Notes: '.trim($notes) : '';
        $subjectPrefix = $isUsageAlert ? 'Usage Alert Maintenance' : 'Maintenance Ticket';

        $extraUserIds = [];
        if (! empty($maintenanceReq->submitted_by)) {
            $extraUserIds[] = (int) $maintenanceReq->submitted_by;
        }

        return self::notifyRoles(['admin'], [
            'type' => 'request_updated',
            'severity' => $severity,
            'title' => "{$subjectPrefix} {$reqCode} ({$assetLabel}) is now {$newStatus}",
            'message' => "{$subjectPrefix} {$reqCode} status updated to {$newStatus}.{$byText}{$notesSnippet}",
            'equipment_id' => isset($maintenanceReq->equipment_id) ? (int) $maintenanceReq->equipment_id : null,
            'request_id' => (int) $maintenanceReq->request_id,
            'link' => $isCompleted ? '/maintenance-history' : '/manage-requests',
        ], $extraUserIds);
    }

    /**
     * Send an admin global broadcast announcement to all Staff, Technicians, and Admins.
     */
    public static function broadcastAnnouncement(string $title, string $message, string $severity = 'info', ?string $senderName = null): int
    {
        $byText = $senderName ? " — Sent by {$senderName}" : '';

        return self::notifyRoles(['admin', 'staff', 'technician'], [
            'type' => 'broadcast',
            'severity' => in_array($severity, ['critical', 'warning', 'info', 'success'], true) ? $severity : 'info',
            'title' => $title,
            'message' => "{$message}{$byText}",
            'link' => '/notification-center',
        ]);
    }
}
