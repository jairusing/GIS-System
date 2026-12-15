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

function activity_date_label(string $date): string
{
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

    return $parsed ? $parsed->format('j M Y') : $date;
}

function activity_datetime(mixed $value): ?DateTimeImmutable
{
    if ($value instanceof DateTimeInterface) {
        return DateTimeImmutable::createFromInterface($value)->setTimezone(new DateTimeZone('Asia/Manila'));
    }

    if (!is_string($value) || trim($value) === '') {
        return null;
    }

    try {
        return (new DateTimeImmutable($value))->setTimezone(new DateTimeZone('Asia/Manila'));
    } catch (Throwable) {
        return null;
    }
}

/**
 * Map a database activity record to the approved activity UI shape.
 *
 * @param array<string, mixed> $activity
 * @return array<string, mixed>
 */
function activity_view(array $activity): array
{
    $sessions = [];
    foreach ((array) ($activity['sessions'] ?? []) as $session) {
        $startsAt = activity_datetime($session['starts_at'] ?? null);
        $endsAt = activity_datetime($session['ends_at'] ?? null);

        if ($startsAt === null || $endsAt === null) {
            continue;
        }

        $sameDay = $startsAt->format('Y-m-d') === $endsAt->format('Y-m-d');
        $sessions[] = [
            'starts_at' => $session['starts_at'],
            'ends_at' => $session['ends_at'],
            'date' => $startsAt->format('D, j M Y'),
            'start_time' => $startsAt->format('g:i A'),
            'end_time' => $sameDay ? $endsAt->format('g:i A') : $endsAt->format('D, j M Y g:i A'),
            'label' => $startsAt->format('D, j M Y')
                . ' · ' . $startsAt->format('g:i A')
                . ' – ' . ($sameDay ? $endsAt->format('g:i A') : $endsAt->format('D, j M Y g:i A')),
        ];
    }

    $first = $sessions[0] ?? null;
    $deadline = activity_datetime($activity['registration_deadline'] ?? null);
    $createdAt = activity_datetime($activity['created_at'] ?? null);
    $updatedAt = activity_datetime($activity['updated_at'] ?? null);
    $description = trim((string) ($activity['description'] ?? ''));
    $summary = trim((string) preg_replace('/\s+/u', ' ', $description));
    $reference = (string) ($activity['reference'] ?? '');

    return [
        'id' => $reference,
        'activity_id' => (int) ($activity['activity_id'] ?? 0),
        'reference' => $reference,
        'title' => (string) ($activity['title'] ?? ''),
        'summary' => function_exists('mb_strimwidth')
            ? mb_strimwidth($summary, 0, 180, '…')
            : substr($summary, 0, 180),
        'description' => $description,
        'category' => (string) ($activity['category_name'] ?? ''),
        'category_id' => (int) ($activity['category_id'] ?? 0),
        'office' => (string) ($activity['office_name'] ?? ''),
        'organizing_office_id' => (int) ($activity['organizing_office_id'] ?? 0),
        'location' => (string) ($activity['location'] ?? ''),
        'start_date' => $first !== null ? activity_datetime($first['starts_at'])->format('Y-m-d') : '',
        'start_date_value' => $first !== null ? activity_datetime($first['starts_at'])->format('Y-m-d') : '',
        'start_time' => $first !== null ? activity_datetime($first['starts_at'])->format('H:i') : '',
        'end_time' => $first !== null ? activity_datetime($first['ends_at'])->format('H:i') : '',
        'deadline' => $deadline?->format('Y-m-d') ?? '',
        'participation' => (string) ($activity['participation_type'] ?? ''),
        'attendees_registered' => (int) ($activity['attendees_registered'] ?? 0),
        'attendees_capacity' => (int) ($activity['attendee_capacity'] ?? 0),
        'volunteers_registered' => (int) ($activity['volunteers_registered'] ?? 0),
        'volunteers_capacity' => (int) ($activity['volunteer_capacity'] ?? 0),
        'attendees_pending' => (int) ($activity['attendees_pending'] ?? 0),
        'volunteers_pending' => (int) ($activity['volunteers_pending'] ?? 0),
        'is_registration_open' => (bool) ($activity['is_registration_open'] ?? false),
        'require_id' => (bool) ($activity['requires_identity_document'] ?? false),
        'poster' => null,
        'status' => (string) ($activity['status'] ?? 'draft'),
        'status_note' => (string) ($activity['latest_status_note'] ?? ''),
        'created_by_name' => (string) ($activity['creator_full_name'] ?? 'Unknown'),
        'creator_name' => (string) ($activity['creator_name'] ?? ''),
        'created_at' => $createdAt?->format('j M Y g:i A') ?? '',
        'updated_at' => $updatedAt?->format('j M Y g:i A') ?? '',
        'sessions' => $sessions,
    ];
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
    $format = static function (string $raw): string {
        $raw = trim($raw);
        if ($raw === '') {
            return '';
        }
        $dt = DateTimeImmutable::createFromFormat('H:i', $raw) ?: activity_datetime($raw);
        return $dt !== null ? $dt->format('g:i A') : $raw;
    };

    $start = $format((string) ($activity['start_time'] ?? ''));
    $end = $format((string) ($activity['end_time'] ?? ''));

    return trim($start . ($start !== '' && $end !== '' ? ' – ' : '') . $end);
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

    $type = (string) $activity['participation'];
    $needsAttendees = activity_includes_attendees($type);
    $needsVolunteers = activity_includes_volunteers($type);
    $attendeesFull = $needsAttendees
        && (int) $activity['attendees_capacity'] > 0
        && (int) $activity['attendees_registered'] >= (int) $activity['attendees_capacity'];
    $volunteersFull = $needsVolunteers
        && (int) $activity['volunteers_capacity'] > 0
        && (int) $activity['volunteers_registered'] >= (int) $activity['volunteers_capacity'];

    if ((!$needsAttendees || $attendeesFull) && (!$needsVolunteers || $volunteersFull)) {
        return 'Capacity reached';
    }

    if ($attendeesFull) {
        return 'Attendees full · Closes ' . activity_date_label((string) $activity['deadline']);
    }

    if ($volunteersFull) {
        return 'Volunteers full · Closes ' . activity_date_label((string) $activity['deadline']);
    }

    return 'Closes ' . activity_date_label((string) $activity['deadline']);
}

function activity_creator_credit(array $activity): string
{
    $manual = trim((string) ($activity['creator_name'] ?? ''));

    return $manual !== '' ? $manual : (string) ($activity['created_by_name'] ?? 'Unknown creator');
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
