<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'auth.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'activity-repository.php';

final class ActivityValidationException extends RuntimeException
{
    private array $errors;

    public function __construct(array $errors, string $message = 'The activity data is invalid.')
    {
        parent::__construct($message);
        $this->errors = $errors;
    }

    public function errors(): array
    {
        return $this->errors;
    }
}

final class ActivityNotFoundException extends RuntimeException
{
}

final class ActivityAuthorizationException extends RuntimeException
{
}

final class ActivityConflictException extends RuntimeException
{
}

final class ActivityService
{
    private const TIMEZONE = 'Asia/Manila';

    private const STATUSES = ['draft', 'published', 'postponed', 'cancelled', 'completed'];

    private const TERMINAL_STATUSES = ['cancelled', 'completed'];

    private const TRANSITIONS = [
        'draft' => ['published', 'cancelled'],
        'published' => ['postponed', 'cancelled', 'completed'],
        'postponed' => ['published', 'cancelled', 'completed'],
        'cancelled' => [],
        'completed' => [],
    ];

    private ActivityRepository $repository;

    public function __construct(private PDO $pdo)
    {
        $this->repository = new ActivityRepository($pdo);
    }

    public function categories(bool $activeOnly = true): array
    {
        return $this->repository->categories($activeOnly);
    }

    public function offices(bool $activeOnly = true): array
    {
        return $this->repository->offices($activeOnly);
    }

    public function getActivity(int $activityId): ?array
    {
        return $this->fetchActivityOrNull($activityId);
    }

    public function listActivities(bool $publishedOnly = false, ?string $search = null): array
    {
        return array_map(
            fn (array $activity): array => $this->normalizeActivity($activity),
            $this->repository->listActivities($publishedOnly, $search)
        );
    }

    public function listActivitiesPage(
        bool $publishedOnly = false,
        ?string $search = null,
        ?string $status = null,
        ?string $categoryName = null,
        int $limit = 25,
        int $offset = 0
    ): array {
        return array_map(
            fn (array $activity): array => $this->normalizeActivity($activity),
            $this->repository->listActivitiesPage($publishedOnly, $search, $status, $categoryName, $limit, $offset)
        );
    }

    public function countActivities(
        bool $publishedOnly = false,
        ?string $search = null,
        ?string $status = null,
        ?string $categoryName = null
    ): int {
        return $this->repository->countActivities($publishedOnly, $search, $status, $categoryName);
    }

    public function activitySummaryCounts(): array
    {
        return $this->repository->activitySummaryCounts();
    }

    public function allowedTransitions(string $fromStatus): array
    {
        return self::TRANSITIONS[$fromStatus] ?? [];
    }

    public function createActivity(array $input, array $actor): array
    {
        $this->assertActor($actor);

        return $this->transactional(function () use ($input, $actor): array {
            $data = $this->validateActivityInput($input, null);
            $this->validateActiveLookups($data, null);

            $created = $this->repository->createActivity(
                $data,
                (int) $actor['user_id'],
                (string) $actor['username']
            );
            $activityId = (int) $created['activity_id'];

            return $this->fetchActivity($activityId);
        });
    }

    public function updateActivity(int $activityId, array $input, array $actor): array
    {
        $this->assertActor($actor);

        return $this->transactional(function () use ($activityId, $input, $actor): array {
            $current = $this->repository->findActivityById($activityId);
            if ($current === null) {
                throw new ActivityNotFoundException('The activity could not be found.');
            }

            $previousStatus = (string) $current['status'];
            if (in_array($previousStatus, self::TERMINAL_STATUSES, true)) {
                throw new ActivityConflictException(
                    'Activities that are cancelled or completed cannot be edited.'
                );
            }

            $data = $this->validateActivityInput($input, $current);
            $this->validateActiveLookups($data, $current);

            $existingSessions = $this->repository->sessionsForActivity($activityId);
            $sessionsChanged = !$this->sessionsMatch($existingSessions, $data['sessions']);
            $changedFields = $this->changedFields($current, $data);

            $this->repository->updateActivity(
                $activityId,
                $data,
                (int) $actor['user_id'],
                (string) $actor['username'],
                [
                    'changed_fields' => $changedFields,
                    'sessions_changed' => $sessionsChanged,
                ]
            );

            return $this->fetchActivity($activityId);
        });
    }

