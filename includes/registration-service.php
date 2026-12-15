<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'auth.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'resident-auth.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'registration-repository.php';

final class RegistrationValidationException extends RuntimeException
{
    public function __construct(private array $errors, string $message = 'The registration details are invalid.')
    {
        parent::__construct($message);
    }

    public function errors(): array
    {
        return $this->errors;
    }
}

final class RegistrationConflictException extends RuntimeException
{
}

final class RegistrationAuthorizationException extends RuntimeException
{
}

final class RegistrationNotFoundException extends RuntimeException
{
}

final class RegistrationService
{
    private RegistrationRepository $repository;

    public function __construct(private PDO $pdo)
    {
        $this->repository = new RegistrationRepository($pdo);
    }

    public function lookupByReference(string $reference): ?array
    {
        $reference = strtoupper(trim($reference));
        if ($reference === '') {
            return null;
        }

        return $this->repository->findByReference($reference);
    }

    public function listForResidentAccount(int $residentAccountId): array
    {
        if ($residentAccountId <= 0) {
            return [];
        }

        return $this->repository->listForResidentAccount($residentAccountId);
    }

    public function listRegistrations(
        ?int $activityId = null,
        ?string $status = null,
        ?string $search = null,
        int $limit = 25,
        int $offset = 0
    ): array {
        return $this->repository->listRegistrations($activityId, $status, $search, $limit, $offset);
    }

    public function countRegistrations(?int $activityId = null, ?string $status = null, ?string $search = null): int
    {
        return $this->repository->countRegistrations($activityId, $status, $search);
    }

    public function activityFilterOptions(int $limit = 100): array
    {
        return $this->repository->activityFilterOptions($limit);
    }

    public function dashboardSummary(): array
    {
        return $this->repository->dashboardSummary();
    }

    public function operationalDashboardSummary(): array
    {
        return $this->repository->operationalDashboardSummary();
    }

    public function operationalPendingRegistrations(int $limit = 5): array
    {
        return $this->repository->operationalPendingRegistrations($limit);
    }

