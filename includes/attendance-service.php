<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'auth.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'attendance-repository.php';

final class AttendanceValidationException extends RuntimeException
{
}

final class AttendanceConflictException extends RuntimeException
{
}

final class AttendanceAuthorizationException extends RuntimeException
{
}

final class AttendanceNotFoundException extends RuntimeException
{
}

final class AttendanceService
{
    private AttendanceRepository $repository;

    public function __construct(private PDO $pdo)
    {
        $this->repository = new AttendanceRepository($pdo);
    }

    public function listApprovedForActivity(
        int $activityId,
        ?string $search = null,
        int $limit = 25,
        int $offset = 0
    ): array {
        if ($activityId <= 0) {
            return [];
        }

        return $this->repository->listApprovedForActivity($activityId, $search, $limit, $offset);
    }

    public function countApprovedForActivity(int $activityId, ?string $search = null): int
    {
        if ($activityId <= 0) {
            return 0;
        }

        return $this->repository->countApprovedForActivity($activityId, $search);
    }

    public function activityAttendanceTotals(int $activityId): array
    {
        if ($activityId <= 0) {
            return [
                'approved_total' => 0,
                'present_count' => 0,
                'absent_count' => 0,
                'unmarked_count' => 0,
            ];
        }

        return $this->repository->activityAttendanceTotals($activityId);
    }

    public function recordAttendance(int $registrationId, string $status, array $actor): array
    {
        if (empty($actor['is_active']) || !auth_user_can($actor, 'manage_attendance')) {
            throw new AttendanceAuthorizationException('You are not authorized to record attendance.');
        }

        $status = strtolower(trim($status));
        if (!in_array($status, ['present', 'absent'], true)) {
            throw new AttendanceValidationException('Attendance status must be present or absent.');
        }

        if ($registrationId <= 0) {
            throw new AttendanceValidationException('Select a valid registration.');
        }

        $eligibility = $this->repository->findRegistrationEligibility($registrationId);
        if ($eligibility === null) {
            throw new AttendanceNotFoundException('The registration record could not be found.');
        }

        if ((string) $eligibility['status'] !== 'approved') {
            throw new AttendanceConflictException('Attendance can only be recorded for approved registrations.');
        }

        $existingStatus = isset($eligibility['attendance_status']) ? (string) $eligibility['attendance_status'] : '';
        if ($existingStatus === $status) {
            throw new AttendanceConflictException(
                'Attendance for ' . (string) $eligibility['reference'] . ' is already marked as ' . $status . '.'
            );
        }

        $startedTransaction = !$this->pdo->inTransaction();
        if ($startedTransaction) {
            $this->pdo->beginTransaction();
        }

        try {
            $this->repository->recordAttendance(
                $registrationId,
                $status,
                (int) $actor['user_id'],
                (string) $actor['username']
            );

            if ($startedTransaction) {
                $this->pdo->commit();
            }
        } catch (PDOException $exception) {
            if ($startedTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            $message = $this->cleanDbError($exception->getMessage());
            if (str_contains($message, 'approved')) {
                throw new AttendanceConflictException($message, 0, $exception);
            }

            throw $exception;
        } catch (Throwable $exception) {
            if ($startedTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }

        return [
            'registration_id' => $registrationId,
            'reference' => (string) $eligibility['reference'],
            'resident_name' => (string) $eligibility['resident_name'],
            'status' => $status,
        ];
    }

    private function cleanDbError(string $message): string
    {
        if (preg_match('/ERROR:\s*(.+?)(?:\n|CONTEXT:|$)/s', $message, $matches) === 1) {
            return trim($matches[1]);
        }

        return 'The attendance record could not be saved.';
    }
}
