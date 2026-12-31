<?php
/**
 * ============================================================================
 *  MODULE 8.0  Standings, Brackets and Public Portal
 *  PROGRAM     lk_8001 Calculate group standings (team manager view)  (DFD 8.1)
 *  SCREEN      Figure 4.18 Group Standings                    USER: Team manager
 * ============================================================================
 *  The group tables (or the league table) of the category of the team chosen
 *  in the top bar, with the manager's own group first and the team's row
 *  marked, where the team stands (points gaps, matches left), the race for
 *  the best third places, the key and tie-break order, and the top scorers.
 *  The tables are worked out by group_standings() in includes/standings.php
 *  each time the page opens; nothing is stored.
 *
 *  Sections in this file (search for the letter, e.g. "[B]"):
 *   [A] Work out the tables and the team's place
 *   [B0] Heading band: team, group and place
 *   [B] Table of the team's group (or the league table), full columns
 *   [C] Other groups, short columns
 *   [D] Under the tables: where the team stands, best third places,
 *       top scorers (two cards per row); the key is a note under the table
 *  Styles: assets/css/console.css, home.css (crests), manager.css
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
 *  [A] Work out the tables and the team's place
 * ---------------------------------------------------------------------------- */
$teamId = (int) $team['team_id'];
$catId = (int) $team['category_id'];
$s = $pdo->prepare('SELECT * FROM competitions WHERE competition_id = ?');
$s->execute([$team['competition_id']]);
$comp = $s->fetch();
$league = $comp['format'] === 'league';
$rules = category_rules($pdo, $catId);
$standings = $comp['format'] !== 'knockout' ? group_standings($pdo, $catId, $rules) : [];
$scorers = top_scorers($pdo, $catId, 5);
$qualifyIds = qualifying_ids($standings, $comp, $rules);
$q = $comp['format'] === 'group_knockout' ? (int) ($rules['qualify_per_group'] ?? 0) : 0;
$b = $comp['format'] === 'group_knockout' ? (int) ($rules['best_thirds'] ?? 0) : 0;
$s = $pdo->prepare('SELECT team_id, logo_path FROM teams WHERE category_id = ?');
$s->execute([$catId]);
$logos = array_column($s->fetchAll(), 'logo_path', 'team_id');

// The team's group goes first; the others follow in group order.
$myGid = null;
$me = null;
foreach ($standings as $gid => $g) {
    foreach ($g['rows'] as $row) {
        if ($row['team_id'] === $teamId) {
            [$myGid, $me] = [$gid, $row];
        }
    }
}
$myGroup = $myGid !== null ? $standings[$myGid] : null;
$others = array_filter($standings, fn ($gid) => $gid !== $myGid, ARRAY_FILTER_USE_KEY);
$groupDone = $myGroup && $myGroup['total'] && $myGroup['played'] === $myGroup['total'];
$allDone = $standings && !array_filter($standings, fn ($g) => !$g['total'] || $g['played'] < $g['total']);

// Matches the team still has in the group stage (or league).
$left = count(array_filter(team_record($pdo, $teamId)['upcoming'], fn ($m) => $m['stage'] === 'group'));

// Place text and the team's situation, for the band and the "Where you stand" card.
$place = null;
if ($me) {
    $rows = array_values($myGroup['rows']);
    $leader = $rows[0];
    $above = $rows[$me['pos'] - 2] ?? null;
    $below = $rows[$me['pos']] ?? null;
    $inQ = in_array($teamId, $qualifyIds, true);
    if ($league) {
        $place = $groupDone ? ($me['pos'] === 1 ? ['Champion', 'is-top'] : ['Final position', '']) : ($me['pos'] === 1 ? ['Top of the table', 'is-top'] : ['League position', '']);
    } elseif ($q) {
        $place = $inQ ? [$allDone ? 'Through to the knockout stage' : 'In a qualifying place', 'is-top'] : [$allDone ? 'Out of the competition' : 'Outside the qualifying places', 'is-out'];
    }
    // Points to the qualifying line: ahead of the first team outside it, or behind the last team inside it.
    $lineGap = null;
    if ($q && !$league) {
        $lineGap = $me['pos'] <= $q ? (isset($rows[$q]) ? ['ahead of ' . ordinal($q + 1) . ' place', $me['pts'] - $rows[$q]['pts']] : null)
                                    : ['behind ' . ordinal($q) . ' place', $rows[$q - 1]['pts'] - $me['pts']];
    }
}
$bestRace = $b && $standings ? rank_place($standings, $q + 1) : [];