    public function changeStatus(
        int $activityId,
        string $toStatus,
        ?string $note,
        array $actor
    ): array {
        $this->assertActor($actor);
        $toStatus = strtolower(trim($toStatus));

        return $this->transactional(function () use ($activityId, $toStatus, $note, $actor): array {
            $current = $this->repository->findActivityById($activityId);
            if ($current === null) {
                throw new ActivityNotFoundException('The activity could not be found.');
            }

            $fromStatus = (string) $current['status'];
            if (in_array($fromStatus, self::TERMINAL_STATUSES, true)) {
                throw new ActivityConflictException(
                    'Activities that are cancelled or completed cannot change status.'
                );
            }

            if (!in_array($toStatus, self::STATUSES, true)) {
                throw new ActivityValidationException(
                    ['status' => 'Select a valid activity status.'],
                    'The requested status is invalid.'
                );
            }

            if (!in_array($toStatus, $this->allowedTransitions($fromStatus), true)) {
                throw new ActivityConflictException(
                    'The activity cannot move from ' . $fromStatus . ' to ' . $toStatus . '.'
                );
            }

            $note = $note === null ? null : trim($note);
            if ($note === '') {
                $note = null;
            }

            if ($note !== null && $this->length($note) > 1000) {
                throw new ActivityValidationException(
                    ['note' => 'The status note must be 1000 characters or fewer.'],
                    'The status note is too long.'
                );
            }

            $this->repository->changeStatus(
                $activityId,
                $toStatus,
                $note,
                (int) $actor['user_id'],
                (string) $actor['username']
            );

            return $this->fetchActivity($activityId);
        });
    }

    private function assertActor(array $actor): void
    {
        $userId = (int) ($actor['user_id'] ?? 0);
        $username = trim((string) ($actor['username'] ?? ''));

        if ($userId <= 0 || $username === '' || !auth_user_can($actor, 'manage_activities')) {
            throw new ActivityAuthorizationException(
                'You are not authorized to manage activities.'
            );
        }
    }

    private function validateActivityInput(array $input, ?array $current): array
    {
        $errors = [];
        $status = strtolower(trim((string) ($input['status'] ?? ($current['status'] ?? 'draft'))));

        $title = trim((string) ($input['title'] ?? ''));
        if ($title === '') {
            $errors['title'] = 'Enter an activity title.';
        } elseif ($this->length($title) > 120) {
            $errors['title'] = 'The activity title must be 120 characters or fewer.';
        }

        $description = trim(str_replace(["\r\n", "\r"], "\n", (string) ($input['description'] ?? '')));
        if ($description === '') {
            $errors['description'] = 'Add a short description of the activity.';
        } elseif ($this->length($description) > 1500) {
            $errors['description'] = 'The description must be 1500 characters or fewer.';
        }

        $categoryId = $this->positiveInteger($input['category_id'] ?? null);
        if ($categoryId === null) {
            $errors['category_id'] = 'Select an activity category.';
        }

        $officeId = $this->positiveInteger($input['organizing_office_id'] ?? null);
        if ($officeId === null) {
            $errors['organizing_office_id'] = 'Select an organizing office.';
        }

        $location = trim((string) ($input['location'] ?? ''));
        if ($location === '') {
            $errors['location'] = 'Enter an activity location.';
        } elseif ($this->length($location) > 160) {
            $errors['location'] = 'The location must be 160 characters or fewer.';
        }

        $participationType = strtolower(trim((string) ($input['participation_type'] ?? '')));
        if (!in_array($participationType, ['attendees', 'volunteers', 'both'], true)) {
            $errors['participation_type'] = 'Select a valid participation type.';
        }

        $attendeeCapacity = $this->optionalPositiveInteger($input['attendee_capacity'] ?? null);
        if ($attendeeCapacity === false) {
            $errors['attendee_capacity'] = 'Attendee capacity must be a whole number greater than zero.';
            $attendeeCapacity = null;
        }

        $volunteerCapacity = $this->optionalPositiveInteger($input['volunteer_capacity'] ?? null);
        if ($volunteerCapacity === false) {
            $errors['volunteer_capacity'] = 'Volunteer capacity must be a whole number greater than zero.';
            $volunteerCapacity = null;
        }

        if (!isset($errors['participation_type'])) {
            if ($participationType === 'attendees') {
                if ($attendeeCapacity === null) {
                    $errors['attendee_capacity'] = 'Attendee capacity is required for this participation type.';
                }
                if ($volunteerCapacity !== null) {
                    $errors['volunteer_capacity'] = 'Volunteer capacity must be empty for attendees only.';
                }
            } elseif ($participationType === 'volunteers') {
                if ($volunteerCapacity === null) {
                    $errors['volunteer_capacity'] = 'Volunteer capacity is required for this participation type.';
                }
                if ($attendeeCapacity !== null) {
                    $errors['attendee_capacity'] = 'Attendee capacity must be empty for volunteers only.';
                }
            } elseif ($participationType === 'both') {
                if ($attendeeCapacity === null) {
                    $errors['attendee_capacity'] = 'Attendee capacity is required when both groups may join.';
                }
                if ($volunteerCapacity === null) {
                    $errors['volunteer_capacity'] = 'Volunteer capacity is required when both groups may join.';
                }
            }
        }

        $registrationDeadline = $this->normalizeDateTime(
            $input['registration_deadline'] ?? null,
            true,
            true
        );
        if ($registrationDeadline === null) {
            $errors['registration_deadline'] = 'Enter a valid registration deadline.';
        }

        $creatorName = trim((string) ($input['creator_name'] ?? ''));
        if ($creatorName === '') {
            $creatorName = null;
        } elseif ($this->length($creatorName) > 120) {
            $errors['creator_name'] = 'The creator name must be 120 characters or fewer.';
        }

        if (!in_array($status, self::STATUSES, true)) {
            $errors['status'] = 'Select a valid activity status.';
        } elseif ($current === null && !in_array($status, ['draft', 'published'], true)) {
            $errors['status'] = 'A new activity must start as draft or published.';
        } elseif ($current !== null && $status !== (string) $current['status']) {
            $errors['status'] = 'Use the status transition operation to change activity status.';
        }

        $sessions = $this->normalizeSessions($input['sessions'] ?? null, $errors);

        if ($errors !== []) {
            throw new ActivityValidationException($errors);
        }

        return [
            'title' => $title,
            'description' => $description,
            'category_id' => $categoryId,
            'organizing_office_id' => $officeId,
            'location' => $location,
            'participation_type' => $participationType,
            'attendee_capacity' => $attendeeCapacity,
            'volunteer_capacity' => $volunteerCapacity,
            'registration_deadline' => $registrationDeadline,
            'requires_identity_document' => $this->booleanValue($input['requires_identity_document'] ?? false),
            'creator_name' => $creatorName,
            'poster_required' => $this->booleanValue($input['poster_required'] ?? false),
            'status' => $status,
            'sessions' => $sessions,
        ];
    }

