<?php
declare(strict_types=1);

/**
 * TulongGIS — Operational Report & CSV Export Service.
 * Excludes [DBA-SYNTHETIC] scale-test activities and their registrations.
 */
final class ReportService
{
    public function __construct(private PDO $pdo)
    {
    }

    public function operationalActivityFilterOptions(): array
    {
        return $this->pdo->query(
            "SELECT activity_id, reference, title, status
             FROM public.activities
             WHERE title NOT LIKE '[DBA-SYNTHETIC]%'
             ORDER BY activity_id DESC"
        )->fetchAll() ?: [];
    }

    public function activityReport(?string $status = null, ?int $categoryId = null): array
    {
        $status = $status !== null ? strtolower(trim($status)) : '';
        $sql = "SELECT
                    a.activity_id,
                    a.reference,
                    a.title,
                    c.name AS category_name,
                    o.name AS office_name,
                    a.status,
                    a.participation_type,
                    a.attendee_capacity,
                    a.volunteer_capacity,
                    a.registration_deadline,
                    COALESCE(cnt.attendees_approved, 0) AS attendees_approved,
                    COALESCE(cnt.volunteers_approved, 0) AS volunteers_approved,
                    (
                        SELECT min(s.starts_at)
                        FROM public.activity_sessions s
                        WHERE s.activity_id = a.activity_id
                    ) AS first_starts_at,
                    (
                        SELECT count(*)
                        FROM public.activity_sessions s
                        WHERE s.activity_id = a.activity_id
                    ) AS session_count
                FROM public.activities a
                JOIN public.activity_categories c ON c.category_id = a.category_id
                JOIN public.organizing_offices o ON o.office_id = a.organizing_office_id
                LEFT JOIN LATERAL public.fn_activity_registration_counts(a.activity_id) cnt ON true
                WHERE a.title NOT LIKE '[DBA-SYNTHETIC]%'";

        if ($status !== '') {
            $sql .= ' AND a.status = :status';
        }
        if ($categoryId !== null && $categoryId > 0) {
            $sql .= ' AND a.category_id = :category_id';
        }

        $sql .= ' ORDER BY a.activity_id DESC';

        $stmt = $this->pdo->prepare($sql);
        if ($status !== '') {
            $stmt->bindValue(':status', $status, PDO::PARAM_STR);
        }
        if ($categoryId !== null && $categoryId > 0) {
            $stmt->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
        }
        $stmt->execute();

        return $stmt->fetchAll() ?: [];
    }

