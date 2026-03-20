<?php
// NOTE: $rpt_rows, $t_labels, $t_present, $t_absent, $t_late,
//       $totPresent, $totAbsent, $totLate, $overallPct, $rpt_class,
//       $rpt_from, $rpt_to are all computed in teacher-dashboard.php
// This file only renders HTML.
?>
<!-- ==================== REPORTS SECTION ==================== -->
<div id="reports" class="section">
    <div class="welcome-section">
        <h2 class="welcome-title">Reports</h2>
        <p class="welcome-subtitle">Attendance statistics for your classes</p>
    </div>

    <!-- Filter -->
    <div class="card" style="margin-bottom:24px;">
        <div class="section-title"><i class="fas fa-filter"></i> Filter by Class &amp; Date</div>
        <form method="GET" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;align-items:flex-end;margin-top:14px;">
            <input type="hidden" name="section" value="reports">
            <div class="form-group">
                <label class="form-label">Class</label>
                <select name="rpt_class" class="form-input">
                    <option value="">All My Classes</option>
                    <?php foreach ($all_classes as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= ($rpt_class == $c['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['subject_name'] . ' — ' . $c['section_name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">From</label>
                <input type="date" name="rpt_from" class="form-input" value="<?= htmlspecialchars($rpt_from) ?>">
            </div>
            <div class="form-group">
                <label class="form-label">To</label>
                <input type="date" name="rpt_to" class="form-input" value="<?= htmlspecialchars($rpt_to) ?>">
            </div>
            <div class="form-group" style="display:flex;align-items:flex-end;gap:8px;">
                <button type="submit" class="btn btn-primary">Generate</button>
                <button type="button" onclick="exportTeacherReportPDF()" class="btn btn-secondary" style="display:flex;align-items:center;gap:6px;">
                    <i class="fas fa-file-pdf"></i> PDF
                </button>
            </div>
        </form>
    </div>

    <!-- KPI strip -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:14px;margin-bottom:24px;">
        <?php
        $tkpis = [
            ['label' => 'Overall Rate', 'value' => $overallPct . '%',           'color' => '#6366f1'],
            ['label' => 'Present',      'value' => number_format($totPresent),   'color' => '#10b981'],
            ['label' => 'Absent',       'value' => number_format($totAbsent),    'color' => '#ef4444'],
            ['label' => 'Late',         'value' => number_format($totLate),      'color' => '#f59e0b'],
        ];
        foreach ($tkpis as $k): ?>
        <div style="background:var(--card-bg,#fff);border-radius:12px;padding:16px 18px;box-shadow:0 2px 10px rgba(0,0,0,.06);border-left:4px solid <?= $k['color'] ?>;">
            <div style="font-size:20px;font-weight:700;color:var(--text-primary,#1e293b);"><?= $k['value'] ?></div>
            <div style="font-size:12px;color:var(--text-secondary,#64748b);margin-top:3px;"><?= $k['label'] ?></div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Charts -->
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-bottom:24px;" id="teacher-rpt-charts">
        <div style="background:var(--card-bg,#fff);border-radius:12px;padding:20px;box-shadow:0 2px 10px rgba(0,0,0,.06);">
            <div class="section-title" style="margin-bottom:14px;"><i class="fas fa-chart-pie"></i> Breakdown</div>
            <div style="height:200px;position:relative;"><canvas id="teacherDonutChart"></canvas></div>
        </div>
        <div style="background:var(--card-bg,#fff);border-radius:12px;padding:20px;box-shadow:0 2px 10px rgba(0,0,0,.06);">
            <div class="section-title" style="margin-bottom:14px;"><i class="fas fa-chart-bar"></i> 7-Day Trend</div>
            <div style="height:200px;position:relative;"><canvas id="teacherTrendChart"></canvas></div>
        </div>
    </div>

    <!-- Table -->
    <div style="background:var(--card-bg,#fff);border-radius:12px;padding:20px;box-shadow:0 2px 10px rgba(0,0,0,.06);" id="teacher-rpt-table-wrap">
        <div class="section-title" style="margin-bottom:14px;"><i class="fas fa-table"></i> Class Summary</div>
        <div class="table-container">
            <table id="teacher-rpt-table">
                <thead>
                    <tr><th>Class</th><th>Students</th><th>Present</th><th>Absent</th><th>Late</th><th>Rate</th></tr>
                </thead>
                <tbody>
                <?php foreach ($rpt_rows as $r):
                    $pct = $r['pct'];
                    $bc  = $pct >= 80 ? 'badge-success' : ($pct >= 70 ? 'badge-warning' : 'badge-danger');
                ?>
                <tr>
                    <td><?= htmlspecialchars($r['subject_name'] . ' (' . $r['section_name'] . ')') ?></td>
                    <td><?= $r['total'] ?></td>
                    <td style="color:#10b981;font-weight:500;"><?= $r['present'] ?></td>
                    <td style="color:#ef4444;font-weight:500;"><?= $r['absent'] ?></td>
                    <td style="color:#f59e0b;font-weight:500;"><?= $r['late'] ?></td>
                    <td><span class="badge <?= $bc ?>"><?= $pct ?>%</span></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($rpt_rows)): ?>
                <tr><td colspan="6" style="text-align:center;padding:20px;color:#94a3b8;">No data for the selected filter.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script>
(function () {
    Chart.defaults.font.family = "'Inter','Segoe UI',sans-serif";
    const COLORS = { present:'#10b981', absent:'#ef4444', late:'#f59e0b' };

    new Chart(document.getElementById('teacherDonutChart'), {
        type: 'doughnut',
        data: {
            labels: ['Present','Absent','Late'],
            datasets: [{ data:[<?= $totPresent ?>,<?= $totAbsent ?>,<?= $totLate ?>],
                backgroundColor:[COLORS.present,COLORS.absent,COLORS.late], borderWidth:2, borderColor:'#fff' }]
        },
        options: { responsive:true, maintainAspectRatio:false, cutout:'60%',
                   plugins:{ legend:{ position:'bottom', labels:{ usePointStyle:true, padding:14 } } } }
    });

    new Chart(document.getElementById('teacherTrendChart'), {
        type: 'bar',
        data: {
            labels: <?= json_encode($t_labels) ?>,
            datasets: [
                { label:'Present', data:<?= json_encode($t_present) ?>, backgroundColor:COLORS.present+'cc', borderRadius:5 },
                { label:'Absent',  data:<?= json_encode($t_absent)  ?>, backgroundColor:COLORS.absent +'cc', borderRadius:5 },
                { label:'Late',    data:<?= json_encode($t_late)    ?>, backgroundColor:COLORS.late   +'cc', borderRadius:5 },
            ]
        },
        options: { responsive:true, maintainAspectRatio:false,
                   scales:{ x:{ grid:{ display:false } }, y:{ beginAtZero:true, grid:{ color:'#f1f5f9' } } },
                   plugins:{ legend:{ position:'bottom', labels:{ usePointStyle:true } } } }
    });

    window.exportTeacherReportPDF = async function () {
        const btn = document.querySelector('[onclick="exportTeacherReportPDF()"]');
        const orig = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>'; btn.disabled = true;
        try {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF({ orientation:'portrait', unit:'mm', format:'a4' });
            const W=doc.internal.pageSize.getWidth(), H=doc.internal.pageSize.getHeight(), M=14;
            let y=M;

            doc.setFillColor(99,102,241); doc.rect(0,0,W,26,'F');
            doc.setTextColor(255,255,255); doc.setFontSize(16); doc.setFont('helvetica','bold');
            doc.text('Attendify — Teacher Attendance Report', M, 11);
            doc.setFontSize(8.5); doc.setFont('helvetica','normal');
            doc.text('Generated: '+new Date().toLocaleString(), M, 19);
            y=34;

            const chartsEl = document.getElementById('teacher-rpt-charts');
            const cc = await html2canvas(chartsEl, { scale:2, useCORS:true, backgroundColor:'#ffffff' });
            const cImg = cc.toDataURL('image/png');
            const cH = (cc.height/cc.width)*(W-M*2);
            doc.addImage(cImg,'PNG',M,y,W-M*2,Math.min(cH,72)); y+=Math.min(cH,72)+8;

            if(y+12>H-M){doc.addPage();y=M;}
            doc.setTextColor(30,41,59); doc.setFontSize(10); doc.setFont('helvetica','bold');
            doc.text('Class Summary', M, y); y+=5;

            const cols=['Class','Students','Present','Absent','Late','Rate'], cw=[70,18,18,18,16,20], rH=7;
            doc.setFillColor(99,102,241); doc.rect(M,y,W-M*2,rH,'F');
            doc.setTextColor(255,255,255); doc.setFontSize(7.5); doc.setFont('helvetica','bold');
            let cx=M+2; cols.forEach((c,i)=>{doc.text(c,cx,y+5);cx+=cw[i];}); y+=rH;

            const rows = <?= json_encode(array_map(fn($r)=>[
                $r['subject_name'].' ('.$r['section_name'].')',
                (string)$r['total'],
                (string)($r['present']??0),
                (string)($r['absent']??0),
                (string)($r['late']??0),
                $r['pct'].'%',
            ], $rpt_rows)) ?>;
            rows.forEach((row,ri)=>{
                if(y+rH>H-M){doc.addPage();y=M;}
                doc.setFillColor(ri%2===0?248:255,ri%2===0?250:255,ri%2===0?252:255);
                doc.rect(M,y,W-M*2,rH,'F');
                doc.setDrawColor(226,232,240); doc.rect(M,y,W-M*2,rH,'S');
                doc.setTextColor(30,41,59); doc.setFont('helvetica','normal');
                cx=M+2;
                row.forEach((cell,ci)=>{
                    if(ci===5){const v=parseFloat(cell);doc.setTextColor(v>=80?16:v>=70?245:239,v>=80?185:v>=70?158:68,v>=80?129:v>=70?11:68);}
                    else{doc.setTextColor(30,41,59);}
                    doc.text(String(cell).substring(0,25),cx,y+5);cx+=cw[ci];
                }); y+=rH;
            });

            const pg=doc.internal.getNumberOfPages();
            for(let p=1;p<=pg;p++){doc.setPage(p);doc.setFontSize(7.5);doc.setTextColor(148,163,184);doc.setFont('helvetica','normal');doc.text(`Page ${p} of ${pg}  |  Attendify`,W/2,H-6,{align:'center'});}
            doc.save('Teacher_Report_'+new Date().toISOString().slice(0,10)+'.pdf');
        } catch(err) { alert('PDF export failed: '+err.message); }
        finally { btn.innerHTML=orig; btn.disabled=false; }
    };
})();
</script>
