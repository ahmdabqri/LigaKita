<?php
/**
 * ============================================================================
 *  MODULE 8.0  Standings, Brackets and Public Portal
 *  PROGRAM     lk_8002 Public portal (tournament page)       (DFD 8.2)
 *              lk_8001 Calculate group standings             (DFD 8.1)
 *  SCREEN      Figures 4.15 to 4.20 (tabs)                   USER: Public (no login)
 * ============================================================================
 *  One tournament category, chosen in the top bar (?cat=ID, or ?comp=ID for
 *  its first category). Tabs (?tab=):
 *    overview  next match, latest results, top scorers, recent updates
 *    fixtures  Fixtures & Results, with filters and the goals and cards
 *    standings group tables (lk_8001)            (not for knockout-only)
 *    bracket   knockout bracket (Module 7.0)     (not for leagues)
 *    scorers   top scorers (lk_8001)
 *  Only names are shown: never a player's date of birth, ID number or photo.
 *
 *  Sections in this file (search for the letter, e.g. "[C]"):
 *   [A] Find the category and load what the tab needs
 *   [B] Tournament heading and tabs
 *   [C] Overview tab
 *   [D] Fixtures & Results tab
 *   [E] Standings tab
 *   [F] Knockout Bracket tab
 *   [G] Top Scorers tab
 * ============================================================================
 */
require __DIR__ . '/includes/init.php';

/* ----------------------------------------------------------------------------
 *  [A] Find the category and load what the tab needs
 * ---------------------------------------------------------------------------- */
