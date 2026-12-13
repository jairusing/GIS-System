<?php
declare(strict_types=1);

$stats = $data['stats'];
$chart = $data['attendance_chart'];
$chartJson = json_encode(
    $chart,
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
);
?>
<section class="dashboard-cell cell--7 panel" aria-labelledby="attendance-heading">
    <div class="panel-head">
        <div>
            <h2 class="panel-title" id="attendance-heading">Attendance summary</h2>
        </div>
        <span class="panel-head-meta">Last 6 activities</span>
    </div>

    <div class="chart-body">
        <div class="chart-summary">
            <div class="chart-stat">
                <span class="chart-stat-label">Attendance rate</span>
                <span class="chart-stat-value"><?= e(number_format((float) $stats['attendance_rate'], 1)) ?>%</span>
            </div>
            <div class="chart-stat">
                <span class="chart-stat-label">Present</span>
                <span class="chart-stat-value"><?= e(number_format((int) $stats['attendance_present'])) ?></span>
            </div>
            <div class="chart-stat">
                <span class="chart-stat-label">Absent</span>
                <span class="chart-stat-value"><?= e(number_format((int) $stats['attendance_absent'])) ?></span>
            </div>

            <div class="chart-legend" aria-hidden="true">
                <span class="legend-item"><span class="legend-swatch legend-swatch--present"></span>Present</span>
                <span class="legend-item"><span class="legend-swatch legend-swatch--absent"></span>Absent</span>
            </div>
        </div>

        <div class="chart-wrap">
            <canvas id="attendanceChart" role="img"
                    aria-label="Demonstration attendance by activity: Present versus Absent. Data is fictional."></canvas>
        </div>

        <p class="chart-note">
            Demonstration grouping by activity. The reporting period and chart grouping are
            illustrative only and remain pending as a system requirement.
        </p>
    </div>

    <script id="attendance-data" type="application/json"><?= $chartJson ?></script>
</section>