    private function validateActiveLookups(array $data, ?array $current): void
    {
        $errors = [];
        $category = $this->repository->findCategory((int) $data['category_id']);
        $office = $this->repository->findOffice((int) $data['organizing_office_id']);

        if ($category === null) {
            $errors['category_id'] = 'The selected activity category does not exist.';
        } elseif (
            !$category['is_active']
            && ($current === null || (int) $data['category_id'] !== (int) $current['category_id'])
        ) {
            $errors['category_id'] = 'The selected activity category is not active.';
        }

        if ($office === null) {
            $errors['organizing_office_id'] = 'The selected organizing office does not exist.';
        } elseif (
            !$office['is_active']
            && ($current === null || (int) $data['organizing_office_id'] !== (int) $current['organizing_office_id'])
        ) {
            $errors['organizing_office_id'] = 'The selected organizing office is not active.';
        }

        if ($errors !== []) {
            throw new ActivityValidationException($errors);
        }
    }

    private function normalizeSessions(mixed $input, array &$errors): array
    {
        if (!is_array($input) || $input === []) {
            $errors['sessions'] = 'Add at least one activity session.';
            return [];
        }

        $sessions = [];
        $seenStarts = [];

        foreach (array_values($input) as $index => $session) {
            $label = 'Session ' . ($index + 1);

            if (!is_array($session)) {
                $errors['sessions'] = $label . ' is invalid.';
                continue;
            }

            $startsAt = $this->normalizeDateTime($session['starts_at'] ?? null, false, false);
            $endsAt = $this->normalizeDateTime($session['ends_at'] ?? null, false, false);

            if ($startsAt === null) {
                $errors['sessions'] = $label . ' must have a valid start date and time.';
                continue;
            }

            if (isset($seenStarts[$startsAt])) {
                $errors['sessions'] = 'Session ' . $seenStarts[$startsAt] . ' and ' . $label
                    . ' cannot have the same start time.';
                continue;
            }
            $seenStarts[$startsAt] = $index + 1;

            if ($endsAt === null) {
                $errors['sessions'] = $label . ' must have a valid end date and time.';
                continue;
            }

            if ($endsAt <= $startsAt) {
                $errors['sessions'] = $label . ' must end after it starts.';
                continue;
            }

            $sessions[] = [
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
            ];
        }

        usort($sessions, static function (array $left, array $right): int {
            return [$left['starts_at'], $left['ends_at']] <=> [$right['starts_at'], $right['ends_at']];
        });

        return $sessions;
    }

