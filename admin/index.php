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
 *   3. List the next five scheduled matches and the latest four results.
 *   4. List the items that need attention: pending registrations, postponed
 *      matches without a new date, active suspensions and matches without a
 *      slot (and played matches whose result is not in yet).
 *  The figures are worked out in dashboard_data() in includes/reports.php.
 *  Below them, the setup progress of each category of the competition.
 *
 *  Sections in this file (search for the letter, e.g. "[B]"):
 *   [A] Work out the figures (steps 1 to 4)
 *   [B] Setup progress of each category
 *   [B0] Heading band: competition, stage and matches played
 *   [C] Number tiles (step 1)
 *   [E] Needs attention (step 4)
 *   [F] Next match, upcoming matches and latest results (step 3)
 *   [D] Goals per match day graph (step 2)
 *   [G] Setup progress: one card per category with its steps
 *  Styles: assets/css/console.css, home.css (scoreboard, match lines), admin.css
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
$upcoming = $dash ? upcoming_matches($pdo, (int) $cat['category_id'], 5) : [];
$results = $dash ? latest_results($pdo, (int) $cat['category_id'], 4) : [];
$next = $upcoming[0] ?? null;

/* ----------------------------------------------------------------------------
 *  [B] Setup progress of each category
 * ---------------------------------------------------------------------------- */
