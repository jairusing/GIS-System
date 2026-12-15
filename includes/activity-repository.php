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
        return $this->listActivitiesPage($publishedOnly, $search, null, null, null, 0);
    }

    public function listActivitiesPage(
        bool $publishedOnly = false,
        ?string $search = null,
        ?string $status = null,
        ?string $categoryName = null,
        ?int $limit = 25,
        int $offset = 0
    ): array {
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

        [$whereSql, $parameters] = $this->buildActivityFilterWhere($publishedOnly, $search, $status, $categoryName);
        $sql .= $whereSql;
        $sql .= ' ORDER BY COALESCE(fs.starts_at, a.created_at) DESC, a.activity_id DESC';

        if ($limit !== null) {
            $sql .= ' LIMIT :limit OFFSET :offset';
        }

        $statement = $this->pdo->prepare($sql);
        foreach ($parameters as $key => $value) {
            $statement->bindValue(':' . $key, $value, PDO::PARAM_STR);
        }
        if ($limit !== null) {
            $statement->bindValue(':limit', max(1, min($limit, 100)), PDO::PARAM_INT);
            $statement->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        }
        $statement->execute();

        return $this->hydrateActivities($statement->fetchAll());
    }

    public function countActivities(
        bool $publishedOnly = false,
        ?string $search = null,
        ?string $status = null,
        ?string $categoryName = null
    ): int {
        $sql = 'SELECT count(*)
                FROM activities a
                JOIN activity_categories c ON c.category_id = a.category_id
                JOIN organizing_offices o ON o.office_id = a.organizing_office_id';

        [$whereSql, $parameters] = $this->buildActivityFilterWhere($publishedOnly, $search, $status, $categoryName);
        $statement = $this->pdo->prepare($sql . $whereSql);
        foreach ($parameters as $key => $value) {
            $statement->bindValue(':' . $key, $value, PDO::PARAM_STR);
        }
        $statement->execute();

        return (int) $statement->fetchColumn();
    }

    public function activitySummaryCounts(): array
    {
        $summary = [
            'total' => 0,
            'published' => 0,
            'draft' => 0,
            'postponed' => 0,
            'cancelled' => 0,
            'completed' => 0,
        ];

        $rows = $this->pdo->query(
            "SELECT status, count(*) AS cnt
             FROM activities
             WHERE title NOT LIKE '[DBA-SYNTHETIC]%'
             GROUP BY status"
        )->fetchAll();
        foreach ($rows as $row) {
            $status = (string) $row['status'];
            $count = (int) $row['cnt'];
            $summary['total'] += $count;
            if (isset($summary[$status])) {
                $summary[$status] = $count;
            }
        }

        return $summary;
    }

    private function buildActivityFilterWhere(
        bool $publishedOnly,
        ?string $search,
        ?string $status,
        ?string $categoryName
    ): array {
        $conditions = [];
        $parameters = [];

        if ($publishedOnly) {
            $conditions[] = "a.status = 'published'";
        } elseif ($status !== null && trim($status) !== '') {
            $conditions[] = 'a.status = :status';
            $parameters['status'] = strtolower(trim($status));
        }

        if ($categoryName !== null && trim($categoryName) !== '') {
            $conditions[] = 'c.name = :category_name';
            $parameters['category_name'] = trim($categoryName);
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

        return [$conditions !== [] ? ' WHERE ' . implode(' AND ', $conditions) : '', $parameters];
    }

    private function hydrateActivities(array $rows): array
    {
        if ($rows === []) {
            return [];
        }

        $ids = array_map(static fn (array $row): int => (int) $row['activity_id'], $rows);
        $pgArray = '{' . implode(',', $ids) . '}';

        $countStmt = $this->pdo->prepare(
            'SELECT * FROM public.fn_activity_registration_counts_batch(CAST(:ids AS bigint[]))'
        );
        $countStmt->execute(['ids' => $pgArray]);
        $countsById = [];
        foreach ($countStmt->fetchAll() as $rc) {
            $countsById[(int) $rc['activity_id']] = $rc;
        }

        $sessStmt = $this->pdo->prepare(
            'SELECT session_id, activity_id, starts_at, ends_at
             FROM activity_sessions
             WHERE activity_id = ANY(CAST(:ids AS bigint[]))
             ORDER BY activity_id, starts_at, session_id'
        );
        $sessStmt->execute(['ids' => $pgArray]);
        $sessionsById = [];
        foreach ($sessStmt->fetchAll() as $session) {
            $sessionsById[(int) $session['activity_id']][] = $session;
        }

        foreach ($rows as &$row) {
            $id = (int) $row['activity_id'];
            $rc = $countsById[$id] ?? null;
            $row['attendees_registered'] = $rc !== null ? (int) $rc['attendees_approved'] : 0;
            $row['volunteers_registered'] = $rc !== null ? (int) $rc['volunteers_approved'] : 0;
            $row['attendees_pending'] = $rc !== null ? (int) $rc['attendees_pending'] : 0;
            $row['volunteers_pending'] = $rc !== null ? (int) $rc['volunteers_pending'] : 0;
            $row['attendees_remaining'] = $rc !== null && $rc['attendees_remaining'] !== null ? (int) $rc['attendees_remaining'] : null;
            $row['volunteers_remaining'] = $rc !== null && $rc['volunteers_remaining'] !== null ? (int) $rc['volunteers_remaining'] : null;
            $row['is_registration_open'] = $rc !== null ? self::boolean($rc['is_registration_open']) : false;
            $row['sessions'] = $sessionsById[$id] ?? [];
        }
        unset($row);

        return $rows;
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
                        LIMIT 1) AS latest_status_note,
                       COALESCE(rc.attendees_approved, 0) AS attendees_registered,
                       COALESCE(rc.volunteers_approved, 0) AS volunteers_registered,
                       COALESCE(rc.attendees_pending, 0) AS attendees_pending,
                       COALESCE(rc.volunteers_pending, 0) AS volunteers_pending,
                       rc.attendees_remaining,
                       rc.volunteers_remaining,
                       COALESCE(rc.is_registration_open, FALSE) AS is_registration_open
                FROM activities a
                JOIN activity_categories c ON c.category_id = a.category_id
                JOIN organizing_offices o ON o.office_id = a.organizing_office_id
                JOIN staff_users u ON u.user_id = a.created_by_user_id
                LEFT JOIN public.fn_activity_registration_counts(a.activity_id) rc ON rc.activity_id = a.activity_id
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

    public function createActivity(array $data, int $actorUserId, string $actorUsername): array
    {
        $statement = $this->pdo->prepare(
            'CALL public.sp_create_activity(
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
                CAST(:sessions AS jsonb),
                :actor_user_id,
                :actor_username,
                NULL,
                NULL,
                NULL,
                NULL
            )'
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
        $statement->bindValue(
            ':sessions',
            json_encode($data['sessions'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
            PDO::PARAM_STR
        );
        $statement->bindValue(':actor_user_id', $actorUserId, PDO::PARAM_INT);
        $statement->bindValue(':actor_username', $actorUsername, PDO::PARAM_STR);
        $statement->execute();

        $row = $statement->fetch();

        return [
            'activity_id' => (int) $row['p_activity_id'],
            'reference' => (string) $row['p_reference'],
            'status' => (string) $row['p_status'],
            'created_at' => (string) $row['p_created_at'],
        ];
    }

    public function updateActivity(
        int $activityId,
        array $data,
        int $actorUserId,
        string $actorUsername,
        array $auditDetails
    ): void {
        $statement = $this->pdo->prepare(
            'CALL public.sp_update_activity(
                :activity_id,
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
                CAST(:sessions AS jsonb),
                :actor_user_id,
                :actor_username,
                CAST(:audit_details AS jsonb)
            )'
        );

        $statement->bindValue(':activity_id', $activityId, PDO::PARAM_INT);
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
        $statement->bindValue(
            ':sessions',
            json_encode($data['sessions'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
            PDO::PARAM_STR
        );
        $statement->bindValue(':actor_user_id', $actorUserId, PDO::PARAM_INT);
        $statement->bindValue(':actor_username', $actorUsername, PDO::PARAM_STR);
        $statement->bindValue(
            ':audit_details',
            json_encode($auditDetails, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            PDO::PARAM_STR
        );
        $statement->execute();
    }

    public function changeStatus(
        int $activityId,
        string $toStatus,
        ?string $note,
        int $actorUserId,
        string $actorUsername
    ): void {
        $statement = $this->pdo->prepare(
            'CALL public.sp_change_activity_status(
                :activity_id,
                :to_status,
                :note,
                :actor_user_id,
                :actor_username
            )'
        );

        $statement->bindValue(':activity_id', $activityId, PDO::PARAM_INT);
        $statement->bindValue(':to_status', $toStatus, PDO::PARAM_STR);
        $statement->bindValue(':note', $note, $note === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':actor_user_id', $actorUserId, PDO::PARAM_INT);
        $statement->bindValue(':actor_username', $actorUsername, PDO::PARAM_STR);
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
