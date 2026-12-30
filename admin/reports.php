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
 *   [B0] Heading band (results in, latest match day)
 *   [C] Report type tabs (dark tab bar, HTML)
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

// Short tab names and icons for the seven report types
$tabInfo = ['results' => ['Match results', 'bi-card-checklist'], 'standings' => ['Standings', 'bi-table'], 'discipline' => ['Discipline', 'bi-file-fill'],
            'scorers' => ['Top scorers', 'bi-dribbble'], 'teams' => ['Team performance', 'bi-bar-chart-line'], 'registrations' => ['Registrations', 'bi-people'],
            'final' => ['Final report', 'bi-trophy']];
// Band numbers: results recorded in the category and the last match day with a result
$nDone = $nAll = 0;
if ($cat) {
    $s = $pdo->prepare("SELECT COUNT(*), COALESCE(SUM(status = 'completed'), 0) FROM matches WHERE category_id = ?");
    $s->execute([$cat['category_id']]);
    [$nAll, $nDone] = array_map('intval', $s->fetch(PDO::FETCH_NUM));
}
$lastDay = $cat ? default_match_day($pdo, (int) $cat['category_id'], $days) : null;

$pageTitle = 'Reports';
$active = 'Reports';
$crumb = 'Reports';
$charts = true;
$pageCss = ['assets/css/home.css', 'assets/css/manager.css', 'assets/css/admin.css'];
require __DIR__ . '/../includes/header.php';
?>
<!-- ===== [B0] Heading band ===== -->
<section class="dash-band reg-band no-print">
    <div class="reg-band-main">
        <span class="crest crest-lg crest-new rules-crest" aria-hidden="true"><?= $cat ? e($cat['name']) : '<i class="bi bi-file-earmark-bar-graph"></i>' ?></span>
        <div>
            <p class="dash-kicker">Reports</p>
            <h1 class="dash-title"><?= $comp ? e($comp['name']) : 'Reports' ?></h1>
            <p class="dash-sub">Choose a report, set the filters and generate it. Print it or save it as a PDF file.</p>
        </div>
    </div>
    <?php if ($cat && $nAll): ?>
        <div class="adm-progress">
            <span class="nm-kicker">Results in</span>
            <div class="adm-progress-num"><b><?= $nDone ?></b><span>of <?= $nAll ?> matches</span></div>
            <div class="sm-bar"><i style="width: <?= round($nDone / $nAll * 100) ?>%"></i></div>
            <small><?= $lastDay && isset($days[$lastDay]) ? 'Latest: day ' . $days[$lastDay] . ' · ' . date('D j M', strtotime($lastDay)) : 'No results yet' ?></small>
        </div>
    <?php endif; ?>
</section>
<?php if (!$comp): need_setup('competition'); elseif (!$cat): need_setup('category'); else: ?>
<div class="print-only mb-3"><strong>LigaKita</strong> · <?= e($comp['name']) ?></div>
<!-- ===== [C] Report type tabs ===== -->
<div class="rules-tabbar page-bar report-bar mb-3 report-picker-col">
    <ul class="nav rules-tabs page-tabs report-tabs flex-nowrap" id="report-types">
        <?php foreach (REPORT_TYPES as $key => [$name, $often]): ?>
            <li class="nav-item">
                <a class="nav-link <?= $key === $type ? 'active' : '' ?>" data-type="<?= $key ?>" href="<?= url('admin/reports.php' . $query(['type' => $key])) ?>" title="<?= e($name) ?>">
                    <i class="bi <?= $tabInfo[$key][1] ?>"></i><span><?= e($tabInfo[$key][0]) ?><small><?= e($often) ?></small></span></a>
            </li>
        <?php endforeach; ?>
    </ul>
</div>
<div class="report-col">
    <!-- ===== [D] Filters ===== -->
    <form method="get" class="card reg-form mb-4 report-filters" id="report-form">
        <div class="card-body">
            <div class="rep-about">
                <span class="fmt-icon"><i class="bi <?= $tabInfo[$type][1] ?>"></i></span>
                <div><strong><?= e(REPORT_TYPES[$type][0]) ?></strong><span><?= e(REPORT_TYPES[$type][3]) ?></span></div>
                <span class="rep-often"><i class="bi bi-clock-history"></i><?= e(REPORT_TYPES[$type][1]) ?></span>
            </div>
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
                <?php if (!$filters): ?>
                    <div class="col-sm col-xl-5"><p class="rules-hint mb-2"><i class="bi bi-info-circle me-1"></i>This report has no stage or date filter: it always shows the category as it is now.</p></div>
                <?php endif; ?>
                <div class="col-sm col-xl text-sm-end">
                    <button class="btn btn-gold px-4" id="generate-btn"><i class="bi bi-play-fill"></i> Generate</button>
                </div>
            </div>
        </div>
    </form>

    <!-- ===== [E] The report with Print and Export PDF ===== -->
    <?php if ($report): ?>
        <?php render_report($report, $pdfLink, $admin['full_name']); ?>
    <?php else: ?>
        <div class="rep-empty" id="report-empty"><i class="bi bi-file-earmark-bar-graph"></i><span>Set the filters and press <strong>Generate</strong> to see the <?= e(strtolower(REPORT_TYPES[$type][0])) ?>.</span></div>
    <?php endif; ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