$pageTitle = 'Standings';
$active = 'Standings';
$pageCss = ['assets/css/home.css', 'assets/css/manager.css'];
require __DIR__ . '/../includes/header.php';

/** One standings table card ($full: every column). Own team marked; qualifying places shaded, with a line under the last one. */
$table = function (array $g, bool $full) use ($league, $qualifyIds, $teamId, $q, $logos): void { ?>
    <div class="card st-card <?= $full ? 'st-main' : '' ?>" data-group="<?= e($g['name']) ?>">
        <div class="card-header d-flex align-items-center gap-2">
            <span class="me-auto"><?= $league ? 'League table' : 'Group ' . e($g['name']) ?></span>
            <span class="st-played"><?= $g['total'] ? $g['played'] . ' of ' . $g['total'] . ' played' : 'No matches yet' ?></span>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0 st-table <?= $full ? '' : 'st-short' ?>">
                <thead><tr><th class="text-center">#</th><th>Team</th><th class="text-center">P</th>
                    <?php if ($full): ?><th class="text-center d-none d-md-table-cell">W</th><th class="text-center d-none d-md-table-cell">D</th><th class="text-center d-none d-md-table-cell">L</th><th class="text-center d-none d-lg-table-cell">GF</th><th class="text-center d-none d-lg-table-cell">GA</th><?php endif; ?>
                    <th class="text-center">GD</th><th class="text-center">Pts</th><?php if ($full): ?><th class="d-none d-sm-table-cell" title="Last <?= FORM_MATCHES ?> matches, latest on the right">Form</th><?php endif; ?></tr></thead>
                <tbody>
                <?php foreach (array_values($g['rows']) as $i => $r):
                    $cls = trim((in_array($r['team_id'], $qualifyIds, true) ? 'st-q ' : '') . ($league && $r['pos'] === 1 ? 'is-first ' : '') . ($r['team_id'] === $teamId ? 'st-me ' : '') . ($q && !$league && $r['pos'] === $q ? 'st-line' : '')); ?>
                    <tr class="<?= $cls ?>">
                        <td class="text-center"><span class="st-pos"><?= $r['pos'] ?></span></td>
                        <td class="st-team"><?= team_crest($r['team_name'], $logos[$r['team_id']] ?? null) ?><span><?= e($r['team_name']) ?><?= $r['team_id'] === $teamId ? ' <small class="st-you">You</small>' : '' ?><?= $r['so'] !== null ? ' <small class="text-secondary" title="Placed by a penalty shoot-out">(shoot-out ' . $r['so'] . ')</small>' : '' ?></span></td>
                        <td class="text-center"><?= $r['p'] ?></td>
                        <?php if ($full): ?><td class="text-center d-none d-md-table-cell"><?= $r['w'] ?></td><td class="text-center d-none d-md-table-cell"><?= $r['d'] ?></td><td class="text-center d-none d-md-table-cell"><?= $r['l'] ?></td><td class="text-center d-none d-lg-table-cell"><?= $r['gf'] ?></td><td class="text-center d-none d-lg-table-cell"><?= $r['ga'] ?></td><?php endif; ?>
                        <td class="text-center"><?= ($r['gd'] > 0 ? '+' : '') . $r['gd'] ?></td>
                        <td class="text-center"><b class="st-pts"><?= $r['pts'] ?></b></td>
                        <?php if ($full): ?><td class="text-nowrap d-none d-sm-table-cell"><?= form_badges($r['form']) ?></td><?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($g['level']): ?>
            <div class="card-footer bg-white small text-muted"><i class="bi bi-hourglass-split me-1"></i>
                <?= e(implode('; ', array_map(fn ($set) => implode(' and ', array_column($set, 'team_name')), $g['level']))) ?> are level after every tie-break. A penalty shoot-out will decide their places.</div>
        <?php endif; ?>
    </div>
<?php };
?>
<!-- ===== [B0] Heading band: team, group and place ===== -->
<section class="dash-band reg-band">
    <div class="reg-band-main">
        <?= team_crest($team['team_name'], $team['logo_path'] ?? null, 'crest-lg') ?>
        <div>
            <p class="dash-kicker">Standings</p>
            <h1 class="dash-title"><?= e($team['team_name']) ?></h1>
            <p class="dash-sub"><?= e($team['comp_name']) ?> · <?= e($team['cat_name']) ?><?= $myGroup ? ' · ' . ($league ? 'League' : 'Group ' . e($myGroup['name'])) : '' ?></p>
        </div>
    </div>
    <?php if ($me): ?>
        <div class="st-place" id="team-place">
            <div class="st-place-pos"><b><?= $me['pos'] ?></b><sup><?= substr(ordinal($me['pos']), -2) ?></sup></div>
            <div class="st-place-text">
                <span class="nm-kicker"><?= $league ? 'League table' : 'Group ' . e($myGroup['name']) ?> · <?= count($myGroup['rows']) ?> teams</span>
                <strong><?= $me['pts'] ?> <?= $me['pts'] === 1 ? 'point' : 'points' ?></strong>
                <?php if ($place): ?><span class="st-flag <?= $place[1] ?>"><?= e($place[0]) ?></span><?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</section>