    private function normalizeDateTime(mixed $value, bool $allowDateOnly, bool $endOfDay): ?string
    {
        if ($value instanceof DateTimeInterface) {
            $date = DateTimeImmutable::createFromInterface($value);

            return $date->setTimezone(new DateTimeZone(self::TIMEZONE))->format('Y-m-d H:i:sP');
        }

        if (!is_string($value)) {
            return null;
        }

        $value = trim($value);
        if ($value === '') {
            return null;
        }

        $dateOnlyPattern = '/^\d{4}-\d{2}-\d{2}$/';
        $dateTimePattern = '/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}(?::\d{2})?(?:Z|[+-]\d{2}:\d{2})?$/';

        if (preg_match($dateOnlyPattern, $value) === 1) {
            if (!$allowDateOnly) {
                return null;
            }

            $value .= $endOfDay ? ' 23:59:59' : ' 00:00:00';
        } elseif (preg_match($dateTimePattern, $value) !== 1) {
            return null;
        }

        try {
            $date = new DateTimeImmutable($value, new DateTimeZone(self::TIMEZONE));
        } catch (Throwable) {
            return null;
        }

        return $date->setTimezone(new DateTimeZone(self::TIMEZONE))->format('Y-m-d H:i:sP');
    }

    private function changedFields(array $current, array $data): array
    {
        $changed = [];
        $plainFields = [
            'title',
            'description',
            'category_id',
            'organizing_office_id',
            'location',
            'participation_type',
            'attendee_capacity',
            'volunteer_capacity',
            'requires_identity_document',
            'creator_name',
            'poster_required',
        ];

        foreach ($plainFields as $field) {
            $oldValue = $current[$field] ?? null;
            $newValue = $data[$field] ?? null;

            if (in_array($field, ['category_id', 'organizing_office_id'], true)) {
                $oldValue = $oldValue === null ? null : (int) $oldValue;
                $newValue = $newValue === null ? null : (int) $newValue;
            } elseif (in_array($field, ['attendee_capacity', 'volunteer_capacity'], true)) {
                $oldValue = $oldValue === null ? null : (int) $oldValue;
                $newValue = $newValue === null ? null : (int) $newValue;
            } elseif (in_array($field, ['requires_identity_document', 'poster_required'], true)) {
                $oldValue = $this->booleanValue($oldValue);
                $newValue = $this->booleanValue($newValue);
            } else {
                $oldValue = $oldValue === null ? null : (string) $oldValue;
                $newValue = $newValue === null ? null : (string) $newValue;
            }

            if ($oldValue !== $newValue) {
                $changed[] = $field;
            }
        }

        $oldDeadline = $this->storedDateTime($current['registration_deadline'] ?? null);
        if ($oldDeadline !== $data['registration_deadline']) {
            $changed[] = 'registration_deadline';
        }

        return $changed;
    }

    private function sessionsMatch(array $existingSessions, array $newSessions): bool
    {
        $existing = [];
        foreach ($existingSessions as $session) {
            $startsAt = $this->storedDateTime($session['starts_at'] ?? null);
            $endsAt = $this->storedDateTime($session['ends_at'] ?? null);

            if ($startsAt === null || $endsAt === null) {
                return false;
            }

            $existing[] = [
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
            ];
        }

        usort($existing, static function (array $left, array $right): int {
            return [$left['starts_at'], $left['ends_at']] <=> [$right['starts_at'], $right['ends_at']];
        });

        return $existing === $newSessions;
    }

