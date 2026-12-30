<?php
/**
 * ============================================================================
 *  MODULE 8.0  Standings, Brackets and Public Portal
 *  PROGRAM     lk_8003 Team fixtures and results            (DFD 8.3)
 *  SCREEN      Figure 4.22 Team Fixtures and Results         USER: Team manager
 * ============================================================================
 *  For the team chosen in the top bar: the next scheduled match, every
 *  match of the team (results with W, D or L, then the matches still to
 *  play), the group table (lk_8001), the team's record and its scorers.
 *  The work is done by team_record() in includes/portal.php; who can play
 *  in the next match comes from squad_status() in includes/teams.php.
 *
 *  Sections in this file (search for the letter, e.g. "[B]"):
 *   [A] Find the team and work out its record
 *   [B0] Heading band: team, group and record
 *   [B] Next match scoreboard and who can play
 *   [C] Match list: results with W / D / L, then upcoming (filter, goals and cards)
 *   [D] Under the matches: group table, season so far and team scorers
 *  Styles: assets/css/console.css, home.css (scoreboard, crests), manager.css
 * ============================================================================
 */
require __DIR__ . '/../includes/init.php';
$user = require_login('team_manager');
$team = current_team($pdo, $user);
if (!$team) {
    flash('info', 'Register your team first.');
    redirect('manager/team.php');
}

/* ----------------------------------------------------------------------------
 *  [A] Find the team and work out its record
 * ---------------------------------------------------------------------------- */
$teamId = (int) $team['team_id'];
$catId = (int) $team['category_id'];
$s = $pdo->prepare('SELECT * FROM competitions WHERE competition_id = ?');
$s->execute([$team['competition_id']]);
$comp = $s->fetch();
$rules = category_rules($pdo, $catId);
$rec = team_record($pdo, $teamId);
$r = $rec['record'];
$myGroup = null;
foreach ($comp['format'] !== 'knockout' ? group_standings($pdo, $catId, $rules) : [] as $gid => $g) {
    if (in_array($teamId, array_column($g['rows'], 'team_id'), true)) {
        $myGroup = [$gid => $g];
    }
}
$groupText = $myGroup ? ($comp['format'] === 'league' ? 'League' : 'Group ' . reset($myGroup)['name']) : '';
$next = $rec['next'];
$last = end($rec['matches']) ?: null;
$approved = $team['reg_status'] === 'approved';

// Who can play in the next match, and the team's scorers (same logic as Squad Status, lk_4004).
$squad = $approved ? squad_status($pdo, $team) : ['players' => [], 'limit' => 0];
$count = array_count_values(array_column($squad['players'], 'state')) + ['Eligible' => 0, 'Suspended' => 0, 'At risk' => 0];
$scorers = array_values(array_filter($squad['players'], fn ($p) => (int) $p['goals'] > 0));
usort($scorers, fn ($a, $b) => [(int) $b['goals'], $a['full_name']] <=> [(int) $a['goals'], $b['full_name']]);
$cleanSheets = count(array_filter($rec['matches'], fn ($m) => $m['against'] === 0));

// Match list filter: all, results or upcoming (?show=).
$show = in_array($_GET['show'] ?? '', ['results', 'upcoming'], true) ? $_GET['show'] : 'all';
$list = array_merge($show === 'upcoming' ? [] : $rec['matches'], $show === 'results' ? [] : $rec['upcoming']);
$events = $approved ? category_events($pdo, $catId) : [];
$evIcons = ['goal' => 'ev-ball', 'own_goal' => 'ev-ball ev-og', 'yellow' => 'yc on', 'red' => 'rc'];

