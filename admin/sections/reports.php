<?php
// ── Queries ───────────────────────────────────────────────────────────────────
$class_report = $conn->query(
    'SELECT s.subject_name, cs.section_name,
            COUNT(DISTINCT ce.student_id)              AS enrolled,
            COUNT(ar.id)                               AS total_logs,
            COALESCE(SUM(ar.status="present"),0)       AS present,
            COALESCE(SUM(ar.status="absent"),0)        AS absent,
            COALESCE(SUM(ar.status="late"),0)          AS late,
            ROUND(COALESCE(SUM(ar.status="present"),0)/NULLIF(COUNT(ar.id),0)*100,1) AS pct
     FROM class_sections cs
     JOIN subjects s          ON cs.subject_id       = s.id
     JOIN class_enrollments ce ON cs.id              = ce.class_section_id
     LEFT JOIN attendance_records ar
               ON  ce.student_id       = ar.student_id
               AND ar.class_section_id = cs.id
     GROUP BY cs.id, s.subject_name, cs.section_name
     ORDER BY s.subject_name, cs.section_name'
);

$summary_stats = $conn->query(
    'SELECT
        COUNT(DISTINCT ar.student_id)                   AS total_students,
        COUNT(ar.id)                                    AS total_records,
        COALESCE(SUM(ar.status="present"),0)            AS total_present,
        COALESCE(SUM(ar.status="absent"),0)             AS total_absent,
        COALESCE(SUM(ar.status="late"),0)               AS total_late,
        ROUND(COALESCE(SUM(ar.status="present"),0)/NULLIF(COUNT(ar.id),0)*100,1) AS overall_pct
     FROM attendance_records ar'
)->fetch_assoc();

// Trend: last 7 days
$trend = $conn->query(
    'SELECT ar.attendance_date,
            COALESCE(SUM(ar.status="present"),0) AS present,
            COALESCE(SUM(ar.status="absent"),0)  AS absent,
            COALESCE(SUM(ar.status="late"),0)    AS late
     FROM attendance_records ar
     WHERE ar.attendance_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
     GROUP BY ar.attendance_date
     ORDER BY ar.attendance_date ASC'
);
$trend_labels  = [];
$trend_present = [];
$trend_absent  = [];
$trend_late    = [];
while ($t = $trend->fetch_assoc()) {
    $trend_labels[]  = date('M d', strtotime($t['attendance_date']));
    $trend_present[] = (int)$t['present'];
    $trend_absent[]  = (int)$t['absent'];
    $trend_late[]    = (int)$t['late'];
}

// Collect table rows into array for chart + table reuse
$rows = [];
if ($class_report) {
    while ($r = $class_report->fetch_assoc()) $rows[] = $r;
}
?>

