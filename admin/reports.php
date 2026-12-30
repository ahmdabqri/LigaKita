<?php
/**
 * ============================================================================
 *  MODULE 9.0  Reports and Dashboard
 *  PROGRAM     lk_9002 Generate and print reports            (DFD 9.1, 9.3)
 *  SCREEN      Figure 4.25 Reports                           USER: Administrator
 * ============================================================================
 *  Logic (Chapter 4, Table 4.22):
 *   1. When a report type is chosen (tabs across the top), show the filters
 *      that apply to it. The date filter lists the match days of the
 *      category ("Up to match day"), so a report is taken at a day of the
 *      tournament.
 *   2. When GENERATE is pressed, run the query of the report for the chosen
 *      category, stage and match day, and show the table and the graph.
 *   3. When PRINT is pressed, open the print view of the browser with the
 *      report only (the menu, top bar and filters are hidden by the print
 *      styles in assets/css/app.css, section [H]).
 *   4. When EXPORT PDF is pressed, create a PDF file of the report and
 *      download it (admin/report_pdf.php).
 *  The reports themselves are built in includes/reports.php.
 *
 *  Sections in this file (search for the letter, e.g. "[B]"):
 *   [A] Read the chosen report and filters (step 1)
 *   [B] Generate the report (step 2)
 *   [C] Report type tabs (HTML)
 *   [D] Filters (HTML)
 *   [E] The report with Print and Export PDF (steps 3 and 4)
 * ============================================================================
 */
require __DIR__ . '/../includes/init.php';
$admin = require_login('admin');
handle_context_switch($pdo);
$comp = current_competition($pdo);
$cat = current_category($pdo);

/* ----------------------------------------------------------------------------
 *  [A] Read the chosen report and filters (step 1)
 * ---------------------------------------------------------------------------- */
$type = $_GET['type'] ?? '';
if (!isset(REPORT_TYPES[$type])) {
    $type = array_key_first(REPORT_TYPES);   // the first tab is open by default
}
$filters = $type ? REPORT_TYPES[$type][2] : [];
$stages = $comp && $cat ? report_stages($pdo, $comp, (int) $cat['category_id']) : ['all' => 'All stages'];
$stage = $_GET['stage'] ?? 'all';
if (!isset($stages[$stage])) {
    $stage = 'all';
}
// Match days of the category; the chosen day (default: last day with a result).
$days = $cat ? report_match_days($pdo, (int) $cat['category_id']) : [];
$dayStages = $cat ? report_day_stages($pdo, (int) $cat['category_id']) : [];
$upTo = valid_date($_GET['upto'] ?? '');
if ($upTo !== null && $days && !isset($days[$upTo])) {
    // A date between match days: take the last match day before it (or day 1).
    $before = array_filter(array_keys($days), fn ($d) => $d <= $upTo);
    $upTo = $before ? max($before) : array_key_first($days);
}
$upTo ??= ($cat ? default_match_day($pdo, (int) $cat['category_id'], $days) : null) ?? date('Y-m-d');
$cats = [];
if ($comp) {
    $s = $pdo->prepare('SELECT category_id, name FROM categories WHERE competition_id = ? ORDER BY name');
    $s->execute([$comp['competition_id']]);
    $cats = $s->fetchAll();
}

/* ----------------------------------------------------------------------------
 *  [B] Generate the report (step 2)
 * ---------------------------------------------------------------------------- */
$report = null;
if ($type && $comp && $cat && isset($_GET['go'])) {
    $report = build_report($pdo, $comp, $cat, $type, $stage, $upTo);
}
$query = fn (array $p) => '?' . http_build_query($p);
$pdfLink = url('admin/report_pdf.php' . $query(['type' => $type, 'stage' => $stage, 'upto' => $upTo]));

$pageTitle = 'Reports';
$active = 'Reports';
$crumb = 'Reports';
$charts = true;
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <h1>Reports</h1>
    <p>Choose a report, set the filters, then generate it. A report can be printed or saved as a PDF file.</p>
</div>
<?php if (!$comp): need_setup('competition'); elseif (!$cat): need_setup('category'); else: ?>
<div class="print-only mb-3"><strong>LigaKita</strong> · <?= e($comp['name']) ?></div>
<!-- ===== [C] Report type tabs ===== -->
<ul class="nav tour-tabs rules-tabs page-tabs report-tabs report-picker-col flex-nowrap mb-4" id="report-types">
    <?php foreach (REPORT_TYPES as $key => [$name, $often]): ?>
        <li class="nav-item">
            <a class="nav-link <?= $key === $type ? 'active' : '' ?>" data-type="<?= $key ?>" href="<?= url('admin/reports.php' . $query(['type' => $key])) ?>">
                <?= e($name) ?><small><?= e($often) ?></small></a>
        </li>
    <?php endforeach; ?>
</ul>
<div class="report-col">
    <!-- ===== [D] Filters ===== -->
    <form method="get" class="card mb-4 report-filters" id="report-form">
        <div class="card-body">
            <p class="small text-muted mb-3"><?= e(REPORT_TYPES[$type][3]) ?> <span class="badge text-bg-light border fw-normal ms-1"><?= e(REPORT_TYPES[$type][1]) ?></span></p>
            <input type="hidden" name="type" value="<?= e($type) ?>">
            <input type="hidden" name="go" value="1">
            <div class="row g-3 align-items-end">
                <div class="col-sm-4 col-xl-3">
                    <label class="form-label" for="f-cat">Category</label>
                    <select class="form-select" id="f-cat" name="ctx_cat">
                        <?php foreach ($cats as $c): ?><option value="<?= $c['category_id'] ?>" <?= (int) $c['category_id'] === (int) $cat['category_id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <?php if (in_array('stage', $filters, true)): ?>
                    <div class="col-sm-4 col-xl-3">
                        <label class="form-label" for="f-stage">Stage</label>
                        <select class="form-select" id="f-stage" name="stage">
                            <?php foreach ($stages as $k => $label): ?><option value="<?= $k ?>" <?= $k === $stage ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
                <?php if (in_array('upto', $filters, true)): ?>
                    <div class="col-sm-4 col-xl-4">
                        <label class="form-label" for="f-upto">Up to match day</label>
                        <select class="form-select" id="f-upto" name="upto" <?= $days ? '' : 'disabled' ?>>
                            <?php if (!$days): ?><option>No fixtures yet</option><?php endif; ?>
                            <?php foreach ($days as $d => $n): ?>
                                <option value="<?= $d ?>" <?= $d === $upTo ? 'selected' : '' ?>>Day <?= $n ?> · <?= date('D d/m/Y', strtotime($d)) ?><?= isset($dayStages[$d]) ? ' · ' . e($dayStages[$d]) : '' ?><?= $n === count($days) ? ' (last day)' : '' ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
                <div class="col-sm col-xl text-sm-end">
                    <button class="btn btn-success px-4" id="generate-btn"><i class="bi bi-play-fill me-1"></i>Generate</button>
                </div>
            </div>
        </div>
    </form>

    <!-- ===== [E] The report with Print and Export PDF ===== -->
    <?php if ($report): ?>
        <?php render_report($report, $pdfLink, $admin['full_name']); ?>
    <?php else: ?>
        <div class="card"><div class="card-body text-muted text-center py-5" id="report-empty">Set the filters and press <strong>Generate</strong> to see the <?= e(strtolower(REPORT_TYPES[$type][0])) ?>.</div></div>
    <?php endif; ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