    public function submitRegistration(int $activityId, array $input, ?array $staffActor = null, ?int $residentAccountId = null): array
    {
        $errors = [];

        if ($activityId <= 0) {
            $errors['activity_id'] = 'Select a valid activity.';
        }

        $fullName = trim((string) ($input['full_name'] ?? ''));
        if ($fullName === '') {
            $errors['full_name'] = 'Enter your full name.';
        } elseif ($this->length($fullName) > 120) {
            $errors['full_name'] = 'Full name must be 120 characters or fewer.';
        }

        $contactNumber = trim((string) ($input['contact_number'] ?? ''));
        $digits = preg_replace('/[^0-9]/', '', $contactNumber) ?? '';
        if ($contactNumber === '' || strlen($digits) < 7) {
            $errors['contact_number'] = 'Enter a valid contact number (at least 7 digits).';
        } elseif ($this->length($contactNumber) > 30) {
            $errors['contact_number'] = 'Contact number must be 30 characters or fewer.';
        }

        $purokAddress = trim((string) ($input['purok_address'] ?? ''));
        if ($purokAddress === '') {
            $purokAddress = null;
        } elseif ($this->length($purokAddress) > 160) {
            $errors['purok_address'] = 'Purok or address must be 160 characters or fewer.';
        }

        $ageRaw = trim((string) ($input['age'] ?? ''));
        $age = null;
        if ($ageRaw !== '') {
            if (preg_match('/^\d+$/', $ageRaw) !== 1 || (int) $ageRaw < 1 || (int) $ageRaw > 120) {
                $errors['age'] = 'Age must be a whole number between 1 and 120.';
            } else {
                $age = (int) $ageRaw;
            }
        }

        $role = strtolower(trim((string) ($input['participation_role'] ?? '')));
        if (!in_array($role, ['attendee', 'volunteer'], true)) {
            $errors['participation_role'] = 'Select whether you are registering as an attendee or volunteer.';
        }

        $isWalkIn = !empty($input['is_walk_in']);
        if ($isWalkIn && ($staffActor === null || !auth_user_can($staffActor, 'manage_registrations'))) {
            throw new RegistrationAuthorizationException('Only authorized staff can encode walk-in registrations.');
        }

        if (!$isWalkIn && $residentAccountId !== null) {
            $residentAccount = resident_fetch_account($residentAccountId);
            if ($residentAccount === null || !$residentAccount['is_active'] || !resident_is_verified($residentAccount)) {
                throw new RegistrationAuthorizationException('Your resident account must be verified by barangay staff before submitting resident registrations.');
            }
        }

        if (!$isWalkIn && empty($input['privacy_consent'])) {
            $errors['privacy_consent'] = 'Please confirm that you have read and agree to the Privacy Notice.';
        }

        if ($errors !== []) {
            throw new RegistrationValidationException($errors);
        }

        $startedTx = false;

        try {
            if (!$isWalkIn && !$this->pdo->inTransaction()) {
                $this->pdo->beginTransaction();
                $startedTx = true;
            }

            $created = $this->repository->submitRegistration([
                'activity_id' => $activityId,
                'full_name' => $fullName,
                'contact_number' => $contactNumber,
                'purok_address' => $purokAddress,
                'age' => $age,
                'participation_role' => $role,
                'is_walk_in' => $isWalkIn,
            ], $isWalkIn ? $staffActor : null, $isWalkIn ? null : $residentAccountId);

            if (!$isWalkIn) {
                $context = $residentAccountId !== null ? 'resident_registration' : 'guest_registration';
                $this->repository->recordPrivacyConsent(
                    $context,
                    TULONGGIS_PRIVACY_NOTICE_VERSION,
                    $residentAccountId,
                    (int) $created['registration_id']
                );
            }

            if ($startedTx && $this->pdo->inTransaction()) {
                $this->pdo->commit();
            }
        } catch (PDOException $exception) {
            if ($startedTx && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            $sqlState = (string) $exception->getCode();
            $message = $this->cleanDbError($exception->getMessage());

            if ($sqlState === '23505') {
                throw new RegistrationConflictException('You already have an active registration for this activity.', 0, $exception);
            }

            if (str_contains($message, 'verified')) {
                throw new RegistrationAuthorizationException($message, 0, $exception);
            }

            if (str_contains($message, 'full') || str_contains($message, 'capacity') || str_contains($message, 'deadline') || str_contains($message, 'published')) {
                throw new RegistrationConflictException($message, 0, $exception);
            }

            throw $exception;
        } catch (Throwable $exception) {
            if ($startedTx && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }

        $record = $this->lookupByReference($created['reference']);

        return $record ?? $created;
    }

    public function decideRegistration(int $registrationId, string $decision, ?string $note, array $actor): void
    {
        $userId = (int) ($actor['user_id'] ?? 0);
        $username = trim((string) ($actor['username'] ?? ''));

        if ($userId <= 0 || $username === '' || !auth_user_can($actor, 'manage_registrations')) {
            throw new RegistrationAuthorizationException('You are not authorized to manage registrations.');
        }

        $decision = strtolower(trim($decision));
        if (!in_array($decision, ['approved', 'rejected', 'cancelled'], true)) {
            throw new RegistrationValidationException(['decision' => 'Select a valid registration decision.']);
        }

        $note = $note === null ? null : trim($note);
        if ($note === '') {
            $note = null;
        } elseif ($this->length($note) > 1000) {
            throw new RegistrationValidationException(['note' => 'Decision note must be 1000 characters or fewer.']);
        }

        try {
            $this->repository->decideRegistration($registrationId, $decision, $note, $userId, $username);
        } catch (PDOException $exception) {
            $message = $this->cleanDbError($exception->getMessage());

            if (str_contains($message, 'not found')) {
                throw new RegistrationNotFoundException($message, 0, $exception);
            }

            throw new RegistrationConflictException($message, 0, $exception);
        }
    }

    private function cleanDbError(string $raw): string
    {
        if (preg_match('/ERROR:\s*(.+?)(?:\n|CONTEXT:|$)/s', $raw, $matches) === 1) {
            return trim($matches[1]);
        }

        return 'The registration could not be processed.';
    }

    private function length(string $value): int
    {
        return function_exists('mb_strlen') ? mb_strlen($value) : strlen($value);
    }
}
