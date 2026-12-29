<?php
/**
 * ============================================================================
 *  MODULE 9.0  Reports and Dashboard
 *  PROGRAM     lk_9001 Administrator dashboard               (DFD 9.2)
 *  SCREEN      Figure 4.23 Administrator Dashboard           USER: Administrator
 * ============================================================================
 *  Logic (Chapter 4, Table 4.21), for the category chosen in the top bar:
 *   1. Count the approved teams and players, the completed matches and the
 *      goals scored.
 *   2. Group the goals by match day and draw the bar chart (Chart.js).
 *   3. List the next three scheduled matches and the latest results.
 *   4. List the items that need attention: pending registrations, postponed
 *      matches without a new date, active suspensions and matches without a
 *      slot (and played matches whose result is not in yet).
 *  The figures are worked out in dashboard_data() in includes/reports.php.
 *  Below them, the setup progress of each category of the competition.
 *
 *  Sections in this file (search for the letter, e.g. "[B]"):
 *   [A] Work out the figures (steps 1 to 4)
 *   [B] Setup progress of each category
 *   [C] Number cards (step 1)
 *   [D] Goals per match day graph (step 2)
 *   [E] Needs attention (step 4)
 *   [F] Upcoming matches and latest results (step 3)
 *   [G] Setup progress table
 * ============================================================================
 */
require __DIR__ . '/../includes/init.php';
$admin = require_login('admin');
handle_context_switch($pdo);
$comp = current_competition($pdo);
$cat = current_category($pdo);

/* ----------------------------------------------------------------------------
 *  [A] Work out the figures (steps 1 to 4)
 * ---------------------------------------------------------------------------- */
$dash = $comp && $cat ? dashboard_data($pdo, $comp, $cat) : null;
$upcoming = $dash ? upcoming_matches($pdo, (int) $cat['category_id'], 3) : [];
$results = $dash ? latest_results($pdo, (int) $cat['category_id'], 4) : [];

/* ----------------------------------------------------------------------------
 *  [B] Setup progress of each category
 * ---------------------------------------------------------------------------- */