    public function countRegistrationReport(?int $activityId = null, ?string $status = null, ?string $role = null): int
    {
        [$where, $params] = $this->registrationWhere($activityId, $status, $role);
        $stmt = $this->pdo->prepare(
            "SELECT count(*)
             FROM public.registrations r
             JOIN public.activities a ON a.activity_id = r.activity_id
             WHERE {$where}"
        );
        $this->bindParams($stmt, $params);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    public function registrationReport(
        ?int $activityId = null,
        ?string $status = null,
        ?string $role = null,
        ?int $limit = 25,
        int $offset = 0
    ): array {
        [$where, $params] = $this->registrationWhere($activityId, $status, $role);
        $sql = "SELECT
                    r.registration_id,
                    r.reference,
                    res.full_name AS resident_name,
                    a.activity_id,
                    a.reference AS activity_reference,
                    a.title AS activity_title,
                    r.participation_role,
                    r.is_walk_in,
                    r.status,
                    r.created_at
                FROM public.registrations r
                JOIN public.residents res ON res.resident_id = r.resident_id
                JOIN public.activities a ON a.activity_id = r.activity_id
                WHERE {$where}
                ORDER BY r.created_at DESC, r.registration_id DESC";

        if ($limit !== null) {
            $sql .= ' LIMIT :limit OFFSET :offset';
        }

        $stmt = $this->pdo->prepare($sql);
        $this->bindParams($stmt, $params);
        if ($limit !== null) {
            $stmt->bindValue(':limit', max(1, min($limit, 100)), PDO::PARAM_INT);
            $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        }
        $stmt->execute();

        return $stmt->fetchAll() ?: [];
    }

    public function attendanceTotals(?int $activityId = null): array
    {
        $sql = "SELECT
                    count(*) AS approved_total,
                    count(*) FILTER (WHERE att.status = 'present') AS present_count,
                    count(*) FILTER (WHERE att.status = 'absent') AS absent_count,
                    count(*) FILTER (WHERE att.attendance_id IS NULL) AS unmarked_count
                FROM public.registrations r
                JOIN public.activities a ON a.activity_id = r.activity_id
                LEFT JOIN public.attendance att ON att.registration_id = r.registration_id
                WHERE a.title NOT LIKE '[DBA-SYNTHETIC]%'
                  AND r.status = 'approved'";

        if ($activityId !== null && $activityId > 0) {
            $sql .= ' AND r.activity_id = :activity_id';
        }

        $stmt = $this->pdo->prepare($sql);
        if ($activityId !== null && $activityId > 0) {
            $stmt->bindValue(':activity_id', $activityId, PDO::PARAM_INT);
        }
        $stmt->execute();
        $row = $stmt->fetch();

        return is_array($row) ? [
            'approved_total' => (int) ($row['approved_total'] ?? 0),
            'present_count' => (int) ($row['present_count'] ?? 0),
            'absent_count' => (int) ($row['absent_count'] ?? 0),
            'unmarked_count' => (int) ($row['unmarked_count'] ?? 0),
        ] : [
            'approved_total' => 0,
            'present_count' => 0,
            'absent_count' => 0,
            'unmarked_count' => 0,
        ];
    }

    public function countAttendanceReport(?int $activityId = null, ?string $attendanceStatus = null): int
    {
        [$where, $params] = $this->attendanceWhere($activityId, $attendanceStatus);
        $stmt = $this->pdo->prepare(
            "SELECT count(*)
             FROM public.registrations r
             JOIN public.activities a ON a.activity_id = r.activity_id
             LEFT JOIN public.attendance att ON att.registration_id = r.registration_id
             WHERE {$where}"
        );
        $this->bindParams($stmt, $params);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    public function attendanceReport(
        ?int $activityId = null,
        ?string $attendanceStatus = null,
        ?int $limit = 25,
        int $offset = 0
    ): array {
        [$where, $params] = $this->attendanceWhere($activityId, $attendanceStatus);
        $sql = "SELECT
                    a.activity_id,
                    a.reference AS activity_reference,
                    a.title AS activity_title,
                    res.full_name AS resident_name,
                    r.reference AS registration_reference,
                    r.participation_role,
                    COALESCE(att.status, 'unmarked') AS attendance_status,
                    att.recorded_at
                FROM public.registrations r
                JOIN public.residents res ON res.resident_id = r.resident_id
                JOIN public.activities a ON a.activity_id = r.activity_id
                LEFT JOIN public.attendance att ON att.registration_id = r.registration_id
                WHERE {$where}
                ORDER BY a.activity_id DESC, res.full_name ASC";

        if ($limit !== null) {
            $sql .= ' LIMIT :limit OFFSET :offset';
        }

        $stmt = $this->pdo->prepare($sql);
        $this->bindParams($stmt, $params);
        if ($limit !== null) {
            $stmt->bindValue(':limit', max(1, min($limit, 100)), PDO::PARAM_INT);
            $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        }
        $stmt->execute();

        return $stmt->fetchAll() ?: [];
    }

    public static function sanitizeCsvCell(string $value): string
    {
        if ($value !== '' && preg_match('/^[=+\-@\t\r]/', $value) === 1) {
            return "'" . $value;
        }

        return $value;
    }

    private function registrationWhere(?int $activityId, ?string $status, ?string $role): array
    {
        $clauses = ["a.title NOT LIKE '[DBA-SYNTHETIC]%'"];
        $params = [];

        if ($activityId !== null && $activityId > 0) {
            $clauses[] = 'r.activity_id = :activity_id';
            $params[':activity_id'] = [$activityId, PDO::PARAM_INT];
        }

        $status = $status !== null ? strtolower(trim($status)) : '';
        if (in_array($status, ['pending', 'approved', 'rejected', 'cancelled'], true)) {
            $clauses[] = 'r.status = :status';
            $params[':status'] = [$status, PDO::PARAM_STR];
        }

        $role = $role !== null ? strtolower(trim($role)) : '';
        if (in_array($role, ['attendee', 'volunteer'], true)) {
            $clauses[] = 'r.participation_role = :role';
            $params[':role'] = [$role, PDO::PARAM_STR];
        }

        return [implode(' AND ', $clauses), $params];
    }

    private function attendanceWhere(?int $activityId, ?string $attendanceStatus): array
    {
        $clauses = [
            "a.title NOT LIKE '[DBA-SYNTHETIC]%'",
            "r.status = 'approved'",
        ];
        $params = [];

        if ($activityId !== null && $activityId > 0) {
            $clauses[] = 'r.activity_id = :activity_id';
            $params[':activity_id'] = [$activityId, PDO::PARAM_INT];
        }

        $attendanceStatus = $attendanceStatus !== null ? strtolower(trim($attendanceStatus)) : '';
        if ($attendanceStatus === 'unmarked') {
            $clauses[] = 'att.attendance_id IS NULL';
        } elseif (in_array($attendanceStatus, ['present', 'absent'], true)) {
            $clauses[] = 'att.status = :att_status';
            $params[':att_status'] = [$attendanceStatus, PDO::PARAM_STR];
        }

        return [implode(' AND ', $clauses), $params];
    }

    private function bindParams(PDOStatement $stmt, array $params): void
    {
        foreach ($params as $key => [$value, $type]) {
            $stmt->bindValue($key, $value, $type);
        }
    }
}
