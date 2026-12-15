<?php
declare(strict_types=1);

final class AttendanceRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function listApprovedForActivity(
        int $activityId,
        ?string $search = null,
        int $limit = 25,
        int $offset = 0
    ): array {
        $search = $search !== null ? trim($search) : '';
        $sql = 'SELECT
                    r.registration_id,
                    r.reference,
                    r.participation_role,
                    r.is_walk_in,
                    res.resident_id,
                    res.full_name AS resident_name,
                    res.contact_number,
                    res.purok_address,
                    att.attendance_id,
                    att.status AS attendance_status,
                    att.recorded_at,
                    att.updated_at AS attendance_updated_at,
                    su.username AS recorded_by_username
                FROM public.registrations r
                JOIN public.residents res ON res.resident_id = r.resident_id
                LEFT JOIN public.attendance att ON att.registration_id = r.registration_id
                LEFT JOIN public.staff_users su ON su.user_id = att.recorded_by_user_id
                WHERE r.activity_id = :activity_id
                  AND r.status = \'approved\'';

        if ($search !== '') {
            $sql .= ' AND (
                r.reference ILIKE :search
                OR res.full_name ILIKE :search
                OR res.contact_number ILIKE :search
            )';
        }

        $sql .= ' ORDER BY res.full_name ASC, r.registration_id ASC LIMIT :limit OFFSET :offset';

        $statement = $this->pdo->prepare($sql);
        $statement->bindValue(':activity_id', $activityId, PDO::PARAM_INT);
        if ($search !== '') {
            $statement->bindValue(':search', '%' . $search . '%', PDO::PARAM_STR);
        }
        $statement->bindValue(':limit', max(1, min($limit, 100)), PDO::PARAM_INT);
        $statement->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    public function countApprovedForActivity(int $activityId, ?string $search = null): int
    {
        $search = $search !== null ? trim($search) : '';
        $sql = 'SELECT count(*)
                FROM public.registrations r
                JOIN public.residents res ON res.resident_id = r.resident_id
                WHERE r.activity_id = :activity_id
                  AND r.status = \'approved\'';

        if ($search !== '') {
            $sql .= ' AND (
                r.reference ILIKE :search
                OR res.full_name ILIKE :search
                OR res.contact_number ILIKE :search
            )';
        }

        $statement = $this->pdo->prepare($sql);
        $statement->bindValue(':activity_id', $activityId, PDO::PARAM_INT);
        if ($search !== '') {
            $statement->bindValue(':search', '%' . $search . '%', PDO::PARAM_STR);
        }
        $statement->execute();

        return (int) $statement->fetchColumn();
    }

    public function activityAttendanceTotals(int $activityId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT
                count(*) AS approved_total,
                count(*) FILTER (WHERE att.status = \'present\') AS present_count,
                count(*) FILTER (WHERE att.status = \'absent\') AS absent_count,
                count(*) FILTER (WHERE att.attendance_id IS NULL) AS unmarked_count
             FROM public.registrations r
             LEFT JOIN public.attendance att ON att.registration_id = r.registration_id
             WHERE r.activity_id = :activity_id
               AND r.status = \'approved\''
        );
        $statement->bindValue(':activity_id', $activityId, PDO::PARAM_INT);
        $statement->execute();
        $row = $statement->fetch();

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

    public function findRegistrationEligibility(int $registrationId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT
                r.registration_id,
                r.reference,
                r.activity_id,
                r.status,
                res.full_name AS resident_name,
                att.status AS attendance_status
             FROM public.registrations r
             JOIN public.residents res ON res.resident_id = r.resident_id
             LEFT JOIN public.attendance att ON att.registration_id = r.registration_id
             WHERE r.registration_id = :registration_id'
        );
        $statement->bindValue(':registration_id', $registrationId, PDO::PARAM_INT);
        $statement->execute();
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    public function recordAttendance(
        int $registrationId,
        string $status,
        int $actorUserId,
        string $actorUsername
    ): void {
        $statement = $this->pdo->prepare(
            'CALL public.sp_record_attendance(
                :registration_id,
                :status,
                :actor_user_id,
                :actor_username
            )'
        );
        $statement->bindValue(':registration_id', $registrationId, PDO::PARAM_INT);
        $statement->bindValue(':status', $status, PDO::PARAM_STR);
        $statement->bindValue(':actor_user_id', $actorUserId, PDO::PARAM_INT);
        $statement->bindValue(':actor_username', $actorUsername, PDO::PARAM_STR);
        $statement->execute();
    }
}
