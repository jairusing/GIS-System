<?php
declare(strict_types=1);

$isDbError = isset($summaryError) ? (bool) $summaryError : !empty($dbError);
$stats = $dashboardSummary ?? [];
$present = (int) ($stats['present_count'] ?? 0);
$absent = (int) ($stats['absent_count'] ?? 0);
$attendanceTotal = $present + $absent;
$attendanceRate = $attendanceTotal > 0 ? ($present / $attendanceTotal) * 100 : 0.0;
?>
<section class="dashboard-cell cell--5 section" aria-labelledby="attendance-heading">
    <div class="section-head">
        <h2 class="section-title" id="attendance-heading">Attendance summary</h2>
        <span class="section-note">Live attendance totals</span>
    </div>

    <?php if ($isDbError): ?>
        <p class="footnote">Attendance summary unavailable right now.</p>
    <?php else: ?>
        <div class="chart-body">
            <div class="chart-summary">
                <div class="chart-stat">
                    <span class="chart-stat-label">Attendance rate</span>
                    <span class="chart-stat-value<?= $attendanceTotal === 0 ? ' chart-stat-value--muted' : '' ?>"><?= $attendanceTotal > 0 ? e(number_format($attendanceRate, 1)) . '%' : '—' ?></span>
                </div>
                <div class="chart-stat">
                    <span class="chart-stat-label">Present</span>
                    <span class="chart-stat-value"><?= e(number_format($present)) ?></span>
                </div>
                <div class="chart-stat">
                    <span class="chart-stat-label">Absent</span>
                    <span class="chart-stat-value"><?= e(number_format($absent)) ?></span>
                </div>
            </div>

            <?php if ($attendanceTotal === 0): ?>
                <div class="empty-state">
                    <span class="empty-mark" aria-hidden="true"><i class="bi bi-clipboard2-check"></i></span>
                    <h3>No attendance records yet</h3>
                    <p>Attendance counts will update here once session attendance is recorded.</p>
                </div>
            <?php endif; ?>

            <p class="footnote">
                Totals across recorded activity sessions. <a href="attendance.php">Open Attendance</a> or <a href="reports.php?report=attendance">Attendance Reports</a>.
            </p>
        </div>
    <?php endif; ?>
</section>
