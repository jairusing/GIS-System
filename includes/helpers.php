<?php
declare(strict_types=1);

/**
 * Shared, presentation-only helpers for the TulongGIS UI prototype.
 * No persistence or business-rule enforcement lives here.
 */

if (!function_exists('e')) {
    function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}

/**
 * @param array<int, array<string, mixed>> $activities
 * @return array<string, mixed>|null
 */
function find_activity(array $activities, string $id): ?array
{
    foreach ($activities as $activity) {
        if (($activity['id'] ?? '') === $id) {
            return $activity;
        }
    }

    return null;
}

function activity_date_label(string $date): string
{
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

    return $parsed ? $parsed->format('j M Y') : $date;
}

function activity_date_long(string $date): string
{
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

    return $parsed ? $parsed->format('l, j F Y') : $date;
}

/**
 * @return array{day: string, month: string}
 */
function activity_date_parts(string $date): array
{
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

    if (!$parsed) {
        return ['day' => '--', 'month' => '---'];
    }

    return [
        'day'   => $parsed->format('j'),
        'month' => strtoupper($parsed->format('M')),
    ];
}

function activity_time_label(array $activity): string
{
    return trim(($activity['start_time'] ?? '') . ' – ' . ($activity['end_time'] ?? ''));
}

function activity_status_label(string $status): string
{
    return [
        'draft'     => 'Draft',
        'published' => 'Published',
        'postponed' => 'Postponed',
        'cancelled' => 'Cancelled',
        'completed' => 'Completed',
    ][$status] ?? ucfirst($status);
}

function activity_status_class(string $status): string
{
    return in_array($status, ['draft', 'published', 'postponed', 'cancelled', 'completed'], true)
        ? $status
        : 'draft';
}

function activity_participation_label(string $type): string
{
    return [
        'attendees' => 'Attendees only',
        'volunteers' => 'Volunteers only',
        'both' => 'Attendees & volunteers',
    ][$type] ?? ucfirst($type);
}

function activity_participation_short(string $type): string
{
    return [
        'attendees' => 'Attendees',
        'volunteers' => 'Volunteers',
        'both' => 'Attendees & volunteers',
    ][$type] ?? ucfirst($type);
}

function activity_includes_attendees(string $type): bool
{
    return $type === 'attendees' || $type === 'both';
}

function activity_includes_volunteers(string $type): bool
{
    return $type === 'volunteers' || $type === 'both';
}

function activity_capacity_percent(int $registered, int $capacity): int
{
    if ($capacity <= 0) {
        return 0;
    }

    return max(0, min(100, (int) round(($registered / $capacity) * 100)));
}

function activity_registration_note(array $activity): string
{
    $status = (string) ($activity['status'] ?? 'draft');

    if ($status === 'completed') {
        return 'Registration closed';
    }

    if ($status === 'cancelled') {
        return 'Activity cancelled';
    }

    if ($status === 'draft') {
        return 'Not published';
    }

    $attendeesFull = activity_includes_attendees((string) $activity['participation'])
        && (int) $activity['attendees_registered'] >= (int) $activity['attendees_capacity'];
    $volunteersFull = activity_includes_volunteers((string) $activity['participation'])
        && (int) $activity['volunteers_registered'] >= (int) $activity['volunteers_capacity'];

    if ($attendeesFull || $volunteersFull) {
        return 'Capacity reached';
    }

    return 'Closes ' . activity_date_label((string) $activity['deadline']);
}

/**
 * Demonstration-only action availability. Exact status-transition rules remain
 * pending clarification and no action is persisted.
 *
 * @return array<int, array{key: string, label: string, icon: string, tone: string}>
 */
function activity_status_actions(array $activity): array
{
    $catalogue = [
        'publish' => [
            'key' => 'publish',
            'label' => 'Publish',
            'icon' => 'bi-megaphone',
            'tone' => 'primary',
        ],
        'postpone' => [
            'key' => 'postpone',
            'label' => 'Postpone',
            'icon' => 'bi-calendar2-x',
            'tone' => 'neutral',
        ],
        'cancel' => [
            'key' => 'cancel',
            'label' => 'Cancel',
            'icon' => 'bi-x-octagon',
            'tone' => 'danger',
        ],
        'complete' => [
            'key' => 'complete',
            'label' => 'Complete',
            'icon' => 'bi-check2-circle',
            'tone' => 'neutral',
        ],
    ];

    $availability = [
        'draft' => ['publish', 'cancel'],
        'published' => ['postpone', 'cancel', 'complete'],
        'postponed' => ['publish', 'cancel', 'complete'],
        'cancelled' => [],
        'completed' => [],
    ];

    $actions = [];
    foreach ($availability[(string) $activity['status']] ?? [] as $key) {
        $actions[] = $catalogue[$key];
    }

    return $actions;
}

function activity_creator_credit(array $activity): string
{
    $manual = trim((string) ($activity['creator_name'] ?? ''));

    return $manual !== '' ? $manual : (string) ($activity['created_by_name'] ?? 'Unknown creator');
}

/**
 * @param array<int, array<string, mixed>> $activities
 * @return array<int, string>
 */
function activity_options(array $activities, string $field): array
{
    $values = [];

    foreach ($activities as $activity) {
        $value = trim((string) ($activity[$field] ?? ''));
        if ($value !== '') {
            $values[$value] = $value;
        }
    }

    $values = array_values($values);
    sort($values);

    return $values;
}

/**
 * @param array<int, array<string, mixed>> $activities
 * @return array<string, int>
 */
function activity_summary(array $activities): array
{
    $summary = [
        'total' => count($activities),
        'published' => 0,
        'draft' => 0,
        'postponed' => 0,
        'cancelled' => 0,
        'completed' => 0,
    ];

    foreach ($activities as $activity) {
        $status = (string) ($activity['status'] ?? 'draft');
        if (isset($summary[$status])) {
            $summary[$status]++;
        }
    }

    return $summary;
}
