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
 *   [B] Tournament heading (pitch band, numbers) and tabs. Styles: tournament.css
 *   [C] Overview tab ([C1] organiser contact for teams that want to join)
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

$played = count(array_filter($all, fn ($m) => $m['status'] === 'completed'));
$goals = (int) $pdo->query("SELECT COUNT(*) FROM match_events e JOIN matches m ON m.match_id = e.match_id
                            WHERE m.category_id = $catId AND e.event_type IN ('goal', 'own_goal')")->fetchColumn();

$pageTitle = $selComp['name'] . ' ' . $selCat['name'];
$pageCss = ['assets/css/home.css', 'assets/css/tournament.css'];
require __DIR__ . '/includes/public_header.php';
?>
<!-- ===== [B] Tournament heading (pitch band with the numbers) and tabs ===== -->
<section class="tour-hero">
    <div class="container">
        <div class="tour-hero-main">
            <div class="tour-hero-copy">
                <p class="tour-kicker"><span class="tour-status st-<?= e($selComp['status']) ?>"><span class="pick-dot dot-<?= e($selComp['status']) ?>"></span><?= e(ucfirst($selComp['status'])) ?></span><span><?= e(FORMATS[$selComp['format']] ?? $selComp['format']) ?></span></p>
                <h1 class="tour-title"><?= e($selComp['name']) ?></h1>
                <div class="tour-meta"><span class="tour-cat"><?= e($selCat['name']) ?></span> · <?= $nTeams ?> teams · <?= format_date($selComp['start_date']) ?> to <?= format_date($selComp['end_date']) ?> · <span id="stage-text"><?= e(category_stage($selComp, $all)) ?></span></div>
            </div>
            <div class="tour-stats">
                <div class="tour-stat">
                    <span class="ts-icon"><i class="bi bi-calendar-check"></i></span>
                    <span class="ts-text"><span class="tour-stat-value"><?= $played ?><small>/<?= count($all) ?></small></span><span class="tour-stat-label">Matches played</span></span>
                </div>
                <div class="tour-stat">
                    <span class="ts-icon"><i class="ev-ball ts-ball"></i></span>
                    <span class="ts-text"><span class="tour-stat-value"><?= $goals ?></span><span class="tour-stat-label">Goals</span></span>
                </div>
                <div class="tour-stat">
                    <span class="ts-icon"><i class="bi bi-graph-up-arrow"></i></span>
                    <span class="ts-text"><span class="tour-stat-value"><?= $played ? number_format($goals / $played, 1) : '0.0' ?><small class="ts-unit">goals</small></span><span class="tour-stat-label">Per match</span></span>
                </div>
            </div>
        </div>
    </div>
    <div class="tour-tabbar">
        <div class="container">
            <nav class="nav tour-tabs flex-nowrap overflow-auto">
                <?php foreach ($tabs as $k => $label): ?>
                    <a class="nav-link text-nowrap <?= $tab === $k ? 'active' : '' ?>" href="<?= $link($k) ?>"><?= $label ?></a>
                <?php endforeach; ?>
            </nav>
        </div>
    </div>
</section>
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
            <section class="home-block">
                <?php if ($next):
                    render_scoreboard($next, 'Next match', stage_text($next, $selComp['format']) . ' · Match ' . $next['match_no'], side_name($next, 'home', $all, $labels), side_name($next, 'away', $all, $labels), '', 'next-match');
                elseif ($latest):
                    render_scoreboard($latest[0], $latest[0]['stage'] === 'final' ? 'The final' : 'Latest result', stage_text($latest[0], $selComp['format']) . ' · Match ' . $latest[0]['match_no'], null, null, '', 'next-match');
                else:
                    render_scoreboard(null, '', '', null, null, $all ? 'No upcoming match.' : 'The fixtures have not been published yet.', 'next-match');
                endif; ?>
            </section>
            <section class="home-block" id="latest-results">
                <h2 class="block-title">Latest results <a class="block-link" href="<?= $link('fixtures', ['show' => 'results']) ?>">All results <i class="bi bi-arrow-right"></i></a></h2>
                <?php if (!$latest): ?><p class="block-empty">No results yet.</p><?php endif; ?>
                <?php foreach (by_day($latest) as $day => $ms): ?>
                    <div class="day-group">
                        <div class="day-head"><?= date('l, j F Y', strtotime($day)) ?></div>
                        <?php foreach ($ms as $m) { match_line($m, stage_text($m, $selComp['format']) . ' · Match ' . $m['match_no'] . ($m['venue'] ? ' · ' . $m['venue'] : '')); } ?>
                    </div>
                <?php endforeach; ?>
            </section>
        </div>
        <div class="col-lg-4">
            <?php if ($selComp['contact_phone']):
                // [C1] Organiser contact: how a new team asks to join (the contact happens outside the system).
                $regOpen = $selComp['status'] !== 'completed' && $selCat['reg_closes'] >= date('Y-m-d');
                $digits = preg_replace('/\D/', '', $selComp['contact_phone']);
                $wa = 'https://wa.me/' . (str_starts_with($digits, '0') ? '6' . $digits : $digits); ?>
                <section class="home-block">
                    <div class="join-card <?= $regOpen ? 'is-open' : '' ?>">
                        <span class="join-kicker"><?= $regOpen ? 'Registration open · closes ' . date('j M Y', strtotime($selCat['reg_closes'])) : 'Organiser contact' ?></span>
                        <h2 class="join-title"><?= $regOpen ? 'Want your team in ' . e($selCat['name']) . '?' : 'Questions about this tournament?' ?></h2>
                        <p class="join-text"><?= $regOpen ? 'Contact the organiser. They create your team manager account, then you register your team and players here.' : 'Contact the organiser' . ($selComp['organiser'] ? ', ' . e($selComp['organiser']) : '') . '.' ?></p>
                        <div class="join-person"><i class="bi bi-person-circle"></i><span><b><?= e($selComp['contact_name']) ?></b><small><?= e($selComp['contact_phone']) ?></small></span></div>
                        <div class="join-actions">
                            <a class="btn btn-sm join-wa" href="<?= e($wa) ?>" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> WhatsApp</a>
                            <a class="btn btn-outline-light btn-sm" href="tel:<?= e($digits) ?>"><i class="bi bi-telephone"></i> Call</a>
                        </div>
                    </div>
                </section>
            <?php endif; ?>
            <section class="home-block">
                <h2 class="block-title">Top scorers <a class="block-link" href="<?= $link('scorers') ?>">View all <i class="bi bi-arrow-right"></i></a></h2>
                <ol class="scorer-list">
                    <?php if (!$scorers): ?><li class="block-empty">No goals yet.</li><?php endif; ?>
                    <?php foreach ($scorers as $p): ?>
                        <li class="<?= $p['rank'] === 1 ? 'is-top' : '' ?>">
                            <span class="sl-rank"><?= $p['rank'] ?></span>
                            <?= team_crest($p['team_name']) ?>
                            <span class="sl-name"><span><?= e($p['full_name']) ?></span><small><?= e($p['team_name']) ?></small></span>
                            <span class="sl-goals"><?= $p['goals'] ?><small>goals</small></span>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </section>
            <section class="home-block">
                <h2 class="block-title">Recent updates</h2>
                <ul class="update-list" id="recent-updates">
                    <?php if (!$updates): ?><li class="update-empty">No updates yet.</li><?php endif; ?>
                    <?php foreach ($updates as $u): ?>
                        <li class="<?= $u['date'] ? '' : 'is-alert' ?>"><span class="ul-date"><?= $u['date'] ? date('d M', strtotime($u['date'])) : '<i class="bi bi-exclamation-circle"></i>' ?></span><span class="ul-text"><?= e($u['text']) ?></span></li>
                    <?php endforeach; ?>
                </ul>
            </section>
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
    $icons = ['goal' => 'ev-ball', 'own_goal' => 'ev-ball ev-og', 'yellow' => 'bi bi-square-fill text-warning', 'red' => 'bi bi-square-fill text-danger'];
    ?>
    <form class="fixture-filter" method="get">
        <input type="hidden" name="cat" value="<?= $catId ?>"><input type="hidden" name="tab" value="fixtures">
        <div class="seg" role="group" aria-label="Show">
            <?php foreach (['all' => 'All matches', 'results' => 'Results', 'upcoming' => 'Upcoming'] as $k => $label): ?>
                <a class="btn seg-btn <?= $show === $k ? 'active' : '' ?>" href="<?= $link('fixtures', array_filter(['show' => $k, 'team' => $teamF ?: null, 'date' => $dateF ?: null])) ?>"><?= $label ?></a>
            <?php endforeach; ?>
        </div>
        <input type="hidden" name="show" value="<?= $show ?>">
        <select name="team" class="form-select filter-select ms-md-auto" onchange="this.form.submit()" aria-label="Team">
            <option value="">Team: All teams</option>
            <?php foreach ($teams as $id => $n): ?><option value="<?= $id ?>" <?= $teamF === $id ? 'selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?>
        </select>
        <select name="date" class="form-select filter-select" onchange="this.form.submit()" aria-label="Date">
            <option value="">Date: All dates</option>
            <?php foreach ($dates as $d): ?><option value="<?= $d ?>" <?= $dateF === $d ? 'selected' : '' ?>><?= format_day($d) ?></option><?php endforeach; ?>
        </select>
    </form>
    <?php if (!$days): ?><div class="block-empty"><div><?= $all ? 'No matches match these filters.' : 'The fixtures have not been published yet.' ?></div></div><?php endif; ?>
    <?php foreach ($days as $day => $list): $stages = array_unique(array_map(fn ($m) => $m['stage'] === 'group' ? ($selComp['format'] === 'league' ? 'League' : 'Group stage') : STAGE_NAMES[$m['stage']], $list)); ?>
        <div class="day-group match-day">
            <div class="day-head match-day-head"><?= $day ? date('l, d/m/Y', strtotime($day)) : 'Date to be decided' ?> · <?= e(implode(', ', $stages)) ?></div>
            <div class="list-group list-group-flush">
                <?php foreach ($list as $m): $label = match_status_label($m); $ev = $events[$m['match_id']] ?? []; $w = $m['status'] === 'completed' ? winner_side($m) : null; ?>
                    <div class="list-group-item match-row" <?= $ev ? 'data-bs-toggle="collapse" data-bs-target="#ev-' . $m['match_id'] . '" role="button" aria-expanded="false"' : '' ?>>
                        <span class="small text-muted" style="width: 4.5rem"><?= $m['kickoff'] ? format_kickoff($m['kickoff']) : '–' ?></span>
                        <span class="small text-muted" style="width: 6.5rem"><?= e(stage_text($m, $selComp['format'])) ?></span>
                        <span class="flex-fill text-end mr-team <?= $w === 'home' ? 'fw-bold' : '' ?>"><?= e(side_name($m, 'home', $all, $labels)) ?><?= team_crest($m['home_name']) ?></span>
                        <span class="score-pill <?= $m['status'] === 'completed' ? '' : 'upcoming' ?>"><?php if ($m['status'] === 'completed'): ?><?= $m['home_score_et'] ?? $m['home_score'] ?><i>–</i><?= $m['away_score_et'] ?? $m['away_score'] ?><?php if ($m['home_pens'] !== null): ?> <small title="Penalty shoot-out">(<?= $m['home_pens'] ?>–<?= $m['away_pens'] ?>)</small><?php endif; ?><?php else: ?>v<?php endif; ?></span>
                        <span class="flex-fill mr-team <?= $w === 'away' ? 'fw-bold' : '' ?>"><?= team_crest($m['away_name']) ?><?= e(side_name($m, 'away', $all, $labels)) ?></span>
                        <span class="small text-muted d-none d-lg-inline" style="width: 11rem"><?= e($m['venue'] ?? '') ?></span>
                        <span class="status-chip st-<?= strtolower(str_replace(' ', '-', $label)) ?>"><?= $label ?></span>
                        <i class="bi bi-chevron-down small text-muted <?= $ev ? '' : 'invisible' ?>"></i>
                    </div>
                    <?php if ($ev): ?>
                        <div class="collapse" id="ev-<?= $m['match_id'] ?>"><div class="px-4 py-2 bg-light border-top small">
                            <ul class="event-list">
                                <?php foreach ($ev as $e): ?>
                                    <li><span class="text-muted"><?= $e['minute'] ?>'</span> <i class="<?= $icons[$e['event_type']] ?>" aria-label="<?= e(str_replace('_', ' ', $e['event_type'])) ?>"></i> <?= e($e['full_name']) ?> <span class="text-muted">(<?= e($e['team_name']) ?><?= $e['event_type'] === 'own_goal' ? ', own goal' : '' ?>)</span></li>
                                <?php endforeach; ?>
                            </ul>
                        </div></div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>
    <p class="small text-muted tour-note">FT = full time, AET = after extra time (score includes extra time), Pens = decided on penalties (shoot-out score in brackets). Select a played match to see its goals and cards.</p>

<?php elseif ($tab === 'standings'):
    /* ---- [E] Standings tab (lk_8001) ---- */
    $standings = group_standings($pdo, $catId, $rules);
    ?>
    <?php if (!$standings): ?>
        <div class="card"><div class="card-body text-muted">The groups have not been drawn yet.</div></div>
    <?php else: ?>
        <?php render_standings($standings, $selComp, $rules); ?>
    <?php endif; ?>

<?php elseif ($tab === 'bracket'):
    /* ---- [F] Knockout Bracket tab (Module 7.0 results) ---- */
    echo '<div class="mgr-bracket pub-bracket">';
    render_bracket($pdo, $selComp, $selCat, $rules, 0, true);   // same look as the admin and manager brackets (home.css [I])
    echo '</div>';

else:
    /* ---- [G] Top Scorers tab (lk_8001): shared ranks, own goals not counted ---- */
    $scorers = top_scorers($pdo, $catId);
    $podium = array_slice($scorers, 0, 3);
    ?>
    <?php if ($podium): ?>
        <div class="podium" id="podium">
            <?php foreach ($podium as $i => $p): ?>
                <div class="podium-card place-<?= $i + 1 ?>">
                    <span class="podium-rank"><?= $p['rank'] === 1 ? '<i class="bi bi-trophy-fill"></i>' : $p['rank'] ?></span>
                    <?= team_crest($p['team_name'], null, 'crest-lg') ?>
                    <span class="podium-name"><?= e($p['full_name']) ?></span>
                    <span class="podium-team"><?= e($p['team_name']) ?></span>
                    <span class="podium-goals"><?= $p['goals'] ?><small><?= $p['goals'] === 1 ? 'goal' : 'goals' ?></small></span>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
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
                <div class="card-header tour-card-head">Top 5 scorers</div>
                <div class="card-body" id="scorer-bars">
                    <?php if ($scorers): render_scorer_bars(array_slice($scorers, 0, 5)); else: ?><span class="text-muted">No goals yet.</span><?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
</div>
<script src="<?= url('assets/js/countdown.js') ?>"></script>
<?php require __DIR__ . '/includes/public_footer.php'; ?>
