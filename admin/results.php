<?php
/**
 * ============================================================================
 *  MODULE 6.0  Match Result and Event Recording
 *  PROGRAM     lk_6001 Record match result (list of matches) (DFD 6.1)
 *  SCREEN      Match Results list                          USER: Administrator
 * ============================================================================
 *  Lists the published matches of the category chosen in the top bar with
 *  their score. "Record result" opens admin/record_result.php (Figure 4.13)
 *  for a match that has been played; a recorded result is final, so "View"
 *  only shows it (read-only).
 *
 *  Sections in this file (search for the letter, e.g. "[B]"):
 *   [A] Load the matches of the category and count the results to record
 *   [A2] Band numbers, category switch, list grouped by match day
 *   [B0] Heading band (results recorded, suspended players)
 *   [B] Filter tabs: To record / Recorded / All matches
 *   [C] Matches by match day with Record / View buttons
 * ============================================================================
 */
require __DIR__ . '/../includes/init.php';
require_login('admin');
handle_context_switch($pdo);
$comp = current_competition($pdo);
$cat = current_category($pdo);

/* ----------------------------------------------------------------------------
 *  [A] Load the matches of the category and count the results to record
 * ---------------------------------------------------------------------------- */
$rows = [];
if ($cat) {
    $s = $pdo->prepare("SELECT m.match_id FROM matches m LEFT JOIN match_slots s ON s.slot_id = m.slot_id
                         WHERE m.category_id = ?
                      ORDER BY FIELD(m.stage, 'group', 'r16', 'qf', 'sf', 'final'), s.slot_date IS NULL, s.slot_date, s.kickoff, m.match_no");
    $s->execute([$cat['category_id']]);
    foreach ($s->fetchAll(PDO::FETCH_COLUMN) as $id) {
        $m = result_match($pdo, (int) $id);
        $m['blocked'] = $m['status'] === 'completed' ? null : result_blocked($m);
        $rows[] = $m;
    }
    $all = category_matches($pdo, (int) $cat['category_id']);
    $labels = ko_published_labels($pdo, $comp, $cat, category_rules($pdo, (int) $cat['category_id']), $all);
    $byId = array_column($all, null, 'match_id');
}
$filters = ['todo' => ['To record', 'bi-pencil-square', 'Played, no result yet'], 'done' => ['Recorded', 'bi-check2-circle', 'Result saved'], 'all' => ['All matches', 'bi-list-ul', 'Every published match']];
$todo = array_filter($rows, fn ($m) => $m['status'] !== 'completed' && !$m['blocked']);
$done = array_filter($rows, fn ($m) => $m['status'] === 'completed');
$filter = isset($filters[$_GET['show'] ?? '']) ? $_GET['show'] : ($todo ? 'todo' : 'all');
$shown = ['todo' => $todo, 'done' => $done, 'all' => $rows][$filter];

/* ----------------------------------------------------------------------------
 *  [A2] Band numbers, category switch and the list grouped by match day
 * ---------------------------------------------------------------------------- */
$nSusp = 0;
$catList = [];
if ($cat) {
    $s = $pdo->prepare("SELECT COUNT(*) FROM suspensions s JOIN team_players tp ON tp.team_player_id = s.team_player_id
                         JOIN teams t ON t.team_id = tp.team_id WHERE t.category_id = ? AND s.status = 'active'");
    $s->execute([$cat['category_id']]);
    $nSusp = (int) $s->fetchColumn();
}
if ($comp) {
    // Results waiting per category: scheduled, both teams known, day reached
    $s = $pdo->prepare("SELECT k.category_id, k.name,
                               (SELECT COUNT(*) FROM matches m JOIN match_slots sl ON sl.slot_id = m.slot_id
                                 WHERE m.category_id = k.category_id AND m.status = 'scheduled' AND m.home_team_id IS NOT NULL
                                   AND m.away_team_id IS NOT NULL AND sl.slot_date <= CURDATE()) AS n_wait
                          FROM categories k WHERE k.competition_id = ? ORDER BY k.name");
    $s->execute([$comp['competition_id']]);
    $catList = $s->fetchAll();
}
$dayNo = array_flip(array_values(array_unique(array_filter(array_map(fn ($m) => (string) $m['slot_date'], $rows)))));
usort($shown, fn ($a, $b) => [$a['slot_date'] === null, $a['slot_date'], $a['kickoff'], $a['match_no']] <=> [$b['slot_date'] === null, $b['slot_date'], $b['kickoff'], $b['match_no']]);
if ($filter === 'done') {
    $shown = array_reverse($shown);   // latest result first
}
$days = [];
foreach ($shown as $m) {
    $days[(string) $m['slot_date']][] = $m;
}

$pageTitle = 'Match Results';
$active = 'Match Results';
$crumb = 'Matches / Match Results';
$pageCss = ['assets/css/home.css', 'assets/css/manager.css', 'assets/css/admin.css'];
require __DIR__ . '/../includes/header.php';
?>
<!-- ===== [B0] Heading band ===== -->
<section class="dash-band reg-band">
    <div class="reg-band-main">
        <span class="crest crest-lg crest-new rules-crest" aria-hidden="true"><?= $cat ? e($cat['name']) : '<i class="bi bi-pencil-square"></i>' ?></span>
        <div>
            <p class="dash-kicker">Matches · Match results</p>
            <h1 class="dash-title"><?= $comp ? e($comp['name']) : 'Match Results' ?></h1>
            <p class="dash-sub">Record the goals and cards from each score sheet. The score and suspensions follow from them.</p>
        </div>
    </div>
    <?php if ($cat && $rows): ?>
        <div class="adm-progress">
            <span class="nm-kicker">Results recorded</span>
            <div class="adm-progress-num"><b><?= count($done) ?></b><span>of <?= count($rows) ?> matches</span></div>
            <div class="sm-bar"><i style="width: <?= round(count($done) / count($rows) * 100) ?>%"></i></div>
            <small><?= count($todo) ? count($todo) . ' waiting to be recorded' : 'Nothing waiting' ?> · <?= $nSusp ?> player<?= $nSusp === 1 ? '' : 's' ?> suspended</small>
        </div>
    <?php endif; ?>
</section>
<?php if (!$comp): need_setup('competition'); elseif (!$cat): need_setup('category'); else: ?>
<div class="fx-list-head">
    <h2 class="block-title">Matches of <?= e($cat['name']) ?></h2>
    <?php if (count($catList) > 1): ?>
        <nav class="sq-seg" aria-label="Category">
            <?php foreach ($catList as $k): ?>
                <a class="<?= (int) $k['category_id'] === (int) $cat['category_id'] ? 'active' : '' ?>" href="?ctx_cat=<?= $k['category_id'] ?>"
                   title="<?= $k['n_wait'] ?> to record"><?= e($k['name']) ?><?php if ($k['n_wait']): ?><span class="seg-wait"><?= $k['n_wait'] ?></span><?php endif; ?></a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>
</div>
<?php if (!$rows): ?>
    <p class="block-empty">No fixtures have been published for <?= e($cat['name']) ?> yet. Generate them in <a href="<?= url('admin/fixtures.php') ?>">Fixtures &amp; Brackets</a> first.</p>
<?php else: ?>

<!-- ===== [B] Filter tabs ===== -->
<div class="rules-tabbar page-bar mb-3">
    <ul class="nav rules-tabs page-tabs">
        <?php foreach ($filters as $k => [$label, $icon, $note]): $n = count(['todo' => $todo, 'done' => $done, 'all' => $rows][$k]); ?>
            <li class="nav-item"><a class="nav-link <?= $filter === $k ? 'active' : '' ?>" href="?show=<?= $k ?>" title="<?= $note ?>"><i class="bi <?= $icon ?>"></i><?= $label ?> <span class="tab-count <?= $k === 'todo' && $n ? 'is-wait' : '' ?>"><?= $n ?></span></a></li>
        <?php endforeach; ?>
    </ul>
</div>

<!-- ===== [C] Matches by match day with Record / View buttons ===== -->
<?php if (!$shown): ?>
    <p class="block-empty"><?= $filter === 'todo' ? 'No results waiting to be recorded. A match can be recorded from its match day on.' : 'No results recorded yet.' ?></p>
<?php endif; ?>
<div id="results-table">
<?php foreach ($days as $d => $list): ?>
    <div class="slot-day mb-3">
        <div class="slot-day-head">
            <strong><?= $d !== '' ? 'Match day ' . ($dayNo[$d] + 1) . ' · ' . date('l, j F Y', strtotime($d)) : 'Waiting for a new date' ?></strong>
            <span><?= count($list) ?> match<?= count($list) === 1 ? '' : 'es' ?></span>
        </div>
        <ul class="slot-list">
            <?php foreach ($list as $m): $pm = $byId[$m['match_id']];
                $h = side_name($pm, 'home', $all, $labels); $a = side_name($pm, 'away', $all, $labels);
                if ($m['status'] === 'completed') { [$st, $stText] = ['played', 'Recorded']; }
                elseif (!$m['blocked']) { [$st, $stText] = ['todo', 'To record']; }
                elseif ($m['status'] === 'postponed') { [$st, $stText] = ['postponed', 'Postponed']; }
                else { [$st, $stText] = ['later', !$m['home_team_id'] || !$m['away_team_id'] ? 'Teams not known' : 'Not played yet']; } ?>
                <li class="fx-row res-row is-<?= $st ?>">
                    <span class="slot-no"><?= $m['match_no'] ?></span>
                    <span class="slot-time"><b><?= format_kickoff($m['kickoff']) ?></b><small><?= e($m['venue'] ?? 'Slot freed') ?></small></span>
                    <span class="slot-match">
                        <span class="adm-cat fx-stage"><?= e(stage_text($m, $comp['format'])) ?></span>
                        <span class="sm-team sm-home"><?= team_crest($m['home_name'], $m['home_logo']) ?><span class="sm-name"><?= e($h) ?></span></span>
                        <?php if ($m['status'] === 'completed'): [$hs, $as] = final_score($m); ?>
                            <span class="adm-score"><b><?= $hs ?>–<?= $as ?></b><?= $m['home_pens'] !== null ? '<small>' . $m['home_pens'] . '–' . $m['away_pens'] . ' pens</small>' : ($m['home_score_et'] !== null ? '<small>aet</small>' : '') ?></span>
                        <?php else: ?>
                            <span class="sm-v">v</span>
                        <?php endif; ?>
                        <span class="sm-team"><?= team_crest($m['away_name'], $m['away_logo']) ?><span class="sm-name"><?= e($a) ?></span></span>
                    </span>
                    <span class="slot-state" <?= $m['blocked'] ? 'title="' . e($m['blocked']) . '"' : '' ?>><?= $stText ?></span>
                    <span class="fx-act">
                        <?php if ($st === 'played'): ?>
                            <a class="btn btn-sm btn-outline-secondary" href="<?= url('admin/record_result.php?match=' . $m['match_id']) ?>" title="Recorded results are final"><i class="bi bi-lock"></i> View</a>
                        <?php elseif ($st === 'todo'): ?>
                            <a class="btn btn-sm btn-gold" href="<?= url('admin/record_result.php?match=' . $m['match_id']) ?>">Record result</a>
                        <?php endif; ?>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endforeach; ?>
</div>
<p class="rules-hint"><i class="bi bi-info-circle me-1"></i>A result can be recorded from the match day on, once both teams are known. Hover over a status to see why a match is waiting.</p>
<?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
