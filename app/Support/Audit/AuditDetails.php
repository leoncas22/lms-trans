<?php

namespace App\Support\Audit;

use App\Enums\AuditEvent;
use App\Enums\CompanyRole;
use App\Enums\EmploymentStatus;
use App\Models\AuditLog;

/**
 * Turns the stored difference of an audit entry into text for people. Only the fields listed here are ever
 * shown, so a value that should not have been recorded does not reach a page either.
 */
final class AuditDetails
{
    private const FIELDS = [
        'name', 'code', 'email', 'phone', 'address', 'timezone', 'locale', 'status', 'logo', 'description',
        'display_name', 'employee_number', 'department', 'position', 'employment_status', 'hired_on', 'roles',
    ];

    /**
     * @return list<array{label: string, before: string, after: string}>
     */
    public static function rows(AuditLog $entry): array
    {
        $rows = [];

        foreach (self::normalized($entry) as $field => $change) {
            if (in_array($field, self::FIELDS, true) && is_array($change) && array_key_exists('after', $change)) {
                $rows[] = [
                    'label' => __('audit.fields.'.$field),
                    'before' => self::text($field, $change['before'] ?? null),
                    'after' => self::text($field, $change['after']),
                ];
            }
        }

        return $rows;
    }

    /**
     * Entries of Phase 1A stored roles in two other shapes, and entries cannot be rewritten.
     *
     * @return array<string, mixed>
     */
    private static function normalized(AuditLog $entry): array
    {
        $changes = $entry->changes ?? [];

        return match ($entry->event) {
            AuditEvent::MembershipRolesChanged => ['roles' => $changes],
            AuditEvent::MembershipCreated => ['roles' => ['before' => [], 'after' => $changes['roles'] ?? []]],
            default => $changes,
        };
    }

    private static function text(string $field, mixed $value): string
    {
        if ($value === null || $value === '' || $value === []) {
            return __('common.none');
        }

        if (is_array($value)) {
            return implode(', ', array_map(fn (mixed $item) => self::text($field, $item), $value));
        }

        $value = (string) $value;

        return match ($field) {
            'roles' => CompanyRole::tryFrom($value)?->label() ?? $value,
            'employment_status' => EmploymentStatus::tryFrom($value)?->label() ?? $value,
            'status' => __('audit.statuses')[$value] ?? $value,
            'locale' => ['id' => 'Bahasa Indonesia', 'en' => 'English'][$value] ?? $value,
            'logo' => __('audit.logo')[$value] ?? $value,
            default => $value,
        };
    }
}
