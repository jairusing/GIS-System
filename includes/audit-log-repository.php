<?php
declare(strict_types=1);

final class AuditLogRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /**
     * @return array<int, string>
     */
    public function distinctActions(): array
    {
        return $this->pdo->query(
            'SELECT DISTINCT action FROM public.audit_logs ORDER BY action ASC'
        )->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }

    public function countLogs(
        ?string $search = null,
        ?string $action = null,
        ?string $dateFrom = null,
        ?string $dateTo = null
    ): int {
        [$where, $params] = $this->buildWhere($search, $action, $dateFrom, $dateTo);
        $stmt = $this->pdo->prepare("SELECT count(*) FROM public.audit_logs WHERE {$where}");
        $this->bindParams($stmt, $params);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listLogs(
        ?string $search = null,
        ?string $action = null,
        ?string $dateFrom = null,
        ?string $dateTo = null,
        int $limit = 25,
        int $offset = 0
    ): array {
        [$where, $params] = $this->buildWhere($search, $action, $dateFrom, $dateTo);
        $stmt = $this->pdo->prepare(
            "SELECT audit_id, actor_user_id, actor_username, action, entity_type, entity_id, details, created_at
             FROM public.audit_logs
             WHERE {$where}
             ORDER BY created_at DESC, audit_id DESC
             LIMIT :limit OFFSET :offset"
        );
        $this->bindParams($stmt, $params);
        $stmt->bindValue(':limit', max(1, min($limit, 100)), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll() ?: [];
    }

    /**
     * @return array{0: string, 1: array<string, array{0: mixed, 1: int}>}
     */
    private function buildWhere(
        ?string $search,
        ?string $action,
        ?string $dateFrom,
        ?string $dateTo
    ): array {
        $clauses = ['1 = 1'];
        $params = [];

        $search = $search !== null ? trim($search) : '';
        if ($search !== '') {
            $clauses[] = "(
                actor_username ILIKE :search
                OR action ILIKE :search
                OR entity_type ILIKE :search
                OR COALESCE(CAST(entity_id AS text), '') ILIKE :search
            )";
            $params[':search'] = ['%' . $search . '%', PDO::PARAM_STR];
        }

        $action = $action !== null ? trim($action) : '';
        if ($action !== '') {
            $clauses[] = 'action = :action';
            $params[':action'] = [$action, PDO::PARAM_STR];
        }

        $dateFrom = $dateFrom !== null ? trim($dateFrom) : '';
        if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom) === 1) {
            $clauses[] = "created_at >= (:date_from::date AT TIME ZONE 'Asia/Manila')";
            $params[':date_from'] = [$dateFrom, PDO::PARAM_STR];
        }

        $dateTo = $dateTo !== null ? trim($dateTo) : '';
        if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo) === 1) {
            $clauses[] = "created_at < ((:date_to::date + interval '1 day') AT TIME ZONE 'Asia/Manila')";
            $params[':date_to'] = [$dateTo, PDO::PARAM_STR];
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
