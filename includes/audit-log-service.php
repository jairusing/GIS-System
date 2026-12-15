<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'audit-log-repository.php';

final class AuditLogService
{
    private const SENSITIVE_KEYS = [
        'password',
        'password_hash',
        'token',
        'csrf_token',
        'session',
        'secret',
        'contact',
        'contact_number',
        'normalized_contact',
    ];

    private AuditLogRepository $repository;

    public function __construct(PDO $pdo)
    {
        $this->repository = new AuditLogRepository($pdo);
    }

    /**
     * @return array<int, string>
     */
    public function distinctActions(): array
    {
        return $this->repository->distinctActions();
    }

    public function countLogs(
        ?string $search = null,
        ?string $action = null,
        ?string $dateFrom = null,
        ?string $dateTo = null
    ): int {
        return $this->repository->countLogs($search, $action, $dateFrom, $dateTo);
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
        $rows = $this->repository->listLogs($search, $action, $dateFrom, $dateTo, $limit, $offset);
        foreach ($rows as &$row) {
            $row['summary'] = $this->formatDetails((string) ($row['details'] ?? ''));
        }
        unset($row);

        return $rows;
    }

    public function formatDetails(string $json): string
    {
        $decoded = json_decode($json, true);
        if (!is_array($decoded) || $decoded === []) {
            return '—';
        }

        $parts = [];
        foreach ($decoded as $key => $value) {
            $keyStr = strtolower(trim((string) $key));
            if (in_array($keyStr, self::SENSITIVE_KEYS, true)) {
                continue;
            }
            if (is_bool($value)) {
                $valStr = $value ? 'yes' : 'no';
            } elseif (is_scalar($value)) {
                $valStr = (string) $value;
            } else {
                continue;
            }
            $parts[] = str_replace('_', ' ', (string) $key) . ': ' . $valStr;
        }

        return $parts !== [] ? implode(' · ', $parts) : '—';
    }
}