$pageTitle = 'Fixtures & Results';
$active = 'Fixtures & Results';
$pageCss = ['assets/css/home.css', 'assets/css/manager.css'];
require __DIR__ . '/../includes/header.php';
?>
<!-- ===== [B0] Heading band: team, group and record ===== -->
<section class="dash-band reg-band">
    <div class="reg-band-main">
        <?= team_crest($team['team_name'], $team['logo_path'] ?? null, 'crest-lg') ?>
        <div>
            <p class="dash-kicker">Fixtures &amp; results</p>
            <h1 class="dash-title"><?= e($team['team_name']) ?></h1>
            <p class="dash-sub"><?= e($team['comp_name']) ?> · <?= e($team['cat_name']) ?><?= $groupText ? ' · ' . e($groupText) : '' ?></p>
        </div>
    </div>
    <?php if ($approved): ?>
        <div class="fx-record" aria-label="Team record">
            <div class="fx-record-row">
                <?php foreach (['p' => 'Played', 'w' => 'Won', 'd' => 'Drawn', 'l' => 'Lost'] as $k => $label): ?>
                    <span class="fr-<?= $k ?>" data-key="<?= $k ?>"><b><?= $r[$k] ?></b><?= $label ?></span>
                <?php endforeach; ?>
            </div>
            <div class="fx-record-form">
                <span>Form</span>
                <?= form_badges(array_map(fn ($m) => ['r' => $m['outcome'], 'score' => $m['for'] . '–' . $m['against'], 'opp' => $m['opponent'], 'date' => $m['slot_date']], array_slice($rec['matches'], -5))) ?>
            </div>
        </div>
    <?php endif; ?>
</section>
<?php if (!$approved): ?>
    <div class="alert alert-info reg-note"><i class="bi bi-info-circle"></i><div>Fixtures and results are shown once the committee approves the team. Current status: <?= status_badge($team['reg_status']) ?></div></div>