$catId = (int) ($_GET['cat'] ?? 0);
if (!$catId && isset($_GET['comp'])) {
    $s = $pdo->prepare('SELECT k.category_id FROM categories k WHERE k.competition_id = ?
                      ORDER BY (SELECT COUNT(*) FROM matches m WHERE m.category_id = k.category_id) = 0, k.name LIMIT 1');
    $s->execute([(int) $_GET['comp']]);
    $catId = (int) $s->fetchColumn();
}
$s = $pdo->prepare('SELECT * FROM categories WHERE category_id = ?');
$s->execute([$catId]);
$selCat = $s->fetch();
if (!$selCat) {
    redirect('index.php');
}
$s = $pdo->prepare('SELECT * FROM competitions WHERE competition_id = ?');
$s->execute([$selCat['competition_id']]);
$selComp = $s->fetch();
$rules = category_rules($pdo, $catId);

$tabs = ['overview' => 'Overview', 'fixtures' => 'Fixtures & Results'];
if ($selComp['format'] !== 'knockout') {
    $tabs['standings'] = 'Standings';
}
if ($selComp['format'] !== 'league') {
    $tabs['bracket'] = 'Knockout Bracket';
}
$tabs['scorers'] = 'Top Scorers';
$tab = isset($tabs[$_GET['tab'] ?? '']) ? $_GET['tab'] : 'overview';

$all = category_matches($pdo, $catId);
$labels = ko_published_labels($pdo, $selComp, $selCat, $rules, $all);
$nTeams = (int) $pdo->query('SELECT COUNT(*) FROM teams WHERE category_id = ' . $catId . " AND reg_status = 'approved'")->fetchColumn();
$link = fn (string $t, array $extra = []) => url('tournament.php?' . http_build_query(['cat' => $catId, 'tab' => $t] + $extra));

$pageTitle = $selComp['name'] . ' ' . $selCat['name'];
require __DIR__ . '/includes/public_header.php';
?>
<!-- ===== [B] Tournament heading and tabs ===== -->
<div class="tour-head mb-4">
    <div class="container pt-3">
        <div class="d-flex flex-wrap align-items-end justify-content-between gap-2">
            <div class="pb-2">
                <h1 class="h3 fw-bold mb-1"><?= e($selComp['name']) ?></h1>
                <div class="text-muted small"><?= e($selCat['name']) ?> · <?= $nTeams ?> teams · <?= format_date($selComp['start_date']) ?> to <?= format_date($selComp['end_date']) ?> · <span id="stage-text"><?= e(category_stage($selComp, $all)) ?></span></div>
            </div>
            <nav class="nav tour-tabs flex-nowrap overflow-auto">
                <?php foreach ($tabs as $k => $label): ?>
                    <a class="nav-link text-nowrap <?= $tab === $k ? 'active' : '' ?>" href="<?= $link($k) ?>"><?= $label ?></a>
                <?php endforeach; ?>
            </nav>
        </div>
    </div>
</div>
<div class="container pb-4">
<?php if ($tab === 'overview'):
    /* ---- [C] Overview tab ---- */
    $next = upcoming_matches($pdo, $catId, 1)[0] ?? null;
    $latest = latest_results($pdo, $catId, 5);
    $scorers = top_scorers($pdo, $catId, 5);
    $updates = recent_updates($pdo, $catId);
    ?>
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card mb-4" id="next-match">
                <div class="card-header">Next match</div>
                <div class="card-body text-center py-4">
                    <?php if ($next): ?>
                        <div class="small text-muted mb-2"><?= e(stage_text($next)) ?> · Match <?= $next['match_no'] ?> · <?= format_day($next['slot_date']) ?>, <?= format_kickoff($next['kickoff']) ?> · <?= e($next['venue']) ?></div>
                        <div class="d-flex justify-content-center align-items-center gap-4 fs-4 fw-bold flex-wrap">
                            <span><?= e(side_name($next, 'home', $all, $labels)) ?></span><span class="text-muted fs-5">v</span><span><?= e(side_name($next, 'away', $all, $labels)) ?></span>
                        </div>
                    <?php else: ?>
                        <span class="text-muted">No upcoming match.</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card">
                <div class="card-header d-flex justify-content-between">Latest results <a class="small" href="<?= $link('fixtures', ['show' => 'results']) ?>">All results <i class="bi bi-arrow-right"></i></a></div>
                <div class="list-group list-group-flush">
                    <?php if (!$latest): ?><div class="list-group-item text-muted text-center py-4">No results yet.</div><?php endif; ?>
                    <?php foreach ($latest as $m): $w = winner_side($m); ?>
                        <div class="list-group-item d-flex flex-wrap align-items-center gap-3">
                            <span class="small text-muted" style="width: 6rem"><?= e(stage_text($m)) ?></span>
                            <span class="flex-fill text-end"><?= e($m['home_name']) ?></span>
                            <span class="score-pill"><?= ($m['home_score_et'] ?? $m['home_score']) . ' – ' . ($m['away_score_et'] ?? $m['away_score']) ?></span>
                            <span class="flex-fill"><?= e($m['away_name']) ?></span>
                            <?php if ($m['home_pens'] !== null): ?><span class="small text-muted w-100 text-end"><?= e($m[$w . '_name']) ?> won <?= max($m['home_pens'], $m['away_pens']) ?> – <?= min($m['home_pens'], $m['away_pens']) ?> on penalties</span>
                            <?php elseif ($m['home_score_et'] !== null): ?><span class="small text-muted w-100 text-end">After extra time</span><?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between">Top scorers <a class="small" href="<?= $link('scorers') ?>">View all <i class="bi bi-arrow-right"></i></a></div>
                <ol class="list-group list-group-flush">
                    <?php if (!$scorers): ?><li class="list-group-item text-muted">No goals yet.</li><?php endif; ?>
                    <?php foreach ($scorers as $p): ?>
                        <li class="list-group-item d-flex align-items-center gap-3"><span class="text-muted"><?= $p['rank'] ?>.</span>
                            <span class="flex-fill"><span class="fw-semibold"><?= e($p['full_name']) ?></span><span class="small text-muted d-block"><?= e($p['team_name']) ?></span></span>
                            <span class="fs-5 fw-bold"><?= $p['goals'] ?></span></li>
                    <?php endforeach; ?>
                </ol>
            </div>
            <div class="card">
                <div class="card-header">Recent updates</div>
                <ul class="list-group list-group-flush" id="recent-updates">
                    <?php if (!$updates): ?><li class="list-group-item text-muted">No updates yet.</li><?php endif; ?>
                    <?php foreach ($updates as $u): ?>
                        <li class="list-group-item small d-flex gap-3"><span class="text-muted" style="width: 2.8rem"><?= $u['date'] ? date('d/m', strtotime($u['date'])) : '<i class="bi bi-exclamation-circle"></i>' ?></span><span><?= e($u['text']) ?></span></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>

<?php elseif ($tab === 'fixtures'):
    /* ---- [D] Fixtures & Results tab: filters, then one block per match day ---- */
    $show = in_array($_GET['show'] ?? '', ['results', 'upcoming'], true) ? $_GET['show'] : 'all';
    $teamF = (int) ($_GET['team'] ?? 0);
    $dateF = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date'] ?? '') ? $_GET['date'] : '';
    $teams = team_names($pdo, $catId);
    asort($teams);
    $dates = array_values(array_unique(array_filter(array_column($all, 'slot_date'))));
    sort($dates);
    $events = category_events($pdo, $catId);
    $s = $pdo->prepare('SELECT r.* FROM match_results r JOIN matches m ON m.match_id = r.match_id WHERE m.category_id = ?');
    $s->execute([$catId]);
    $res = array_column($s->fetchAll(), null, 'match_id');
    $days = [];
    foreach ($all as $m) {
        $m += $res[$m['match_id']] ?? ['home_score' => null, 'away_score' => null, 'home_score_et' => null, 'away_score_et' => null, 'home_pens' => null, 'away_pens' => null];
        $done = $m['status'] === 'completed';
        if (($show === 'results' && !$done) || ($show === 'upcoming' && $done) || ($teamF && (int) $m['home_team_id'] !== $teamF && (int) $m['away_team_id'] !== $teamF)
            || ($dateF && $m['slot_date'] !== $dateF)) {
            continue;
        }
        $days[$m['slot_date'] ?? ''][] = $m;
    }
    uksort($days, fn ($a, $b) => [$a === '', $a] <=> [$b === '', $b]);
    $icons = ['goal' => 'bi-record-circle', 'own_goal' => 'bi-record-circle text-danger', 'yellow' => 'bi-square-fill text-warning', 'red' => 'bi-square-fill text-danger'];
    ?>
    <form class="d-flex flex-wrap gap-2 mb-4" method="get">
        <input type="hidden" name="cat" value="<?= $catId ?>"><input type="hidden" name="tab" value="fixtures">
        <div class="btn-group" role="group" aria-label="Show">
            <?php foreach (['all' => 'All matches', 'results' => 'Results', 'upcoming' => 'Upcoming'] as $k => $label): ?>
                <a class="btn <?= $show === $k ? 'btn-dark' : 'btn-outline-secondary' ?>" href="<?= $link('fixtures', array_filter(['show' => $k, 'team' => $teamF ?: null, 'date' => $dateF ?: null])) ?>"><?= $label ?></a>
            <?php endforeach; ?>
        </div>
        <input type="hidden" name="show" value="<?= $show ?>">
        <select name="team" class="form-select ms-md-auto" style="max-width: 220px" onchange="this.form.submit()" aria-label="Team">
            <option value="">Team: All teams</option>
            <?php foreach ($teams as $id => $n): ?><option value="<?= $id ?>" <?= $teamF === $id ? 'selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?>
        </select>
        <select name="date" class="form-select" style="max-width: 200px" onchange="this.form.submit()" aria-label="Date">
            <option value="">Date: All dates</option>
            <?php foreach ($dates as $d): ?><option value="<?= $d ?>" <?= $dateF === $d ? 'selected' : '' ?>><?= format_day($d) ?></option><?php endforeach; ?>
        </select>
    </form>
    <?php if (!$days): ?><div class="card"><div class="card-body text-muted"><?= $all ? 'No matches match these filters.' : 'The fixtures have not been published yet.' ?></div></div><?php endif; ?>
    <?php foreach ($days as $day => $list): $stages = array_unique(array_map(fn ($m) => $m['stage'] === 'group' ? ($selComp['format'] === 'league' ? 'League' : 'Group stage') : STAGE_NAMES[$m['stage']], $list)); ?>
        <div class="card mb-3 match-day">
            <div class="card-header match-day-head"><?= $day ? date('l, d/m/Y', strtotime($day)) : 'Date to be decided' ?> · <?= e(implode(', ', $stages)) ?></div>
            <div class="list-group list-group-flush">
                <?php foreach ($list as $m): $label = match_status_label($m); $ev = $events[$m['match_id']] ?? []; $w = $m['status'] === 'completed' ? winner_side($m) : null; ?>
                    <div class="list-group-item match-row d-flex flex-wrap align-items-center gap-2 gap-md-3" <?= $ev ? 'data-bs-toggle="collapse" data-bs-target="#ev-' . $m['match_id'] . '" role="button" aria-expanded="false"' : '' ?>>
                        <span class="small text-muted" style="width: 4.5rem"><?= $m['kickoff'] ? format_kickoff($m['kickoff']) : '–' ?></span>
                        <span class="small text-muted" style="width: 6.5rem"><?= e(stage_text($m)) ?></span>
                        <span class="flex-fill text-end <?= $w === 'home' ? 'fw-bold' : '' ?>"><?= e(side_name($m, 'home', $all, $labels)) ?></span>
                        <span class="score-pill <?= $m['status'] === 'completed' ? '' : 'upcoming' ?>"><?= $m['status'] === 'completed' ? e(score_text($m)) : 'v' ?></span>
                        <span class="flex-fill <?= $w === 'away' ? 'fw-bold' : '' ?>"><?= e(side_name($m, 'away', $all, $labels)) ?></span>
                        <span class="small text-muted d-none d-lg-inline" style="width: 11rem"><?= e($m['venue'] ?? '') ?></span>
                        <span class="badge rounded-pill <?= $label === 'Upcoming' ? 'text-bg-light border' : ($label === 'Postponed' ? 'text-bg-dark' : 'text-bg-secondary') ?>" style="width: 5.5rem"><?= $label ?></span>
                        <i class="bi bi-chevron-down small text-muted <?= $ev ? '' : 'invisible' ?>"></i>
                    </div>
                    <?php if ($ev): ?>
                        <div class="collapse" id="ev-<?= $m['match_id'] ?>"><div class="px-4 py-2 bg-light border-top small">
                            <ul class="event-list">
                                <?php foreach ($ev as $e): ?>
                                    <li><span class="text-muted"><?= $e['minute'] ?>'</span> <i class="bi <?= $icons[$e['event_type']] ?>"></i> <?= e($e['full_name']) ?> <span class="text-muted">(<?= e($e['team_name']) ?><?= $e['event_type'] === 'own_goal' ? ', own goal' : '' ?>)</span></li>
                                <?php endforeach; ?>
                            </ul>
                        </div></div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>
    <p class="small text-muted">FT = full time, AET = after extra time, Pens = decided on penalties (shoot-out score in brackets). Select a played match to see its goals and cards.</p>

<?php elseif ($tab === 'standings'):
    /* ---- [E] Standings tab (lk_8001) ---- */
    $standings = group_standings($pdo, $catId, $rules);
    ?>
    <?php if (!$standings): ?>
        <div class="card"><div class="card-body text-muted">The groups have not been drawn yet.</div></div>
    <?php else: ?>
        <div class="row g-4">
            <?php render_group_tables($standings, $selComp, $rules); ?>
            <div class="col-xl-6"><?php render_standings_key($selComp, $rules); ?></div>
        </div>
    <?php endif; ?>

<?php elseif ($tab === 'bracket'):
    /* ---- [F] Knockout Bracket tab (Module 7.0 results) ---- */
    render_bracket($pdo, $selComp, $selCat, $rules);

else:
    /* ---- [G] Top Scorers tab (lk_8001): shared ranks, own goals not counted ---- */
    $scorers = top_scorers($pdo, $catId);
    ?>
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card">
                <div class="table-responsive">
                    <table class="table align-middle mb-0" id="scorers-table">
                        <thead><tr><th class="ps-3">Rank</th><th>Player</th><th class="d-none d-sm-table-cell">Team</th><th class="text-end d-none d-sm-table-cell">Matches</th><th class="text-end pe-3">Goals</th></tr></thead>
                        <tbody>
                        <?php if (!$scorers): ?><tr><td colspan="5" class="text-muted text-center py-4">No goals yet.</td></tr><?php endif; ?>
                        <?php foreach ($scorers as $p): ?>
                            <tr><td class="ps-3"><?= $p['rank'] ?></td><td><?= e($p['full_name']) ?><span class="d-sm-none small text-muted d-block"><?= e($p['team_name']) ?></span></td>
                                <td class="d-none d-sm-table-cell"><?= e($p['team_name']) ?></td>
                                <td class="text-end d-none d-sm-table-cell"><?= (int) $p['matches'] ?></td><td class="text-end pe-3 fw-semibold"><?= $p['goals'] ?></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <p class="small text-muted mt-2">Players level on goals share the same rank. Own goals are not counted. Matches = matches played by the player's team.</p>
        </div>
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header">Top 5 scorers</div>
                <div class="card-body" id="scorer-bars">
                    <?php if ($scorers): render_scorer_bars(array_slice($scorers, 0, 5)); else: ?><span class="text-muted">No goals yet.</span><?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
</div>
<?php require __DIR__ . '/includes/public_footer.php'; ?>