$cats = [];
if ($comp) {
    $s = $pdo->prepare("SELECT k.category_id, k.name,
            (SELECT COUNT(*) FROM competition_rules r WHERE r.category_id = k.category_id) AS has_rules,
            (SELECT COUNT(*) FROM teams t WHERE t.category_id = k.category_id AND t.reg_status = 'approved') AS n_team,
            (SELECT COUNT(*) FROM `groups` g WHERE g.category_id = k.category_id) AS n_group,
            (SELECT COUNT(*) FROM matches m WHERE m.category_id = k.category_id) AS n_match
        FROM categories k WHERE k.competition_id = ? ORDER BY k.name");
    $s->execute([$comp['competition_id']]);
    $cats = $s->fetchAll();
}

$pageTitle = 'Dashboard';
$active = 'Dashboard';
$charts = true;
require __DIR__ . '/../includes/header.php';
$tick = fn (bool $ok) => $ok ? '<i class="bi bi-check-circle-fill text-success"></i>' : '<i class="bi bi-circle text-muted"></i>';
?>
<div class="page-head">
    <h1>Dashboard</h1>
    <p><?= $comp ? e($comp['name']) . ($cat ? ' · ' . e($cat['name']) . ' · ' . e($dash['stage']) : '') : 'Welcome to LigaKita. Start by creating a competition.' ?></p>
</div>
<?php if ($dash):
    $goalsNote = $dash['played'] ? number_format($dash['goals'] / $dash['played'], 1) . ' per match' : 'No results yet';
    $stats = [
        ['Teams', $dash['teams'], 'Approved in ' . $cat['name'], 'shield-check', 'teams'],
        ['Players', $dash['players'], 'Registered and approved', 'person-badge', 'players'],
        ['Matches played', $dash['played'] . ' / ' . $dash['total'], $dash['total'] === 0 ? 'Fixtures not published' : ($dash['next_stage'] ? $dash['next_stage'] . ' next' : 'All matches played'), 'calendar-check', 'played'],
        ['Goals scored', $dash['goals'], $goalsNote, 'bullseye', 'goals'],
    ]; ?>
    <!-- ===== [C] Number cards (step 1) ===== -->
    <div class="row g-3 mb-4" id="dash-stats">
        <?php foreach ($stats as [$label, $value, $note, $icon, $key]): ?>
            <div class="col-sm-6 col-xl-3">
                <div class="card h-100"><div class="card-body" data-key="<?= $key ?>">
                    <div class="d-flex justify-content-between text-muted small fw-semibold"><?= e($label) ?><i class="bi bi-<?= $icon ?>"></i></div>
                    <div class="stat mt-1"><?= e((string) $value) ?></div>
                    <div class="small text-muted"><?= e($note) ?></div>
                </div></div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="row g-4 mb-4">
        <!-- ===== [D] Goals per match day graph (step 2) ===== -->
        <div class="col-xl-7">
            <div class="card h-100">
                <div class="card-header">Goals per match day</div>
                <div class="card-body" id="goals-chart-card">
                    <?php if ($dash['per_day']): ?>
                        <?php render_chart(['title' => 'Goals per match day', 'labels' => array_keys($dash['per_day']), 'values' => array_values($dash['per_day'])], 'goals-chart', 250); ?>
                    <?php else: ?>
                        <p class="text-muted mb-0 py-5 text-center">The graph appears after the first result is recorded.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <!-- ===== [E] Needs attention (step 4) ===== -->
        <div class="col-xl-5">
            <div class="card h-100">
                <div class="card-header">Needs attention</div>
                <div class="card-body py-1" id="attention-list">
                    <?php if (!$dash['attention']): ?>
                        <p class="text-muted py-3 mb-0"><i class="bi bi-check-circle text-success me-1"></i>Nothing needs attention in <?= e($cat['name']) ?>.</p>
                    <?php endif; ?>
                    <?php foreach ($dash['attention'] as $a): ?>
                        <div class="attention-item">
                            <i class="bi bi-exclamation-circle<?= $a['level'] === 'danger' ? '-fill text-danger' : ' text-warning' ?>"></i>
                            <span class="flex-grow-1"><?= e($a['text']) ?></span>
                            <a class="btn btn-sm btn-outline-secondary" href="<?= url($a['link']) ?>">View</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- ===== [F] Upcoming matches and latest results (step 3) ===== -->
    <div class="row g-4 mb-4">
        <div class="col-xl-7">
            <div class="card h-100">
                <div class="card-header">Upcoming matches</div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0" id="dash-upcoming">
                        <thead><tr><th class="ps-3">Date</th><th>Kick-off</th><th>Match</th><th class="pe-3">Venue</th></tr></thead>
                        <tbody>
                        <?php if (!$upcoming): ?><tr><td colspan="4" class="text-muted text-center py-4">No scheduled matches.</td></tr><?php endif; ?>
                        <?php foreach ($upcoming as $m): ?>
                            <tr><td class="ps-3 text-nowrap"><?= e(format_day($m['slot_date'])) ?></td><td class="text-nowrap"><?= e(format_kickoff($m['kickoff'])) ?></td>
                                <td><span class="small text-muted d-block"><?= e(stage_text($m)) ?> · Match <?= $m['match_no'] ?></span><?= e(($m['home_name'] ?? 'To be decided') . ' v ' . ($m['away_name'] ?? 'To be decided')) ?></td>
                                <td class="pe-3"><?= e($m['venue'] ?? 'To be confirmed') ?></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between">Latest results<a class="small" href="<?= url('admin/results.php') ?>">All results</a></div>
                <ul class="list-group list-group-flush" id="dash-results">
                    <?php if (!$results): ?><li class="list-group-item text-muted text-center py-4">No results yet.</li><?php endif; ?>
                    <?php foreach ($results as $m): $won = match_winner($m); ?>
                        <li class="list-group-item">
                            <div class="d-flex align-items-center gap-2">
                                <span class="flex-grow-1 text-end"><?= e($m['home_name']) ?></span>
                                <span class="score-pill"><?= (int) ($m['home_score_et'] ?? $m['home_score']) ?> – <?= (int) ($m['away_score_et'] ?? $m['away_score']) ?></span>
                                <span class="flex-grow-1"><?= e($m['away_name']) ?></span>
                            </div>
                            <?php if ($m['home_pens'] !== null): ?><div class="small text-muted text-center mt-1"><?= e($won) ?> won <?= max($m['home_pens'], $m['away_pens']) ?> – <?= min($m['home_pens'], $m['away_pens']) ?> on penalties</div><?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
<?php endif; ?>
<!-- ===== [G] Setup progress of each category ===== -->
<div class="card" id="setup-progress">
    <div class="card-header">Setup progress of each category</div>
    <?php if (!$comp): ?>
        <div class="card-body"><?php need_setup('competition'); ?></div>
    <?php elseif (!$cats): ?>
        <div class="card-body"><?php need_setup('category'); ?></div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Category</th><th>Rules set</th><th>Approved teams</th><th>Groups created</th><th>Fixtures published</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($cats as $c): ?>
                    <tr>
                        <td><strong><?= e($c['name']) ?></strong></td>
                        <td><?= $tick((bool) $c['has_rules']) ?></td>
                        <td><?= $tick($c['n_team'] > 0) ?> <?= $c['n_team'] ?></td>
                        <td><?= $tick($c['n_group'] > 0) ?> <?= $c['n_group'] ?: '' ?></td>
                        <td><?= $tick($c['n_match'] > 0) ?> <?= $c['n_match'] ? $c['n_match'] . ' matches' : '' ?></td>
                        <td class="text-end">
                            <a class="btn btn-sm btn-outline-secondary" href="<?= url('admin/rules.php?ctx_cat=' . $c['category_id']) ?>">Rules</a>
                            <a class="btn btn-sm btn-outline-secondary" href="<?= url('admin/groups.php?ctx_cat=' . $c['category_id']) ?>">Groups</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