<?php if ($comp['format'] === 'knockout'): ?>
    <div class="block-empty"><i class="bi bi-diagram-3 me-2"></i>This competition is knockout only, so there are no tables. See <a href="<?= url('manager/bracket.php') ?>">Knockout Bracket</a>.</div>
<?php elseif (!$standings): ?>
    <div class="block-empty"><i class="bi bi-table me-2"></i><?= $league ? 'The league order has not been drawn yet.' : 'The groups have not been drawn yet.' ?> The tables appear here once the committee draws them.</div>
<?php else: ?>
<!-- ===== [B] Table of the team's group (or the league table) ===== -->
        <section class="mb-4" id="my-group">
            <h2 class="block-title"><?= $myGroup ? ($league ? 'League table' : 'Your group') : 'Tables' ?></h2>
            <?php if ($myGroup): ?>
                <?php $table($myGroup, true); ?>
            <?php else: ?>
                <div class="block-empty mb-3">Your team is not in <?= $league ? 'the league table' : 'a group' ?> yet<?= $team['reg_status'] !== 'approved' ? ' (registration ' . e($team['reg_status']) . ')' : '' ?>.</div>
            <?php endif; ?>
            <?php if ($league): ?>
                <div class="mt-3 st-key"><?php render_league_note($rules, false); ?></div>
            <?php else: ?>
                <?php if ($q && $myGroup): ?><p class="st-legend"><span><i class="st-sw st-sw-q"></i>Qualifying place<?= $b ? ' (incl. best ' . ordinal($q + 1) . ' places now)' : '' ?></span><span><i class="st-sw st-sw-line"></i>Qualifying line</span><span><i class="st-sw st-sw-me"></i>Your team</span></p><?php endif; ?>
                <div class="mt-3 st-key"><?php render_group_note($rules); ?></div>
            <?php endif; ?>
        </section>

        <!-- ===== [C] Other groups ===== -->
        <?php if ($others): ?>
            <section class="mb-4" id="other-groups">
                <h2 class="block-title"><?= $myGroup ? 'Other groups' : 'Groups' ?></h2>
                <div class="row g-3">
                    <?php foreach ($others as $g): ?><div class="<?= count($others) > 2 ? 'col-lg-6 col-xxl-4' : 'col-lg-6' ?>"><?php $table($g, false); ?></div><?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