    private function storedDateTime(mixed $value): ?string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->setTimezone(new DateTimeZone(self::TIMEZONE))->format('Y-m-d H:i:sP');
        }

        if (!is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            $date = new DateTimeImmutable($value);
        } catch (Throwable) {
            return null;
        }

        return $date->setTimezone(new DateTimeZone(self::TIMEZONE))->format('Y-m-d H:i:sP');
    }

    private function fetchActivity(int $activityId): array
    {
        $activity = $this->fetchActivityOrNull($activityId);

        if ($activity === null) {
            throw new ActivityNotFoundException('The activity could not be found.');
        }

        return $activity;
    }

    private function fetchActivityOrNull(int $activityId): ?array
    {
        $activity = $this->repository->findActivityById($activityId);

        return $activity === null ? null : $this->normalizeActivity($activity);
    }

    private function normalizeActivity(array $activity): array
    {
        $activity['activity_id'] = (int) $activity['activity_id'];
        $activity['category_id'] = (int) $activity['category_id'];
        $activity['organizing_office_id'] = (int) $activity['organizing_office_id'];
        $activity['created_by_user_id'] = (int) $activity['created_by_user_id'];
        $activity['updated_by_user_id'] = (int) $activity['updated_by_user_id'];
        $activity['requires_identity_document'] = $this->booleanValue($activity['requires_identity_document']);
        $activity['poster_required'] = $this->booleanValue($activity['poster_required']);
        $activity['category_is_active'] = $this->booleanValue($activity['category_is_active']);
        $activity['office_is_active'] = $this->booleanValue($activity['office_is_active']);
        $activity['attendees_registered'] = (int) ($activity['attendees_registered'] ?? 0);
        $activity['volunteers_registered'] = (int) ($activity['volunteers_registered'] ?? 0);
        $activity['attendees_pending'] = (int) ($activity['attendees_pending'] ?? 0);
        $activity['volunteers_pending'] = (int) ($activity['volunteers_pending'] ?? 0);
        $activity['attendees_remaining'] = isset($activity['attendees_remaining']) ? (int) $activity['attendees_remaining'] : null;
        $activity['volunteers_remaining'] = isset($activity['volunteers_remaining']) ? (int) $activity['volunteers_remaining'] : null;
        $activity['is_registration_open'] = $this->booleanValue($activity['is_registration_open'] ?? false);
        $activity['latest_status_note'] = isset($activity['latest_status_note'])
            ? (string) $activity['latest_status_note']
            : '';
        $sessions = isset($activity['sessions']) && is_array($activity['sessions'])
            ? $activity['sessions']
            : $this->repository->sessionsForActivity((int) $activity['activity_id']);
        $activity['sessions'] = array_map(static fn (array $session): array => [
            'session_id' => (int) $session['session_id'],
            'starts_at' => (string) $session['starts_at'],
            'ends_at' => (string) $session['ends_at'],
        ], $sessions);

        return $activity;
    }

    private function positiveInteger(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }

        if (is_string($value) && preg_match('/^\d+$/', trim($value)) === 1) {
            $number = (int) trim($value);

            return $number > 0 ? $number : null;
        }

        return null;
    }

    private function optionalPositiveInteger(mixed $value): int|false|null
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_int($value)) {
            return $value > 0 && $value <= 2147483647 ? $value : false;
        }

        if (is_string($value) && preg_match('/^\d+$/', trim($value)) === 1) {
            $number = (int) trim($value);

            return $number > 0 && $number <= 2147483647 ? $number : false;
        }

        return false;
    }

    private function booleanValue(mixed $value): bool
    {
        return $value === true
            || $value === 1
            || $value === '1'
            || (is_string($value) && in_array(strtolower(trim($value)), ['t', 'true', 'yes', 'on'], true));
    }

    private function length(string $value): int
    {
        return function_exists('mb_strlen') ? mb_strlen($value) : strlen($value);
    }

    private function transactional(callable $operation): mixed
    {
        $ownsTransaction = !$this->pdo->inTransaction();
        $savepoint = null;

        if ($ownsTransaction) {
            $this->pdo->beginTransaction();
        } else {
            $savepoint = 'activity_service_' . bin2hex(random_bytes(6));
            $this->pdo->exec('SAVEPOINT ' . $savepoint);
        }

        try {
            $result = $operation();

            if ($ownsTransaction) {
                $this->pdo->commit();
            } elseif ($savepoint !== null) {
                $this->pdo->exec('RELEASE SAVEPOINT ' . $savepoint);
            }

            return $result;
        } catch (Throwable $exception) {
            try {
                if ($ownsTransaction) {
                    if ($this->pdo->inTransaction()) {
                        $this->pdo->rollBack();
                    }
                } elseif ($savepoint !== null) {
                    $this->pdo->exec('ROLLBACK TO SAVEPOINT ' . $savepoint);
                    $this->pdo->exec('RELEASE SAVEPOINT ' . $savepoint);
                }
            } catch (Throwable $rollbackException) {
                error_log('TulongGIS activity transaction rollback failed: ' . $rollbackException->getMessage());
            }

            throw $exception;
        }
    }
}
