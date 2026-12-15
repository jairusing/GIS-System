<?php
declare(strict_types=1);

final class RegistrationRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function activityCounts(?int $activityId = null): array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM public.fn_activity_registration_counts(:activity_id)'
        );
        $statement->bindValue(':activity_id', $activityId, $activityId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    public function findByReference(string $reference): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM public.fn_lookup_registration_by_reference(:reference)'
        );
        $statement->execute(['reference' => $reference]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    public function listForResidentAccount(int $residentAccountId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM public.fn_list_resident_account_registrations(:resident_account_id)'
        );
        $statement->bindValue(':resident_account_id', $residentAccountId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    public function listRegistrations(
        ?int $activityId = null,
        ?string $status = null,
        ?string $search = null,
        int $limit = 25,
        int $offset = 0
    ): array {
        $statement = $this->pdo->prepare(
            'SELECT * FROM public.fn_list_registrations(:activity_id, :status, :search, :limit, :offset)'
        );
        $statement->bindValue(':activity_id', $activityId, $activityId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $statement->bindValue(':status', $status, $status === null || trim($status) === '' ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':search', $search, $search === null || trim($search) === '' ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':limit', max(1, min($limit, 100)), PDO::PARAM_INT);
        $statement->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    public function countRegistrations(?int $activityId = null, ?string $status = null, ?string $search = null): int
    {
        $statement = $this->pdo->prepare(
            'SELECT public.fn_count_registrations(:activity_id, :status, :search)'
        );
        $statement->bindValue(':activity_id', $activityId, $activityId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $statement->bindValue(':status', $status, $status === null || trim($status) === '' ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':search', $search, $search === null || trim($search) === '' ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->execute();

        return (int) $statement->fetchColumn();
    }

    public function activityFilterOptions(int $limit = 100): array
    {
        $statement = $this->pdo->prepare('SELECT * FROM public.fn_activity_filter_options(:limit)');
        $statement->bindValue(':limit', max(1, min($limit, 500)), PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    public function submitRegistration(array $data, ?array $staffActor, ?int $residentAccountId = null): array
    {
        if ($residentAccountId !== null && $residentAccountId > 0 && empty($data['is_walk_in'])) {
            $statement = $this->pdo->prepare(
                'CALL public.sp_submit_resident_registration(
                    :activity_id,
                    :full_name,
                    :contact_number,
                    :purok_address,
                    :age,
                    :participation_role,
                    :resident_account_id,
                    NULL,
                    NULL
                )'
            );
            $statement->bindValue(':activity_id', $data['activity_id'], PDO::PARAM_INT);
            $statement->bindValue(':full_name', $data['full_name'], PDO::PARAM_STR);
            $statement->bindValue(':contact_number', $data['contact_number'], PDO::PARAM_STR);
            $statement->bindValue(':purok_address', $data['purok_address'], $data['purok_address'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $statement->bindValue(':age', $data['age'], $data['age'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $statement->bindValue(':participation_role', $data['participation_role'], PDO::PARAM_STR);
            $statement->bindValue(':resident_account_id', $residentAccountId, PDO::PARAM_INT);
            $statement->execute();

            $row = $statement->fetch();

            return [
                'registration_id' => (int) $row['p_registration_id'],
                'reference' => (string) $row['p_reference'],
            ];
        }

        $statement = $this->pdo->prepare(
            'CALL public.sp_submit_registration(
                :activity_id,
                :full_name,
                :contact_number,
                :purok_address,
                :age,
                :participation_role,
                :is_walk_in,
                :encoded_by_user_id,
                :encoded_by_username,
                NULL,
                NULL
            )'
        );

        $actorId = $staffActor !== null ? (int) $staffActor['user_id'] : null;
        $actorUsername = $staffActor !== null ? (string) $staffActor['username'] : null;

        $statement->bindValue(':activity_id', $data['activity_id'], PDO::PARAM_INT);
        $statement->bindValue(':full_name', $data['full_name'], PDO::PARAM_STR);
        $statement->bindValue(':contact_number', $data['contact_number'], PDO::PARAM_STR);
        $statement->bindValue(':purok_address', $data['purok_address'], $data['purok_address'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':age', $data['age'], $data['age'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $statement->bindValue(':participation_role', $data['participation_role'], PDO::PARAM_STR);
        $statement->bindValue(':is_walk_in', $data['is_walk_in'], PDO::PARAM_BOOL);
        $statement->bindValue(':encoded_by_user_id', $actorId, $actorId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $statement->bindValue(':encoded_by_username', $actorUsername, $actorUsername === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->execute();

        $row = $statement->fetch();

        return [
            'registration_id' => (int) $row['p_registration_id'],
            'reference' => (string) $row['p_reference'],
        ];
    }

    public function recordPrivacyConsent(
        string $context,
        string $noticeVersion,
        ?int $residentAccountId,
        int $registrationId
    ): void {
        $statement = $this->pdo->prepare(
            'CALL public.sp_record_privacy_consent(
                :context,
                :notice_version,
                :resident_account_id,
                :registration_id
            )'
        );
        $statement->bindValue(':context', $context, PDO::PARAM_STR);
        $statement->bindValue(':notice_version', $noticeVersion, PDO::PARAM_STR);
        $statement->bindValue(
            ':resident_account_id',
            $residentAccountId,
            $residentAccountId === null ? PDO::PARAM_NULL : PDO::PARAM_INT
        );
        $statement->bindValue(':registration_id', $registrationId, PDO::PARAM_INT);
        $statement->execute();
    }

    public function decideRegistration(
        int $registrationId,
        string $decision,
        ?string $note,
        int $actorUserId,
        string $actorUsername
    ): void {
        $statement = $this->pdo->prepare(
            'CALL public.sp_decide_registration(
                :registration_id,
                :decision,
                :note,
                :actor_user_id,
                :actor_username
            )'
        );

        $statement->bindValue(':registration_id', $registrationId, PDO::PARAM_INT);
        $statement->bindValue(':decision', $decision, PDO::PARAM_STR);
        $statement->bindValue(':note', $note, $note === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':actor_user_id', $actorUserId, PDO::PARAM_INT);
        $statement->bindValue(':actor_username', $actorUsername, PDO::PARAM_STR);
        $statement->execute();
    }

    public function dashboardSummary(): array
    {
        $row = $this->pdo->query('SELECT * FROM public.fn_dashboard_summary()')->fetch();

        return is_array($row) ? $row : [];
    }

    public function operationalDashboardSummary(): array
    {
        $row = $this->pdo->query('SELECT * FROM public.fn_operational_dashboard_summary()')->fetch();

        return is_array($row) ? $row : [];
    }

    public function operationalPendingRegistrations(int $limit = 5): array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM public.fn_list_operational_pending_registrations(:limit)'
        );
        $statement->bindValue(':limit', max(1, min($limit, 25)), PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }
}
