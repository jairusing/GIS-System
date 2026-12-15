<?php
declare(strict_types=1);

final class ResidentRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function countOperationalResidents(?string $search = null): int
    {
        $stmt = $this->pdo->prepare('SELECT public.fn_count_operational_residents(:search)');
        $stmt->bindValue(':search', $search === null || trim($search) === '' ? null : trim($search), $search === null || trim($search) === '' ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    public function listOperationalResidents(?string $search = null, int $limit = 25, int $offset = 0): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM public.fn_list_operational_residents(:search, :limit, :offset)');
        $stmt->bindValue(':search', $search === null || trim($search) === '' ? null : trim($search), $search === null || trim($search) === '' ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':limit', max(1, min($limit, 100)), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll() ?: [];
    }

    public function findOperationalResidentById(int $residentId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT resident_id, full_name, contact_number, purok_address, age, created_at, updated_at
             FROM public.residents
             WHERE resident_id = :resident_id
               AND full_name NOT LIKE 'DBA Resident %'"
        );
        $stmt->bindValue(':resident_id', $residentId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public function listResidentParticipationHistory(int $residentId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT
                r.registration_id,
                r.reference,
                r.participation_role,
                r.status AS registration_status,
                r.is_walk_in,
                r.created_at,
                a.activity_id,
                a.reference AS activity_reference,
                a.title AS activity_title,
                att.status AS attendance_status,
                att.recorded_at AS attendance_recorded_at
             FROM public.registrations r
             JOIN public.activities a ON a.activity_id = r.activity_id
             LEFT JOIN public.attendance att ON att.registration_id = r.registration_id
             WHERE r.resident_id = :resident_id
               AND a.title NOT LIKE '[DBA-SYNTHETIC]%'
             ORDER BY r.created_at DESC, r.registration_id DESC"
        );
        $stmt->bindValue(':resident_id', $residentId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll() ?: [];
    }

    public function updateResident(
        int $residentId,
        string $fullName,
        string $contactNumber,
        ?string $purokAddress,
        int $actorUserId,
        string $actorUsername
    ): void {
        $stmt = $this->pdo->prepare(
            'CALL public.sp_update_resident(:resident_id, :full_name, :contact_number, :purok_address, :actor_user_id, :actor_username)'
        );
        $stmt->bindValue(':resident_id', $residentId, PDO::PARAM_INT);
        $stmt->bindValue(':full_name', $fullName, PDO::PARAM_STR);
        $stmt->bindValue(':contact_number', $contactNumber, PDO::PARAM_STR);
        $stmt->bindValue(':purok_address', $purokAddress, $purokAddress === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':actor_user_id', $actorUserId, PDO::PARAM_INT);
        $stmt->bindValue(':actor_username', $actorUsername, PDO::PARAM_STR);
        $stmt->execute();
    }

    public function listResidentPortalAccounts(int $limit = 50): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT
                ra.resident_account_id,
                ra.username,
                ra.full_name,
                ra.contact_number,
                ra.is_active,
                ra.is_demo,
                ra.verification_status,
                ra.verified_at,
                ra.verification_note,
                ra.created_at,
                su.username AS verified_by_username
             FROM public.resident_accounts ra
             LEFT JOIN public.staff_users su ON su.user_id = ra.verified_by_user_id
             ORDER BY
                CASE ra.verification_status
                    WHEN 'pending' THEN 0
                    WHEN 'verified' THEN 1
                    WHEN 'rejected' THEN 2
                    ELSE 3
                END,
                ra.created_at DESC,
                ra.resident_account_id DESC
             LIMIT :limit"
        );
        $stmt->bindValue(':limit', max(1, min($limit, 100)), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll() ?: [];
    }

    public function listVerificationAuditLogs(int $limit = 15): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT audit_id, actor_username, action, entity_id, details, created_at
             FROM public.audit_logs
             WHERE entity_type = 'resident_account'
               AND action = 'resident_account.verification_updated'
             ORDER BY audit_id DESC
             LIMIT :limit"
        );
        $stmt->bindValue(':limit', max(1, min($limit, 50)), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll() ?: [];
    }

    public function verifyResidentAccount(
        int $residentAccountId,
        string $status,
        ?string $note,
        int $actorUserId,
        string $actorUsername
    ): void {
        $stmt = $this->pdo->prepare(
            'CALL public.sp_verify_resident_account(:resident_account_id, :verification_status, :verification_note, :actor_user_id, :actor_username)'
        );
        $stmt->bindValue(':resident_account_id', $residentAccountId, PDO::PARAM_INT);
        $stmt->bindValue(':verification_status', $status, PDO::PARAM_STR);
        $stmt->bindValue(':verification_note', $note, $note === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':actor_user_id', $actorUserId, PDO::PARAM_INT);
        $stmt->bindValue(':actor_username', $actorUsername, PDO::PARAM_STR);
        $stmt->execute();
    }
}