<!-- ===== [D] Under the tables: where the team stands, best third places, key, top scorers ===== -->
<?php $cardCol = ((int) (bool) $me + (int) (bool) $bestRace + 1) === 3 ? 'col-lg-6 col-xl-4' : 'col-lg-6'; ?>
<div class="row g-4 st-info">
        <?php if ($me): ?>
            <div class="<?= $cardCol ?>"><div class="card h-100" id="where-you-stand">
                <div class="card-header"><?= $groupDone ? 'Final standing' : 'Where you stand' ?></div>
                <ul class="st-gaps">
                    <li><span>Matches left<?= $league ? '' : ' in the group' ?></span><b><?= $left ?></b></li>
                    <li><span><?= $me['pos'] === 1 ? 'Lead over ' . ordinal(2) . ' place' : 'Behind the leader' ?></span>
                        <b><?= $me['pos'] === 1 ? (isset($rows[1]) ? $me['pts'] - $rows[1]['pts'] : 0) : $leader['pts'] - $me['pts'] ?> pts</b></li>
                    <?php if ($above && $me['pos'] > 2 && !($lineGap && $above['pos'] === $q)): ?><li><span>Behind <?= e($above['team_name']) ?> (<?= ordinal($above['pos']) ?>)</span><b><?= $above['pts'] - $me['pts'] ?> pts</b></li><?php endif; ?>
                    <?php if ($below && $me['pos'] > 1 && !($lineGap && $below['pos'] === $q + 1)): ?><li><span>Ahead of <?= e($below['team_name']) ?> (<?= ordinal($below['pos']) ?>)</span><b><?= $me['pts'] - $below['pts'] ?> pts</b></li><?php endif; ?>
                    <?php if ($lineGap): ?><li class="st-gap-line <?= $me['pos'] > $q ? 'is-behind' : '' ?>"><span>Points <?= e($lineGap[0]) ?></span><b><?= $lineGap[1] ?> pts</b></li><?php endif; ?>
                    <?php if ($left): ?><li><span>Most points still possible</span><b><?= $me['pts'] + $left * (int) ($rules['pts_win'] ?? 3) ?> pts</b></li><?php endif; ?>
                </ul>
                <div class="card-footer bg-white small text-muted">Gaps are in points only. Teams level on points are split by the tie-break order.</div>
            </div></div>
        <?php endif; ?>

        <?php if ($bestRace): ?>
            <div class="<?= $cardCol ?>"><div class="card h-100" id="best-thirds">
                <div class="card-header">Best <?= ordinal($q + 1) ?>-placed teams</div>
                <ol class="st-race">
                    <?php foreach ($bestRace as $i => $r): ?>
                        <?php if ($i === $b): ?><li class="st-race-cut"><span>Not through</span></li><?php endif; ?>
                        <li class="<?= $i < $b ? 'is-in' : '' ?> <?= $r['team_id'] === $teamId ? 'st-me' : '' ?>">
                            <span class="st-race-no"><?= $i + 1 ?></span>
                            <?= team_crest($r['team_name'], $logos[$r['team_id']] ?? null) ?>
                            <span class="st-race-name"><?= e($r['team_name']) ?><small>Group <?= e($r['group']) ?></small></span>
                            <span class="st-race-num"><?= ($r['gd'] > 0 ? '+' : '') . $r['gd'] ?></span>
                            <b><?= $r['pts'] ?></b>
                        </li>
                    <?php endforeach; ?>
                </ol>
                <div class="card-footer bg-white small text-muted">The best <?= $b ?> go through. Ranked by points (right), goal difference, then goals scored.</div>
            </div></div>
        <?php endif; ?>

        <div class="<?= $cardCol ?>"><div class="card h-100" id="top-scorers">
            <div class="card-header">Top scorers</div>
            <?php if (!$scorers): ?>
                <div class="card-body text-muted">No goals scored yet.</div>
            <?php else: ?>
                <ul class="fx-scorers">
                    <?php $top = $scorers[0]['goals'];
                    foreach ($scorers as $p): ?>
                        <li class="<?= (int) $p['team_id'] === $teamId ? 'is-ours' : '' ?>">
                            <span class="st-rank"><?= $p['rank'] ?></span>
                            <?= team_crest($p['team_name'], $logos[$p['team_id']] ?? null) ?>
                            <span class="fx-scorer-name"><?= e($p['full_name']) ?><small><?= e($p['team_name']) ?></small><span class="fx-scorer-bar"><i style="width: <?= round($p['goals'] / $top * 100) ?>%"></i></span></span>
                            <b><?= $p['goals'] ?></b>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <div class="card-footer bg-white small text-muted">Own goals are not counted. Your players are marked in gold.</div>
            <?php endif; ?>
        </div></div>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