$cats = [];
if ($comp) {
    $s = $pdo->prepare("SELECT k.category_id, k.name, k.max_teams,
            (SELECT COUNT(*) FROM teams t WHERE t.category_id = k.category_id AND t.reg_status = 'pending') AS n_pending,
            (SELECT COUNT(*) FROM matches m WHERE m.category_id = k.category_id AND m.status = 'completed') AS n_done,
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
$pageCss = ['assets/css/home.css', 'assets/css/manager.css', 'assets/css/admin.css'];
require __DIR__ . '/../includes/header.php';
$pct = $dash && $dash['total'] ? round($dash['played'] / $dash['total'] * 100) : 0;
$fmt = $comp ? (['league' => 'League', 'knockout' => 'Knockout', 'group_knockout' => 'Group stage + knockout'][$comp['format']] ?? '') : '';
?>
<!-- ===== [B0] Heading band: competition, stage and matches played ===== -->
<section class="dash-band reg-band">
    <div>
        <p class="dash-kicker">Tournament administrator<?= $comp ? ' · ' . e(ucfirst($comp['status'])) : '' ?></p>
        <h1 class="dash-title"><?= $comp ? e($comp['name']) : 'Welcome to LigaKita' ?></h1>
        <p class="dash-sub"><?= $comp ? ($cat ? '<span class="tour-cat-chip">' . e($cat['name']) . '</span>' : '') . e($fmt) . ' · ' . format_date($comp['start_date']) . ' to ' . format_date($comp['end_date']) : 'Start by creating a competition.' ?></p>
    </div>
    <?php if ($dash): ?>
        <div class="adm-progress" id="season-progress">
            <span class="nm-kicker"><?= e($dash['stage']) ?></span>
            <div class="adm-progress-num"><b><?= $dash['played'] ?></b><span>of <?= $dash['total'] ?> matches played</span></div>
            <div class="sm-bar"><i style="width: <?= $pct ?>%"></i></div>
            <small><?= $dash['total'] === 0 ? 'Fixtures not published yet' : ($next ? 'Next: ' . e(stage_text($next)) . ' · ' . date('D d/m', strtotime($next['slot_date'])) . ', ' . e(format_kickoff($next['kickoff'])) : ($dash['next_stage'] ? e($dash['next_stage']) . ' next' : 'All matches played')) ?></small>
        </div>
    <?php endif; ?>
</section>
<?php if ($dash):
    $goalsNote = $dash['played'] ? number_format($dash['goals'] / $dash['played'], 1) . ' per match' : 'No results yet';
    $stats = [
        ['Teams', $dash['teams'], 'Approved in ' . $cat['name'], 'shield-check', 'teams', 'admin/registrations.php'],
        ['Players', $dash['players'], 'Registered and approved', 'person-badge', 'players', 'admin/registrations.php'],
        ['Matches played', $dash['played'] . '/' . $dash['total'], $dash['total'] === 0 ? 'Fixtures not published' : ($dash['next_stage'] ? $dash['next_stage'] . ' next' : 'All matches played'), 'calendar-check', 'played', 'admin/results.php'],
        ['Goals scored', $dash['goals'], $goalsNote, 'bullseye', 'goals', 'admin/reports.php'],
    ]; ?>
    <!-- ===== [C] Number tiles (step 1) ===== -->
    <div class="row g-3 mb-4" id="dash-stats">
        <?php foreach ($stats as $i => [$label, $value, $note, $icon, $key, $link]): ?>
            <div class="col-6 col-xl-3">
                <a class="sq-tile adm-tile at-<?= $key ?>" href="<?= url($link) ?>" data-key="<?= $key ?>">
                    <span class="sq-icon"><i class="bi bi-<?= $icon ?>"></i></span>
                    <span class="sq-text"><span class="sq-label"><?= e($label) ?></span><b><?= e((string) $value) ?></b><small><?= e($note) ?></small></span>
                </a>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- ===== [E] Needs attention (step 4) ===== -->
    <section class="mb-4" id="attention-list">
        <h2 class="block-title">Needs attention</h2>
        <?php if (!$dash['attention']): ?>
            <div class="att-clear"><i class="bi bi-check-circle-fill"></i><div><strong>All clear</strong><span>Nothing needs attention in <?= e($cat['name']) ?> right now.</span></div></div>
        <?php else: ?>
            <div class="att-grid">
                <?php foreach ($dash['attention'] as $a): ?>
                    <a class="att-card att-<?= e($a['level']) ?> attention-item" href="<?= url($a['link']) ?>">
                        <i class="bi <?= $a['level'] === 'danger' ? 'bi-exclamation-octagon-fill' : 'bi-exclamation-triangle-fill' ?>"></i>
                        <span><?= e($a['text']) ?></span>
                        <b>Open <i class="bi bi-arrow-right"></i></b>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- ===== [F] Next match, upcoming matches and latest results (step 3) ===== -->
    <div class="row g-4 mb-4">
        <div class="col-xl-6">
            <?php if ($next || !$results): ?>
                <h2 class="block-title">Next match</h2>
                <?php render_scoreboard($next, stage_text($next ?? ['stage' => 'group']), $next ? 'Match ' . $next['match_no'] : '', null, null, $dash['total'] ? 'No scheduled matches left.' : 'The fixtures have not been published yet.', 'adm-next'); ?>
            <?php else: $last = $results[0]; // nothing left to play: the last match (the final, with the champion) ?>
                <h2 class="block-title"><?= $last['stage'] === 'final' ? 'The final' : 'Last match' ?></h2>
                <?php render_scoreboard($last, stage_text($last), 'Match ' . $last['match_no'], null, null, '', 'adm-next'); ?>
            <?php endif; ?>
        </div>
        <div class="col-xl-6">
            <h2 class="block-title">Coming up <a class="block-link" href="<?= url('admin/fixtures.php') ?>">All fixtures <i class="bi bi-arrow-right"></i></a></h2>
            <div class="day-group mb-0" id="dash-upcoming">
                <?php if (count($upcoming) < 2): ?><div class="text-muted small px-3 py-4 text-center">No other matches scheduled.</div><?php endif; ?>
                <?php foreach (array_slice($upcoming, 1) as $m) {
                    match_line($m, stage_text($m) . ' · Match ' . $m['match_no'] . ' · ' . date('D d/m', strtotime($m['slot_date'])) . ' · ' . ($m['venue'] ?? 'Venue to be confirmed'));
                } ?>
            </div>
        </div>
    </div>

    <section class="mb-4">
        <h2 class="block-title">Latest results <a class="block-link" href="<?= url('admin/results.php?show=done') ?>">All results <i class="bi bi-arrow-right"></i></a></h2>
        <div class="day-group mb-0" id="dash-results">
            <?php if (!$results): ?><div class="text-muted small px-3 py-4 text-center">No results yet.</div><?php endif; ?>
            <?php foreach ($results as $m) {
                match_line($m, stage_text($m) . ' · Match ' . $m['match_no'] . ' · ' . date('D d/m', strtotime($m['slot_date'])) . ($m['venue'] ? ' · ' . $m['venue'] : ''));
            } ?>
        </div>
    </section>

    <!-- ===== [D] Goals per match day graph (step 2) ===== -->
    <section class="mb-4">
        <h2 class="block-title">Goals per match day</h2>
        <div class="card"><div class="card-body" id="goals-chart-card">
            <?php if ($dash['per_day']): ?>
                <?php render_chart(['title' => 'Goals per match day', 'labels' => array_keys($dash['per_day']), 'values' => array_values($dash['per_day'])], 'goals-chart', 240); ?>
            <?php else: ?>
                <p class="text-muted mb-0 py-5 text-center">The graph appears after the first result is recorded.</p>
            <?php endif; ?>
        </div></div>
    </section>
<?php endif; ?>

<!-- ===== [G] Setup progress: one card per category with its steps ===== -->
<section id="setup-progress">
    <h2 class="block-title">Setup progress of each category</h2>
    <?php if (!$comp): ?>
        <?php need_setup('competition'); ?>
    <?php elseif (!$cats): ?>
        <?php need_setup('category'); ?>
    <?php else: ?>
        <div class="team-grid">
            <?php foreach ($cats as $c):
                $steps = [['Rules', (bool) $c['has_rules'], 'admin/rules.php', 'Set the rules'],
                          ['Teams ' . $c['n_team'] . '/' . $c['max_teams'], $c['n_team'] > 0 && !$c['n_pending'], 'admin/registrations.php', $c['n_pending'] ? 'Approve registrations' : 'Wait for registrations']];
                if ($comp['format'] !== 'knockout') {
                    $steps[] = [$comp['format'] === 'league' ? 'League order' : 'Groups', $c['n_group'] > 0, 'admin/groups.php', $comp['format'] === 'league' ? 'Draw the league order' : 'Draw the groups'];
                }
                $steps[] = ['Fixtures', $c['n_match'] > 0, 'admin/fixtures.php', 'Generate the fixtures'];
                $todo = array_values(array_filter($steps, fn ($st) => !$st[1]))[0] ?? null;
                $nowDone = false;
                $state = !$todo ? 'st-approved' : ($c['has_rules'] ? 'st-pending' : ''); ?>
                <article class="team-card <?= $state ?>">
                    <div class="tc-head">
                        <span class="adm-cat"><?= e($c['name']) ?></span>
                        <div class="tc-name"><strong><?= e($c['name']) ?> category</strong><span><?= $c['n_match'] ? $c['n_done'] . ' of ' . $c['n_match'] . ' matches played' : 'Fixtures not published' ?></span></div>
                        <?php if ($c['n_pending']): ?><span class="badge text-bg-warning"><?= $c['n_pending'] ?> pending</span><?php endif; ?>
                    </div>
                    <ol class="tc-steps">
                        <?php foreach ($steps as [$label, $done]): $cls = $done ? 'done' : (!$nowDone ? 'now' : 'todo'); if (!$done) { $nowDone = true; } ?>
                            <li class="is-<?= $cls ?>"><span></span><?= e($label) ?></li>
                        <?php endforeach; ?>
                    </ol>
                    <?php $finished = $c['n_match'] && $c['n_done'] === $c['n_match']; ?>
                    <a class="tc-next" href="<?= url(($todo ? $todo[2] : ($finished ? 'admin/reports.php' : 'admin/results.php')) . '?ctx_cat=' . $c['category_id'] . (!$todo && $finished ? '&type=final&go=1' : '')) ?>"><?= e($todo ? $todo[3] : ($finished ? 'View the final report' : 'Record match results')) ?> <i class="bi bi-arrow-right"></i></a>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php if ($next): ?><script src="<?= url('assets/js/countdown.js') ?>"></script><?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
