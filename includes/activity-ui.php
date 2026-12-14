<?php
declare(strict_types=1);

/**
 * @return array<int, array{date: string, start: string, end: string}>
 */
function activity_session_rows_from_post(array $post): array
{
    $dates = array_values((array) ($post['session_date'] ?? []));
    $starts = array_values((array) ($post['session_start'] ?? []));
    $ends = array_values((array) ($post['session_end'] ?? []));
    $rows = [];

    foreach ($dates as $index => $date) {
        $rows[] = [
            'date' => trim((string) $date),
            'start' => trim((string) ($starts[$index] ?? '')),
            'end' => trim((string) ($ends[$index] ?? '')),
        ];
    }

    return $rows;
}

/**
 * @return array<int, array{date: string, start: string, end: string}>
 */
function activity_session_rows_from_activity(array $activity): array
{
    $rows = [];

    foreach ((array) ($activity['sessions'] ?? []) as $session) {
        $startsAt = activity_datetime($session['starts_at'] ?? null);
        $endsAt = activity_datetime($session['ends_at'] ?? null);

        if ($startsAt === null || $endsAt === null) {
            continue;
        }

        $rows[] = [
            'date' => $startsAt->format('Y-m-d'),
            'start' => $startsAt->format('H:i'),
            'end' => $endsAt->format('H:i'),
        ];
    }

    return $rows;
}

function activity_input_from_post(array $post, array $sessions): array
{
    return [
        'title' => (string) ($post['title'] ?? ''),
        'description' => (string) ($post['description'] ?? ''),
        'category_id' => (string) ($post['category_id'] ?? ''),
        'organizing_office_id' => (string) ($post['organizing_office_id'] ?? ''),
        'location' => (string) ($post['location'] ?? ''),
        'participation_type' => (string) ($post['participation_type'] ?? ''),
        'attendee_capacity' => (string) ($post['attendee_capacity'] ?? ''),
        'volunteer_capacity' => (string) ($post['volunteer_capacity'] ?? ''),
        'registration_deadline' => (string) ($post['registration_deadline'] ?? ''),
        'requires_identity_document' => (string) ($post['requires_identity_document'] ?? '0') === '1',
        'creator_name' => (string) ($post['creator_name'] ?? ''),
        'poster_required' => false,
        'sessions' => array_values(array_filter(
            array_map(static fn (array $row): array => [
                'starts_at' => $row['date'] . ' ' . $row['start'],
                'ends_at' => $row['date'] . ' ' . $row['end'],
            ], $sessions),
            static fn (array $session): bool => trim($session['starts_at']) !== '' || trim($session['ends_at']) !== ''
        )),
    ];
}

/**
 * @return array<string, mixed>
 */
function activity_form_values_from_post(array $post, array $sessions): array
{
    return [
        'title' => (string) ($post['title'] ?? ''),
        'description' => (string) ($post['description'] ?? ''),
        'category_id' => (string) ($post['category_id'] ?? ''),
        'organizing_office_id' => (string) ($post['organizing_office_id'] ?? ''),
        'location' => (string) ($post['location'] ?? ''),
        'participation_type' => (string) ($post['participation_type'] ?? ''),
        'attendee_capacity' => (string) ($post['attendee_capacity'] ?? ''),
        'volunteer_capacity' => (string) ($post['volunteer_capacity'] ?? ''),
        'registration_deadline' => (string) ($post['registration_deadline'] ?? ''),
        'requires_identity_document' => (string) ($post['requires_identity_document'] ?? '0') === '1',
        'creator_name' => (string) ($post['creator_name'] ?? ''),
        'sessions' => $sessions,
    ];
}