<!-- ==================== REPORTS SECTION ==================== -->
<div id="reports" class="section">
    <div class="welcome-section">
        <h2 class="welcome-title">Reports &amp; Analytics</h2>
        <p class="welcome-subtitle">School-wide attendance statistics — generate and export as PDF</p>
    </div>

    <!-- Summary KPI cards -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:16px;margin-bottom:28px;">
        <?php
        $kpis = [
            ['label'=>'Overall Rate',  'value'=>($summary_stats['overall_pct']??0).'%',  'icon'=>'fa-percent',     'color'=>'#6366f1'],
            ['label'=>'Total Present', 'value'=>number_format($summary_stats['total_present']??0), 'icon'=>'fa-user-check', 'color'=>'#10b981'],
            ['label'=>'Total Absent',  'value'=>number_format($summary_stats['total_absent']??0),  'icon'=>'fa-user-times', 'color'=>'#ef4444'],
            ['label'=>'Total Late',    'value'=>number_format($summary_stats['total_late']??0),    'icon'=>'fa-clock',      'color'=>'#f59e0b'],
        ];
        foreach ($kpis as $k): ?>
        <div style="background:var(--card-bg,#fff);border-radius:14px;padding:20px;box-shadow:0 2px 12px rgba(0,0,0,.07);display:flex;align-items:center;gap:14px;">
            <div style="width:46px;height:46px;border-radius:12px;background:<?= $k['color'] ?>22;display:flex;align-items:center;justify-content:center;">
                <i class="fas <?= $k['icon'] ?>" style="color:<?= $k['color'] ?>;font-size:18px;"></i>
            </div>
            <div>
                <div style="font-size:22px;font-weight:700;color:var(--text-primary,#1e293b);"><?= $k['value'] ?></div>
                <div style="font-size:12px;color:var(--text-secondary,#64748b);margin-top:2px;"><?= $k['label'] ?></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Export Button -->
    <div style="display:flex;justify-content:flex-end;margin-bottom:20px;gap:10px;">
        <button onclick="exportReportPDF()" class="btn btn-primary" style="display:flex;align-items:center;gap:8px;">
            <i class="fas fa-file-pdf"></i> Export PDF Report
        </button>
    </div>

    <!-- Charts row -->
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:28px;" id="rpt-charts-row">
        <!-- Donut: overall breakdown -->
        <div style="background:var(--card-bg,#fff);border-radius:14px;padding:22px;box-shadow:0 2px 12px rgba(0,0,0,.07);">
            <div class="section-title" style="margin-bottom:16px;"><i class="fas fa-chart-pie"></i> Overall Breakdown</div>
            <div style="position:relative;height:220px;">
                <canvas id="rptDonutChart"></canvas>
            </div>
        </div>
        <!-- Bar: 7-day trend -->
        <div style="background:var(--card-bg,#fff);border-radius:14px;padding:22px;box-shadow:0 2px 12px rgba(0,0,0,.07);">
            <div class="section-title" style="margin-bottom:16px;"><i class="fas fa-chart-bar"></i> Last 7-Day Trend</div>
            <div style="position:relative;height:220px;">
                <canvas id="rptTrendChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Per-class bar chart -->
    <div style="background:var(--card-bg,#fff);border-radius:14px;padding:22px;box-shadow:0 2px 12px rgba(0,0,0,.07);margin-bottom:28px;">
        <div class="section-title" style="margin-bottom:16px;"><i class="fas fa-chart-bar"></i> Attendance Rate by Class</div>
        <div style="position:relative;height:260px;">
            <canvas id="rptClassChart"></canvas>
        </div>
    </div>

    <!-- Data table -->
    <div style="background:var(--card-bg,#fff);border-radius:14px;padding:22px;box-shadow:0 2px 12px rgba(0,0,0,.07);">
        <div class="section-title" style="margin-bottom:16px;"><i class="fas fa-table"></i> Attendance Summary by Class</div>
        <div class="table-container" id="rpt-table-container">
            <table id="rpt-summary-table">
                <thead>
                    <tr>
                        <th>Subject</th><th>Section</th><th>Enrolled</th>
                        <th>Total Logs</th><th>Present</th><th>Absent</th><th>Late</th><th>Rate</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $r):
                    $pct   = $r['pct'] ?? 0;
                    $badge = $pct >= 80 ? 'badge-success' : ($pct >= 70 ? 'badge-warning' : 'badge-danger');
                ?>
                <tr>
                    <td style="font-weight:500;"><?= htmlspecialchars($r['subject_name']) ?></td>
                    <td><?= htmlspecialchars($r['section_name']) ?></td>
                    <td><?= $r['enrolled'] ?></td>
                    <td><?= $r['total_logs'] ?></td>
                    <td style="color:#10b981;font-weight:500;"><?= $r['present'] ?></td>
                    <td style="color:#ef4444;font-weight:500;"><?= $r['absent'] ?></td>
                    <td style="color:#f59e0b;font-weight:500;"><?= $r['late'] ?></td>
                    <td><span class="badge <?= $badge ?>"><?= $pct ?>%</span></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($rows)): ?>
                <tr><td colspan="8" style="text-align:center;padding:20px;color:#94a3b8;">No data available.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ── Chart.js + jsPDF + html2canvas ──────────────────────────────────────── -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>

