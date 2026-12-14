<?php
declare(strict_types=1);

final class ActivityRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function categories(bool $activeOnly = true): array
    {
        $sql = 'SELECT category_id, name, is_active FROM activity_categories';

        if ($activeOnly) {
            $sql .= ' WHERE is_active = TRUE';
        }

        $sql .= ' ORDER BY lower(name), category_id';

        $rows = $this->pdo->query($sql)->fetchAll();

        return array_map(static fn (array $row): array => [
            'category_id' => (int) $row['category_id'],
            'name' => (string) $row['name'],
            'is_active' => self::boolean($row['is_active']),
        ], $rows);
    }

    public function offices(bool $activeOnly = true): array
    {
        $sql = 'SELECT office_id, name, is_active FROM organizing_offices';

        if ($activeOnly) {
            $sql .= ' WHERE is_active = TRUE';
        }

        $sql .= ' ORDER BY lower(name), office_id';

        $rows = $this->pdo->query($sql)->fetchAll();

        return array_map(static fn (array $row): array => [
            'office_id' => (int) $row['office_id'],
            'name' => (string) $row['name'],
            'is_active' => self::boolean($row['is_active']),
        ], $rows);
    }

    public function findCategory(int $categoryId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT category_id, name, is_active
             FROM activity_categories
             WHERE category_id = :category_id'
        );
        $statement->execute(['category_id' => $categoryId]);
        $row = $statement->fetch();

        if (!is_array($row)) {
            return null;
        }

        return [
            'category_id' => (int) $row['category_id'],
            'name' => (string) $row['name'],
            'is_active' => self::boolean($row['is_active']),
        ];
    }

    public function findOffice(int $officeId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT office_id, name, is_active
             FROM organizing_offices
             WHERE office_id = :office_id'
        );
        $statement->execute(['office_id' => $officeId]);
        $row = $statement->fetch();

        if (!is_array($row)) {
            return null;
        }

        return [
            'office_id' => (int) $row['office_id'],
            'name' => (string) $row['name'],
            'is_active' => self::boolean($row['is_active']),
        ];
    }

    public function listActivities(bool $publishedOnly = false, ?string $search = null): array
    {
        $sql = 'SELECT a.*,
                       c.name AS category_name,
                       c.is_active AS category_is_active,
                       o.name AS office_name,
                       o.is_active AS office_is_active,
                       u.full_name AS creator_full_name,
                       lh.note AS latest_status_note,
                       fs.starts_at AS first_starts_at,
                       fs.ends_at AS first_ends_at
                FROM activities a
                JOIN activity_categories c ON c.category_id = a.category_id
                JOIN organizing_offices o ON o.office_id = a.organizing_office_id
                JOIN staff_users u ON u.user_id = a.created_by_user_id
                LEFT JOIN LATERAL (
                    SELECT h.note
                    FROM activity_status_history h
                    WHERE h.activity_id = a.activity_id
                    ORDER BY h.changed_at DESC, h.history_id DESC
                    LIMIT 1
                ) lh ON TRUE
                LEFT JOIN LATERAL (
                    SELECT s.starts_at, s.ends_at
                    FROM activity_sessions s
                    WHERE s.activity_id = a.activity_id
                    ORDER BY s.starts_at, s.session_id
                    LIMIT 1
                ) fs ON TRUE';

        $conditions = [];
        $parameters = [];

        if ($publishedOnly) {
            $conditions[] = "a.status = 'published'";
        }

        $search = trim((string) $search);
        if ($search !== '') {
            $conditions[] = '(a.title ILIKE :search
                OR a.description ILIKE :search
                OR a.location ILIKE :search
                OR a.reference ILIKE :search
                OR c.name ILIKE :search
                OR o.name ILIKE :search)';
            $parameters['search'] = '%' . $search . '%';
        }

        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY COALESCE(fs.starts_at, a.created_at), a.activity_id';

        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchAll();
    }

    public function findActivityById(int $activityId, bool $forUpdate = false): ?array
    {
        $sql = 'SELECT a.*,
                       c.name AS category_name,
                       c.is_active AS category_is_active,
                       o.name AS office_name,
                       o.is_active AS office_is_active,
                       u.full_name AS creator_full_name,
                       (SELECT h.note
                        FROM activity_status_history h
                        WHERE h.activity_id = a.activity_id
                        ORDER BY h.changed_at DESC, h.history_id DESC
                        LIMIT 1) AS latest_status_note
                FROM activities a
                JOIN activity_categories c ON c.category_id = a.category_id
                JOIN organizing_offices o ON o.office_id = a.organizing_office_id
                JOIN staff_users u ON u.user_id = a.created_by_user_id
                WHERE a.activity_id = :activity_id';

        if ($forUpdate) {
            $sql .= ' FOR UPDATE OF a';
        }

        $statement = $this->pdo->prepare($sql);
        $statement->execute(['activity_id' => $activityId]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    public function sessionsForActivity(int $activityId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT session_id, activity_id, starts_at, ends_at
             FROM activity_sessions
             WHERE activity_id = :activity_id
             ORDER BY starts_at, session_id'
        );
        $statement->execute(['activity_id' => $activityId]);

        return $statement->fetchAll();
    }

    public function insertActivity(array $data, int $actorUserId): array
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO activities (
                title,
                description,
                category_id,
                organizing_office_id,
                location,
                participation_type,
                attendee_capacity,
                volunteer_capacity,
                registration_deadline,
                requires_identity_document,
                creator_name,
                poster_required,
                status,
                created_by_user_id,
                updated_by_user_id
             ) VALUES (
                :title,
                :description,
                :category_id,
                :organizing_office_id,
                :location,
                :participation_type,
                :attendee_capacity,
                :volunteer_capacity,
                :registration_deadline,
                :requires_identity_document,
                :creator_name,
                :poster_required,
                :status,
                :created_by_user_id,
                :updated_by_user_id
             )
             RETURNING activity_id, reference, status, created_at'
        );

        $statement->bindValue(':title', $data['title'], PDO::PARAM_STR);
        $statement->bindValue(':description', $data['description'], PDO::PARAM_STR);
        $statement->bindValue(':category_id', $data['category_id'], PDO::PARAM_INT);
        $statement->bindValue(':organizing_office_id', $data['organizing_office_id'], PDO::PARAM_INT);
        $statement->bindValue(':location', $data['location'], PDO::PARAM_STR);
        $statement->bindValue(':participation_type', $data['participation_type'], PDO::PARAM_STR);
        $statement->bindValue(':attendee_capacity', $data['attendee_capacity'], $data['attendee_capacity'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $statement->bindValue(':volunteer_capacity', $data['volunteer_capacity'], $data['volunteer_capacity'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $statement->bindValue(':registration_deadline', $data['registration_deadline'], PDO::PARAM_STR);
        $statement->bindValue(':requires_identity_document', $data['requires_identity_document'], PDO::PARAM_BOOL);
        $statement->bindValue(':creator_name', $data['creator_name'], $data['creator_name'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':poster_required', $data['poster_required'], PDO::PARAM_BOOL);
        $statement->bindValue(':status', $data['status'], PDO::PARAM_STR);
        $statement->bindValue(':created_by_user_id', $actorUserId, PDO::PARAM_INT);
        $statement->bindValue(':updated_by_user_id', $actorUserId, PDO::PARAM_INT);
        $statement->execute();

        $row = $statement->fetch();

        return [
            'activity_id' => (int) $row['activity_id'],
            'reference' => (string) $row['reference'],
            'status' => (string) $row['status'],
            'created_at' => (string) $row['created_at'],
        ];
    }

    public function updateActivity(int $activityId, array $data, int $actorUserId): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE activities
             SET title = :title,
                 description = :description,
                 category_id = :category_id,
                 organizing_office_id = :organizing_office_id,
                 location = :location,
                 participation_type = :participation_type,
                 attendee_capacity = :attendee_capacity,
                 volunteer_capacity = :volunteer_capacity,
                 registration_deadline = :registration_deadline,
                 requires_identity_document = :requires_identity_document,
                 creator_name = :creator_name,
                 poster_required = :poster_required,
                 updated_by_user_id = :updated_by_user_id
             WHERE activity_id = :activity_id'
        );

        $statement->bindValue(':title', $data['title'], PDO::PARAM_STR);
        $statement->bindValue(':description', $data['description'], PDO::PARAM_STR);
        $statement->bindValue(':category_id', $data['category_id'], PDO::PARAM_INT);
        $statement->bindValue(':organizing_office_id', $data['organizing_office_id'], PDO::PARAM_INT);
        $statement->bindValue(':location', $data['location'], PDO::PARAM_STR);
        $statement->bindValue(':participation_type', $data['participation_type'], PDO::PARAM_STR);
        $statement->bindValue(':attendee_capacity', $data['attendee_capacity'], $data['attendee_capacity'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $statement->bindValue(':volunteer_capacity', $data['volunteer_capacity'], $data['volunteer_capacity'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $statement->bindValue(':registration_deadline', $data['registration_deadline'], PDO::PARAM_STR);
        $statement->bindValue(':requires_identity_document', $data['requires_identity_document'], PDO::PARAM_BOOL);
        $statement->bindValue(':creator_name', $data['creator_name'], $data['creator_name'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':poster_required', $data['poster_required'], PDO::PARAM_BOOL);
        $statement->bindValue(':updated_by_user_id', $actorUserId, PDO::PARAM_INT);
        $statement->bindValue(':activity_id', $activityId, PDO::PARAM_INT);
        $statement->execute();
    }

    public function updateStatus(int $activityId, string $status, int $actorUserId): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE activities
             SET status = :status,
                 updated_by_user_id = :updated_by_user_id
             WHERE activity_id = :activity_id'
        );
        $statement->execute([
            'status' => $status,
            'updated_by_user_id' => $actorUserId,
            'activity_id' => $activityId,
        ]);
    }

    public function deleteSessions(int $activityId): void
    {
        $statement = $this->pdo->prepare(
            'DELETE FROM activity_sessions WHERE activity_id = :activity_id'
        );
        $statement->execute(['activity_id' => $activityId]);
    }

    public function insertSession(int $activityId, string $startsAt, string $endsAt): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO activity_sessions (activity_id, starts_at, ends_at)
             VALUES (:activity_id, :starts_at, :ends_at)
             RETURNING session_id'
        );
        $statement->execute([
            'activity_id' => $activityId,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
        ]);

        return (int) $statement->fetchColumn();
    }

    public function insertInitialHistory(int $activityId, string $status, int $actorUserId): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO activity_status_history (
                activity_id,
                from_status,
                to_status,
                note,
                changed_by_user_id
             ) VALUES (
                :activity_id,
                NULL,
                :to_status,
                NULL,
                :changed_by_user_id
             )'
        );
        $statement->execute([
            'activity_id' => $activityId,
            'to_status' => $status,
            'changed_by_user_id' => $actorUserId,
        ]);
    }

    public function insertStatusHistory(
        int $activityId,
        string $fromStatus,
        string $toStatus,
        ?string $note,
        int $actorUserId
    ): void {
        $statement = $this->pdo->prepare(
            'INSERT INTO activity_status_history (
                activity_id,
                from_status,
                to_status,
                note,
                changed_by_user_id
             ) VALUES (
                :activity_id,
                :from_status,
                :to_status,
                :note,
                :changed_by_user_id
             )'
        );

        $statement->bindValue(':activity_id', $activityId, PDO::PARAM_INT);
        $statement->bindValue(':from_status', $fromStatus, PDO::PARAM_STR);
        $statement->bindValue(':to_status', $toStatus, PDO::PARAM_STR);
        $statement->bindValue(':note', $note, $note === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':changed_by_user_id', $actorUserId, PDO::PARAM_INT);
        $statement->execute();
    }

    public function insertAudit(
        string $action,
        int $actorUserId,
        string $actorUsername,
        int $activityId,
        array $details
    ): void {
        $statement = $this->pdo->prepare(
            'INSERT INTO audit_logs (
                actor_user_id,
                actor_username,
                action,
                entity_type,
                entity_id,
                details
             ) VALUES (
                :actor_user_id,
                :actor_username,
                :action,
                :entity_type,
                :entity_id,
                CAST(:details AS jsonb)
             )'
        );

        $statement->bindValue(':actor_user_id', $actorUserId, PDO::PARAM_INT);
        $statement->bindValue(':actor_username', $actorUsername, PDO::PARAM_STR);
        $statement->bindValue(':action', $action, PDO::PARAM_STR);
        $statement->bindValue(':entity_type', 'activity', PDO::PARAM_STR);
        $statement->bindValue(':entity_id', $activityId, PDO::PARAM_INT);
        $statement->bindValue(
            ':details',
            json_encode($details, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            PDO::PARAM_STR
        );
        $statement->execute();
    }

    private static function boolean(mixed $value): bool
    {
        return $value === true
            || $value === 1
            || $value === '1'
            || $value === 't'
            || $value === 'true';
    }
}
