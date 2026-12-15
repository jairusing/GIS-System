<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'auth.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'resident-repository.php';

final class ResidentValidationException extends RuntimeException
{
    public function __construct(private array $errors, string $message = 'The resident details are invalid.')
    {
        parent::__construct($message);
    }

    public function errors(): array
    {
        return $this->errors;
    }
}

final class ResidentConflictException extends RuntimeException
{
}

final class ResidentAuthorizationException extends RuntimeException
{
}

final class ResidentNotFoundException extends RuntimeException
{
}

final class ResidentService
{
    private ResidentRepository $repository;

    public function __construct(private PDO $pdo)
    {
        $this->repository = new ResidentRepository($pdo);
    }

    public function countOperationalResidents(?string $search = null): int
    {
        return $this->repository->countOperationalResidents($search);
    }

    public function listOperationalResidents(?string $search = null, int $limit = 25, int $offset = 0): array
    {
        return $this->repository->listOperationalResidents($search, $limit, $offset);
    }

    public function getResidentWithHistory(int $residentId): ?array
    {
        if ($residentId <= 0) {
            return null;
        }

        $resident = $this->repository->findOperationalResidentById($residentId);
        if ($resident === null) {
            return null;
        }

        $resident['history'] = $this->repository->listResidentParticipationHistory($residentId);

        return $resident;
    }

    public function updateResident(int $residentId, array $input, array $actor): void
    {
        if (empty($actor['is_active']) || !auth_user_can($actor, 'manage_residents')) {
            throw new ResidentAuthorizationException('You are not authorized to update resident records.');
        }

        if ($residentId <= 0 || $this->repository->findOperationalResidentById($residentId) === null) {
            throw new ResidentNotFoundException('Resident record not found.');
        }

        $errors = [];
        $strLen = static fn (string $v): int => function_exists('mb_strlen') ? mb_strlen($v) : strlen($v);

        $fullName = trim((string) ($input['full_name'] ?? ''));
        if ($fullName === '') {
            $errors['full_name'] = 'Enter the resident full name.';
        } elseif ($strLen($fullName) > 120) {
            $errors['full_name'] = 'Full name must be 120 characters or fewer.';
        }

        $contactNumber = trim((string) ($input['contact_number'] ?? ''));
        $digits = preg_replace('/[^0-9]/', '', $contactNumber) ?? '';
        if ($contactNumber === '' || strlen($digits) < 7) {
            $errors['contact_number'] = 'Enter a valid contact number (at least 7 digits).';
        } elseif ($strLen($contactNumber) > 30) {
            $errors['contact_number'] = 'Contact number must be 30 characters or fewer.';
        }

        $purokAddress = trim((string) ($input['purok_address'] ?? ''));
        if ($purokAddress === '') {
            $purokAddress = null;
        } elseif ($strLen($purokAddress) > 160) {
            $errors['purok_address'] = 'Purok or address must be 160 characters or fewer.';
        }

        if ($errors !== []) {
            throw new ResidentValidationException($errors);
        }

        $startedTx = !$this->pdo->inTransaction();
        if ($startedTx) {
            $this->pdo->beginTransaction();
        }

        try {
            $this->repository->updateResident(
                $residentId,
                $fullName,
                $contactNumber,
                $purokAddress,
                (int) $actor['user_id'],
                (string) $actor['username']
            );

            if ($startedTx) {
                $this->pdo->commit();
            }
        } catch (PDOException $exception) {
            if ($startedTx && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ((string) $exception->getCode() === '23505') {
                throw new ResidentConflictException('Another resident record already has that exact name and contact number.', 0, $exception);
            }
            throw $exception;
        } catch (Throwable $exception) {
            if ($startedTx && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function listResidentPortalAccounts(int $limit = 50): array
    {
        return $this->repository->listResidentPortalAccounts($limit);
    }

    public function listVerificationAuditLogs(int $limit = 15): array
    {
        return $this->repository->listVerificationAuditLogs($limit);
    }

    public function verifyResidentAccount(int $residentAccountId, string $status, ?string $note, array $actor): void
    {
        if (empty($actor['is_active']) || !auth_user_can($actor, 'manage_residents')) {
            throw new ResidentAuthorizationException('You are not authorized to verify resident accounts.');
        }

        if ($residentAccountId <= 0) {
            throw new ResidentNotFoundException('Resident account not found.');
        }

        $status = strtolower(trim($status));
        if (!in_array($status, ['verified', 'rejected', 'suspended'], true)) {
            throw new ResidentValidationException(['verification_status' => 'Select a valid verification status.']);
        }

        $noteClean = trim((string) $note);
        if ($noteClean === '') {
            $noteClean = null;
        } elseif ((function_exists('mb_strlen') ? mb_strlen($noteClean) : strlen($noteClean)) > 500) {
            throw new ResidentValidationException(['verification_note' => 'Verification note must be 500 characters or fewer.']);
        }

        $startedTx = !$this->pdo->inTransaction();
        if ($startedTx) {
            $this->pdo->beginTransaction();
        }

        try {
            $this->repository->verifyResidentAccount(
                $residentAccountId,
                $status,
                $noteClean,
                (int) $actor['user_id'],
                (string) $actor['username']
            );
            if ($startedTx) {
                $this->pdo->commit();
            }
        } catch (PDOException $exception) {
            if ($startedTx && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if (str_contains($exception->getMessage(), 'not found')) {
                throw new ResidentNotFoundException('Resident account not found.', 0, $exception);
            }
            throw $exception;
        } catch (Throwable $exception) {
            if ($startedTx && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }
}