<script>
(function () {
    // ── Data from PHP ──────────────────────────────────────────────────────────
    const trendLabels  = <?= json_encode($trend_labels)  ?>;
    const trendPresent = <?= json_encode($trend_present) ?>;
    const trendAbsent  = <?= json_encode($trend_absent)  ?>;
    const trendLate    = <?= json_encode($trend_late)    ?>;

    const classLabels = <?= json_encode(array_map(fn($r) => $r['subject_name'].' ('.$r['section_name'].')', $rows)) ?>;
    const classPct    = <?= json_encode(array_map(fn($r) => (float)($r['pct'] ?? 0), $rows)) ?>;

    const totalPresent = <?= (int)($summary_stats['total_present'] ?? 0) ?>;
    const totalAbsent  = <?= (int)($summary_stats['total_absent']  ?? 0) ?>;
    const totalLate    = <?= (int)($summary_stats['total_late']    ?? 0) ?>;

    const COLORS = {
        present : '#10b981',
        absent  : '#ef4444',
        late    : '#f59e0b',
        primary : '#6366f1',
    };

    Chart.defaults.font.family = "'Inter', 'Segoe UI', sans-serif";

    // ── Donut chart ────────────────────────────────────────────────────────────
    new Chart(document.getElementById('rptDonutChart'), {
        type: 'doughnut',
        data: {
            labels: ['Present', 'Absent', 'Late'],
            datasets: [{
                data: [totalPresent, totalAbsent, totalLate],
                backgroundColor: [COLORS.present, COLORS.absent, COLORS.late],
                borderWidth: 2,
                borderColor: '#fff',
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '62%',
            plugins: {
                legend: { position: 'bottom', labels: { padding: 16, usePointStyle: true } }
            }
        }
    });

    // ── 7-day trend bar chart ──────────────────────────────────────────────────
    new Chart(document.getElementById('rptTrendChart'), {
        type: 'bar',
        data: {
            labels: trendLabels.length ? trendLabels : ['No data'],
            datasets: [
                { label: 'Present', data: trendPresent, backgroundColor: COLORS.present + 'cc', borderRadius: 6 },
                { label: 'Absent',  data: trendAbsent,  backgroundColor: COLORS.absent  + 'cc', borderRadius: 6 },
                { label: 'Late',    data: trendLate,    backgroundColor: COLORS.late    + 'cc', borderRadius: 6 },
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: { stacked: false, grid: { display: false } },
                y: { beginAtZero: true, grid: { color: '#f1f5f9' } }
            },
            plugins: { legend: { position: 'bottom', labels: { usePointStyle: true } } }
        }
    });

    // ── Per-class attendance rate bar chart ────────────────────────────────────
    new Chart(document.getElementById('rptClassChart'), {
        type: 'bar',
        data: {
            labels: classLabels.length ? classLabels : ['No data'],
            datasets: [{
                label: 'Attendance Rate (%)',
                data: classPct,
                backgroundColor: classPct.map(v => v >= 80 ? COLORS.present + 'cc' : v >= 70 ? COLORS.late + 'cc' : COLORS.absent + 'cc'),
                borderRadius: 6,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            indexAxis: classLabels.length > 6 ? 'y' : 'x',
            scales: {
                x: { beginAtZero: true, max: 100, grid: { color: '#f1f5f9' } },
                y: { grid: { display: false } }
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: { label: ctx => ` ${ctx.parsed.x ?? ctx.parsed.y}%` }
                }
            }
        }
    });

    // ── PDF Export ────────────────────────────────────────────────────────────
    window.exportReportPDF = async function () {
        const btn = document.querySelector('[onclick="exportReportPDF()"]');
        const origText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating…';
        btn.disabled = true;

        try {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF({ orientation: 'portrait', unit: 'mm', format: 'a4' });
            const pageW = doc.internal.pageSize.getWidth();
            const pageH = doc.internal.pageSize.getHeight();
            const margin = 14;
            let y = margin;

            // ── Header ────────────────────────────────────────────────────────
            doc.setFillColor(99, 102, 241);
            doc.rect(0, 0, pageW, 28, 'F');
            doc.setTextColor(255, 255, 255);
            doc.setFontSize(18); doc.setFont('helvetica', 'bold');
            doc.text('Attendify — Attendance Report', margin, 12);
            doc.setFontSize(9); doc.setFont('helvetica', 'normal');
            doc.text('Generated: ' + new Date().toLocaleString(), margin, 20);
            doc.text('School-wide attendance analytics', pageW - margin, 20, { align: 'right' });
            y = 36;

            // ── KPI summary row ───────────────────────────────────────────────
            const kpiData = [
                { label: 'Overall Rate',  value: '<?= $summary_stats['overall_pct'] ?? 0 ?>%'   },
                { label: 'Total Present', value: '<?= number_format($summary_stats['total_present'] ?? 0) ?>' },
                { label: 'Total Absent',  value: '<?= number_format($summary_stats['total_absent']  ?? 0) ?>' },
                { label: 'Total Late',    value: '<?= number_format($summary_stats['total_late']    ?? 0) ?>' },
            ];
            const boxW = (pageW - margin * 2 - 9) / 4;
            const kpiColors = ['#6366f1', '#10b981', '#ef4444', '#f59e0b'];
            kpiData.forEach((k, i) => {
                const x = margin + i * (boxW + 3);
                doc.setFillColor(...hexToRgb(kpiColors[i]));
                doc.roundedRect(x, y, boxW, 18, 3, 3, 'F');
                doc.setTextColor(255, 255, 255);
                doc.setFontSize(14); doc.setFont('helvetica', 'bold');
                doc.text(k.value, x + boxW / 2, y + 8, { align: 'center' });
                doc.setFontSize(7.5); doc.setFont('helvetica', 'normal');
                doc.text(k.label, x + boxW / 2, y + 14, { align: 'center' });
            });
            y += 26;

            // ── Charts (screenshot) ───────────────────────────────────────────
            const chartsRow = document.getElementById('rpt-charts-row');
            const chartsCanvas = await html2canvas(chartsRow, { scale: 2, useCORS: true, backgroundColor: '#ffffff' });
            const chartsImg = chartsCanvas.toDataURL('image/png');
            const chartsH = ((chartsCanvas.height / chartsCanvas.width) * (pageW - margin * 2)) ;
            doc.addImage(chartsImg, 'PNG', margin, y, pageW - margin * 2, Math.min(chartsH, 70));
            y += Math.min(chartsH, 70) + 8;

            const classChartEl = document.getElementById('rptClassChart').parentElement;
            const classCanvas  = await html2canvas(classChartEl, { scale: 2, useCORS: true, backgroundColor: '#ffffff' });
            const classImg = classCanvas.toDataURL('image/png');
            const classH   = ((classCanvas.height / classCanvas.width) * (pageW - margin * 2));
            if (y + Math.min(classH, 60) > pageH - margin) { doc.addPage(); y = margin; }
            doc.addImage(classImg, 'PNG', margin, y, pageW - margin * 2, Math.min(classH, 60));
            y += Math.min(classH, 60) + 10;

            // ── Table ─────────────────────────────────────────────────────────
            if (y + 20 > pageH - margin) { doc.addPage(); y = margin; }
            doc.setTextColor(30, 41, 59);
            doc.setFontSize(11); doc.setFont('helvetica', 'bold');
            doc.text('Attendance Summary by Class', margin, y);
            y += 6;

            const cols = ['Subject', 'Section', 'Enrolled', 'Present', 'Absent', 'Late', 'Rate'];
            const colW = [52, 28, 20, 20, 18, 16, 20];
            const rowH = 7.5;

            // Header row
            doc.setFillColor(99, 102, 241);
            doc.rect(margin, y, pageW - margin * 2, rowH, 'F');
            doc.setTextColor(255, 255, 255);
            doc.setFontSize(8); doc.setFont('helvetica', 'bold');
            let cx = margin + 2;
            cols.forEach((c, i) => { doc.text(c, cx, y + 5); cx += colW[i]; });
            y += rowH;

            // Data rows
            const tableRows = <?= json_encode(array_map(fn($r) => [
                $r['subject_name'],
                $r['section_name'],
                (string)$r['enrolled'],
                (string)($r['present'] ?? 0),
                (string)($r['absent']  ?? 0),
                (string)($r['late']    ?? 0),
                ($r['pct'] ?? 0).'%',
            ], $rows)) ?>;

            tableRows.forEach((row, ri) => {
                if (y + rowH > pageH - margin) { doc.addPage(); y = margin; }
                doc.setFillColor(ri % 2 === 0 ? 248 : 255, ri % 2 === 0 ? 250 : 255, ri % 2 === 0 ? 252 : 255);
                doc.rect(margin, y, pageW - margin * 2, rowH, 'F');
                doc.setDrawColor(226, 232, 240);
                doc.rect(margin, y, pageW - margin * 2, rowH, 'S');
                doc.setTextColor(30, 41, 59);
                doc.setFont('helvetica', 'normal');
                cx = margin + 2;
                row.forEach((cell, ci) => {
                    if (ci === 6) { // Rate column coloring
                        const pctVal = parseFloat(cell);
                        doc.setTextColor(pctVal >= 80 ? 16 : pctVal >= 70 ? 245 : 239,
                                         pctVal >= 80 ? 185 : pctVal >= 70 ? 158 : 68,
                                         pctVal >= 80 ? 129 : pctVal >= 70 ? 11  : 68);
                    } else {
                        doc.setTextColor(30, 41, 59);
                    }
                    doc.text(String(cell).substring(0, 20), cx, y + 5);
                    cx += colW[ci];
                });
                y += rowH;
            });

            // ── Footer on every page ──────────────────────────────────────────
            const pageCount = doc.internal.getNumberOfPages();
            for (let p = 1; p <= pageCount; p++) {
                doc.setPage(p);
                doc.setFontSize(8); doc.setTextColor(148, 163, 184); doc.setFont('helvetica', 'normal');
                doc.text(`Page ${p} of ${pageCount}  |  Attendify Attendance System`, pageW / 2, pageH - 7, { align: 'center' });
            }

            doc.save('Attendify_Report_' + new Date().toISOString().slice(0,10) + '.pdf');
        } catch (err) {
            console.error('PDF generation error:', err);
            alert('PDF export failed: ' + err.message);
        } finally {
            btn.innerHTML = origText;
            btn.disabled = false;
        }
    };

    function hexToRgb(hex) {
        const r = parseInt(hex.slice(1,3),16);
        const g = parseInt(hex.slice(3,5),16);
        const b = parseInt(hex.slice(5,7),16);
        return [r, g, b];
    }
})();
</script>