<?php else: ?>
        <!-- ===== [B] Next match scoreboard and who can play ===== -->
        <section class="mb-4" id="next-match">
            <?php if ($next): ?>
                <h2 class="block-title">Next match</h2>
                <?php render_scoreboard($next, stage_text($next, $comp['format']), 'Match ' . $next['match_no'] . ' · ' . ($next['side'] === 'home' ? 'Home' : 'Away'), null, null, '', 'fx-scoreboard'); ?>
                <a class="fx-squad" href="<?= url('manager/squad.php') ?>">
                    <span class="fx-squad-title"><i class="bi bi-person-check"></i>Your squad for this match</span>
                    <span class="sq-state st-eligible"><i class="bi bi-check-circle-fill"></i><?= $count['Eligible'] ?> eligible</span>
                    <?php if ($count['Suspended']): ?><span class="sq-state st-suspended"><i class="bi bi-slash-circle-fill"></i><?= $count['Suspended'] ?> suspended</span><?php endif; ?>
                    <?php if ($count['At risk']): ?><span class="sq-state st-at-risk"><i class="bi bi-exclamation-triangle-fill"></i><?= $count['At risk'] ?> at risk</span><?php endif; ?>
                    <span class="fx-squad-link">Squad status <i class="bi bi-arrow-right"></i></span>
                </a>
            <?php elseif ($last && !$rec['upcoming']): ?>
                <h2 class="block-title"><?= $last['stage'] === 'final' ? 'The final' : 'Last match' ?></h2>
                <?php render_scoreboard($last, stage_text($last, $comp['format']), 'Match ' . $last['match_no'], null, null, '', 'fx-scoreboard'); ?>
            <?php else: ?>
                <h2 class="block-title">Next match</h2>
                <div class="block-empty"><i class="bi bi-calendar2-week me-2"></i><?= $rec['upcoming'] ? 'The team\'s next match is postponed. The committee will announce the new date.' : 'No fixtures for this team yet. They appear here once the committee publishes them.' ?></div>
            <?php endif; ?>
        </section>

        <!-- ===== [C] Match list: results with W / D / L, then upcoming ===== -->
        <section id="team-matches">
            <div class="fx-list-head">
                <h2 class="block-title mb-0">All matches</h2>
                <nav class="sq-seg" aria-label="Show">
                    <?php foreach (['all' => ['All', count($rec['matches']) + count($rec['upcoming'])], 'results' => ['Results', count($rec['matches'])], 'upcoming' => ['Upcoming', count($rec['upcoming'])]] as $k => [$label, $n]): ?>
                        <a href="?show=<?= $k ?>#team-matches" class="<?= $show === $k ? 'active' : '' ?>"><?= $label ?> <span><?= $n ?></span></a>
                    <?php endforeach; ?>
                </nav>
            </div>
            <?php if (!$list): ?>
                <div class="block-empty text-center py-4"><i class="bi bi-calendar3 d-block fs-2 mb-2"></i><?= $show === 'results' ? 'No results yet.' : ($show === 'upcoming' ? 'No matches left to play.' : 'No fixtures for this team yet.') ?></div>
            <?php endif; ?>
            <div class="fx-list" id="team-results">
                <?php $shownUpcoming = false;
                foreach ($list as $m):
                    $done = $m['status'] === 'completed';
                    $ev = $done ? ($events[$m['match_id']] ?? []) : [];
                    $other = $m['side'] === 'home' ? 'away' : 'home';
                    [$h, $a] = $done ? final_score($m) : [null, null];
                    $pens = $done && $m['home_pens'] !== null ? ($m[$m['side'] . '_pens'] > $m[$other . '_pens'] ? 'Won ' : 'Lost ') . $m[$m['side'] . '_pens'] . '–' . $m[$other . '_pens'] . ' on penalties' : '';
                    $state = $done ? 'res-' . strtolower($m['outcome']) : ($m['status'] === 'postponed' ? 'is-postponed' : 'is-upcoming');
                    if (!$done && !$shownUpcoming && $show === 'all' && $rec['matches']): $shownUpcoming = true; ?>
                        <div class="fx-divider"><span>Still to play</span></div>
                    <?php endif; ?>
                    <article class="fx-match <?= $state ?>" data-match="<?= $m['match_no'] ?>">
                        <div class="fx-date">
                            <?php if ($m['slot_date']): ?>
                                <span><?= date('D', strtotime($m['slot_date'])) ?></span><b><?= date('d', strtotime($m['slot_date'])) ?></b><span><?= date('M', strtotime($m['slot_date'])) ?></span>
                            <?php else: ?>
                                <i class="bi bi-question-lg"></i><span>TBC</span>
                            <?php endif; ?>
                        </div>
                        <div class="fx-body">
                            <div class="fx-meta">
                                <span class="fx-stage"><?= e(stage_text($m, $comp['format'])) ?></span>
                                <span>Match <?= $m['match_no'] ?></span>
                                <span><i class="bi bi-clock"></i><?= e(format_kickoff($m['kickoff'])) ?></span>
                                <span class="fx-venue"><i class="bi bi-geo-alt"></i><?= e($m['venue'] ?? 'Venue to be confirmed') ?></span>
                            </div>
                            <div class="fx-teams">
                                <span class="fx-team fx-home <?= $m['side'] === 'home' ? 'is-us' : '' ?>"><span class="fx-name"><?= e($m['home_name'] ?? 'To be decided') ?></span><?= team_crest($m['home_name'], $m['home_logo']) ?></span>
                                <?php if ($done): ?>
                                    <span class="fx-score"><?= $h ?><i>–</i><?= $a ?></span>
                                <?php else: ?>
                                    <span class="fx-score fx-vs">v</span>
                                <?php endif; ?>
                                <span class="fx-team fx-away <?= $m['side'] === 'away' ? 'is-us' : '' ?>"><?= team_crest($m['away_name'], $m['away_logo']) ?><span class="fx-name"><?= e($m['away_name'] ?? 'To be decided') ?></span></span>
                            </div>
                            <?php if ($done && ($m['home_score_et'] !== null || $pens)): ?>
                                <div class="fx-extra"><?= $m['home_score_et'] !== null ? 'After extra time' : '' ?><?= $m['home_score_et'] !== null && $pens ? ' · ' : '' ?><?= e($pens) ?></div>
                            <?php elseif ($m['status'] === 'postponed'): ?>
                                <div class="fx-extra fx-postponed"><i class="bi bi-exclamation-circle me-1"></i>Postponed<?= $m['postpone_reason'] ? ': ' . e($m['postpone_reason']) : '' ?>. New date to be announced.</div>
                            <?php endif; ?>
                        </div>
                        <div class="fx-side">
                            <?php if ($done): ?>
                                <span class="fx-outcome" title="<?= ['W' => 'Win', 'D' => 'Draw', 'L' => 'Loss'][$m['outcome']] . ($pens ? ' (' . lcfirst($pens) . ')' : '') ?>"><?= $m['outcome'] ?></span>
                            <?php elseif ($m['status'] === 'postponed'): ?>
                                <span class="fx-chip fx-chip-postponed">Postponed</span>
                            <?php else: ?>
                                <span class="fx-chip"><?= $next && $m['match_id'] === $next['match_id'] ? 'Next' : 'Upcoming' ?></span>
                            <?php endif; ?>
                            <?php if ($ev): ?>
                                <button class="fx-toggle collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#ev-<?= $m['match_id'] ?>" aria-expanded="false" aria-controls="ev-<?= $m['match_id'] ?>">
                                    <span class="visually-hidden">Goals and cards</span><i class="bi bi-chevron-down"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                        <?php if ($ev): ?>
                            <div class="collapse fx-events" id="ev-<?= $m['match_id'] ?>">
                                <div class="fx-events-grid">
                                    <?php foreach (['home', 'away'] as $sd): $teamEv = array_filter($ev, fn ($e) => (int) $e['team_id'] === (int) $m[$sd . '_team_id']); ?>
                                        <ul class="fx-ev fx-ev-<?= $sd ?>">
                                            <?php if (!$teamEv): ?><li class="text-secondary">No goals or cards</li><?php endif; ?>
                                            <?php foreach ($teamEv as $e): ?>
                                                <li><span class="fx-min"><?= $e['minute'] ?>'</span><i class="<?= $evIcons[$e['event_type']] ?>" aria-label="<?= e(str_replace('_', ' ', $e['event_type'])) ?>"></i><?= e($e['full_name']) ?><?= $e['event_type'] === 'own_goal' ? ' <small class="text-secondary">(own goal)</small>' : '' ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
            <p class="small text-muted mt-2 mb-0">W = win, D = draw, L = loss for your team. Scores include extra time; a knockout draw is settled by the penalty shoot-out shown under the score. Open a played match (<i class="bi bi-chevron-down"></i>) to see its goals and cards.</p>
        </section>

    <!-- ===== [D] Under the matches: group table, season so far and team scorers ===== -->
    <?php $col = $myGroup ? 'col-lg-6 col-xl-4' : 'col-lg-6'; ?>
    <div class="row g-4 mt-1 fx-info">
        <?php if ($myGroup): ?>
            <div class="<?= $col ?>"><?php render_group_tables($myGroup, $comp, $rules, $teamId, true); ?></div>
        <?php endif; ?>
        <div class="<?= $col ?>"><div class="card h-100" id="team-record">
            <div class="card-header">Season so far</div>
            <div class="card-body">
                <?php if (!$r['p']): ?>
                    <p class="text-muted mb-0">The team has not played a match yet.</p>
                <?php else: ?>
                    <div class="wdl-bar" role="img" aria-label="<?= $r['w'] ?> won, <?= $r['d'] ?> drawn, <?= $r['l'] ?> lost">
                        <?php foreach (['w', 'd', 'l'] as $k): if ($r[$k]): ?><i class="wdl-<?= $k ?>" style="flex: <?= $r[$k] ?>"><?= $r[$k] ?></i><?php endif; endforeach; ?>
                    </div>
                    <div class="wdl-key"><span><i class="wdl-w"></i>Won</span><span><i class="wdl-d"></i>Drawn</span><span><i class="wdl-l"></i>Lost</span></div>
                    <div class="fx-stats">
                        <div><b class="stat" data-key="gf"><?= $r['gf'] ?></b><span>Goals for</span></div>
                        <div><b class="stat" data-key="ga"><?= $r['ga'] ?></b><span>Goals against</span></div>
                        <div><b><?= $r['gf'] - $r['ga'] > 0 ? '+' : '' ?><?= $r['gf'] - $r['ga'] ?></b><span>Goal difference</span></div>
                        <div><b><?= $cleanSheets ?></b><span>Clean sheets</span></div>
                    </div>
                <?php endif; ?>
            </div>
        </div></div>
        <div class="<?= $col ?>"><div class="card h-100" id="team-scorers">
            <div class="card-header d-flex align-items-center"><span class="me-auto">Team scorers</span><a class="small" href="<?= url('manager/squad.php') ?>">Squad status</a></div>
            <?php if (!$scorers): ?>
                <div class="card-body text-muted">No goals scored yet.</div>
            <?php else: ?>
                <ul class="fx-scorers">
                    <?php $top = (int) $scorers[0]['goals'];
                    foreach (array_slice($scorers, 0, 5) as $p): ?>
                        <li>
                            <span class="jersey-no"><?= $p['jersey_no'] ?></span>
                            <span class="fx-scorer-name"><?= e($p['full_name']) ?><span class="fx-scorer-bar"><i style="width: <?= round((int) $p['goals'] / $top * 100) ?>%"></i></span></span>
                            <b><?= (int) $p['goals'] ?></b>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <?php if (count($scorers) > 5): ?><div class="card-footer bg-white small text-muted">and <?= count($scorers) - 5 ?> more. Own goals are not counted.</div><?php endif; ?>
            <?php endif; ?>
        </div></div>
    </div>
<script src="<?= url('assets/js/countdown.js') ?>"></script>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
