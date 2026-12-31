<?php
/**
 * ============================================================================
 *  MODULE 8.0  Standings, Brackets and Public Portal
 *  PROGRAM     lk_8001 Calculate group standings             (DFD 8.1)
 *  SCREEN      Figure 4.18 Group Standings (administrator view) USER: Administrator
 * ============================================================================
 *  Group tables of the category chosen in the top bar, worked out from the
 *  completed matches every time the page opens (group_standings() in
 *  includes/standings.php), with the top scorers. The public sees the same
 *  tables on the tournament page.
 *
 *  Sections in this file (search for the letter, e.g. "[B]"):
 *   [A] Work out the tables, qualifying places and the top scorers
 *   [B0] Heading band (matches played, teams through or league leader)
 *   [B] Tables full width (qualifying places shaded, line, form), legend, key note
 *   [C] Under the tables: best third places and top scorers with bars
 * ============================================================================
 */
require __DIR__ . '/../includes/init.php';
require_login('admin');
handle_context_switch($pdo);
$comp = current_competition($pdo);
$cat = current_category($pdo);

/* ----------------------------------------------------------------------------
 *  [A] Work out the tables and the top scorers
 * ---------------------------------------------------------------------------- */
$standings = $scorers = $catList = $logos = $qualifyIds = $bestRace = [];
$rules = null;
if ($comp && $cat) {
    $catId = (int) $cat['category_id'];
    $rules = category_rules($pdo, $catId);
    $standings = $comp['format'] !== 'knockout' ? group_standings($pdo, $catId, $rules) : [];
    $scorers = top_scorers($pdo, $catId, 10);
    $qualifyIds = qualifying_ids($standings, $comp, $rules);
    $s = $pdo->prepare('SELECT team_id, logo_path FROM teams WHERE category_id = ?');
    $s->execute([$catId]);
    $logos = array_column($s->fetchAll(), 'logo_path', 'team_id');
}
$league = ($comp['format'] ?? '') === 'league';
$q = ($comp['format'] ?? '') === 'group_knockout' ? (int) ($rules['qualify_per_group'] ?? 0) : 0;
$b = ($comp['format'] ?? '') === 'group_knockout' ? (int) ($rules['best_thirds'] ?? 0) : 0;
$bestRace = $b && $standings ? rank_place($standings, $q + 1) : [];
$played = array_sum(array_column($standings, 'played'));
$total = array_sum(array_column($standings, 'total'));
$allDone = $standings && $total && $played === $total;
if ($comp) {
    $s = $pdo->prepare('SELECT category_id, name FROM categories WHERE competition_id = ? ORDER BY name');
    $s->execute([$comp['competition_id']]);
    $catList = $s->fetchAll();
}

$pageTitle = 'Standings';
$active = 'Standings';
$crumb = 'Matches / Standings';
$pageCss = ['assets/css/home.css', 'assets/css/manager.css', 'assets/css/admin.css'];
require __DIR__ . '/../includes/header.php';

/** One full standings table card: qualifying places shaded, a line under the last one, form badges. */
$table = function (array $g) use ($league, $qualifyIds, $q, $logos): void { ?>
    <div class="card st-card st-main mb-3" data-group="<?= e($g['name']) ?>">
        <div class="card-header d-flex align-items-center gap-2">
            <span class="me-auto"><?= $league ? 'League table' : 'Group ' . e($g['name']) ?></span>
            <span class="st-played"><?= $g['total'] ? ($g['played'] === $g['total'] ? 'Finished · ' : '') . $g['played'] . ' of ' . $g['total'] . ' played' : 'No matches yet' ?></span>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0 st-table">
                <thead><tr><th class="text-center">#</th><th>Team</th><th class="text-center">P</th>
                    <th class="text-center d-none d-md-table-cell">W</th><th class="text-center d-none d-md-table-cell">D</th><th class="text-center d-none d-md-table-cell">L</th><th class="text-center d-none d-lg-table-cell">GF</th><th class="text-center d-none d-lg-table-cell">GA</th>
                    <th class="text-center">GD</th><th class="text-center">Pts</th><th class="d-none d-sm-table-cell" title="Last <?= FORM_MATCHES ?> matches, latest on the right">Form</th></tr></thead>
                <tbody>
                <?php foreach (array_values($g['rows']) as $r):
                    $cls = trim((in_array($r['team_id'], $qualifyIds, true) ? 'st-q ' : '') . ($league && $r['pos'] === 1 ? 'is-first ' : '') . ($q && !$league && $r['pos'] === $q ? 'st-line' : '')); ?>
                    <tr class="<?= $cls ?>">
                        <td class="text-center"><span class="st-pos"><?= $r['pos'] ?></span></td>
                        <td class="st-team"><?= team_crest($r['team_name'], $logos[$r['team_id']] ?? null) ?><span><?= e($r['team_name']) ?><?= $r['so'] !== null ? ' <small class="text-secondary" title="Placed by a penalty shoot-out">(shoot-out ' . $r['so'] . ')</small>' : '' ?></span></td>
                        <td class="text-center"><?= $r['p'] ?></td>
                        <td class="text-center d-none d-md-table-cell"><?= $r['w'] ?></td><td class="text-center d-none d-md-table-cell"><?= $r['d'] ?></td><td class="text-center d-none d-md-table-cell"><?= $r['l'] ?></td><td class="text-center d-none d-lg-table-cell"><?= $r['gf'] ?></td><td class="text-center d-none d-lg-table-cell"><?= $r['ga'] ?></td>
                        <td class="text-center"><?= ($r['gd'] > 0 ? '+' : '') . $r['gd'] ?></td>
                        <td class="text-center"><b class="st-pts"><?= $r['pts'] ?></b></td>
                        <td class="text-nowrap d-none d-sm-table-cell"><?= form_badges($r['form']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($g['level']): ?>
            <div class="card-footer bg-white small text-muted"><i class="bi bi-hourglass-split me-1"></i>
                <?= e(implode('; ', array_map(fn ($set) => implode(' and ', array_column($set, 'team_name')), $g['level']))) ?> are level after every tie-break. A penalty shoot-out decides their places (Knockout Progression).</div>
        <?php endif; ?>
    </div>
<?php };
?>
<!-- ===== [B0] Heading band and category switch ===== -->
<section class="dash-band reg-band">
    <div class="reg-band-main">
        <span class="crest crest-lg crest-new rules-crest" aria-hidden="true"><?= $cat ? e($cat['name']) : '<i class="bi bi-table"></i>' ?></span>
        <div>
            <p class="dash-kicker">Matches · Standings</p>
            <h1 class="dash-title"><?= $comp ? e($comp['name']) : 'Standings' ?></h1>
            <p class="dash-sub">Worked out from the results and the competition rules each time the page opens.</p>
        </div>
    </div>
    <?php if ($standings): $lead = array_values(array_values($standings)[0]['rows'])[0] ?? null; ?>
        <div class="adm-progress">
            <span class="nm-kicker"><?= $league ? 'League matches' : 'Group matches' ?></span>
            <div class="adm-progress-num"><b><?= $played ?></b><span>of <?= $total ?> played</span></div>
            <div class="sm-bar"><i style="width: <?= $total ? round($played / $total * 100) : 0 ?>%"></i></div>
            <small><?= $league ? ($lead ? ($allDone ? '<i class="bi bi-trophy-fill text-warning me-1"></i>Champions: ' : 'Top: ') . e($lead['team_name']) . ', ' . $lead['pts'] . ' pts' : '')
                : ($allDone ? 'Group stage finished · ' . count($qualifyIds) . ' teams through' : count($qualifyIds) . ' teams in qualifying places now') ?></small>
        </div>
    <?php endif; ?>
</section>
<?php if (!$comp): need_setup('competition'); elseif (!$cat): need_setup('category'); else: ?>
<div class="fx-list-head">
    <h2 class="block-title"><?= $league ? 'League table' : 'Group tables' ?> · <?= e($cat['name']) ?></h2>
    <a class="btn btn-sm btn-outline-secondary st-public" target="_blank" href="<?= url('tournament.php?cat=' . $cat['category_id'] . '&tab=standings') ?>"><i class="bi bi-box-arrow-up-right"></i> Public page</a>
    <?php if (count($catList) > 1): ?>
        <nav class="sq-seg" aria-label="Category">
            <?php foreach ($catList as $k): ?>
                <a class="<?= (int) $k['category_id'] === (int) $cat['category_id'] ? 'active' : '' ?>" href="?ctx_cat=<?= $k['category_id'] ?>"><?= e($k['name']) ?></a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>
</div>

<!-- ===== [B] Tables (full width), legend and the key as one note ===== -->
<?php if ($comp['format'] === 'knockout'): ?>
    <p class="rules-info mb-4"><i class="bi bi-diagram-3"></i><span>This competition is knockout only, so it has no tables. See <a href="<?= url('admin/knockout.php') ?>">Knockout Progression</a>.</span></p>
<?php elseif (!$standings): ?>
    <p class="rules-info mb-4"><i class="bi bi-info-circle"></i><span>The <?= $league ? 'league order' : 'groups' ?> of <?= e($cat['name']) ?> <?= $league ? 'has' : 'have' ?> not been drawn yet. <a href="<?= url('admin/groups.php') ?>">Go to Groups</a>.</span></p>
<?php else: ?>
    <?php foreach ($standings as $g) { $table($g); } ?>
    <?php if ($league): ?>
        <div class="st-key mb-4"><?php render_league_note($rules); ?></div>
    <?php else: ?>
        <?php if ($q): ?><p class="st-legend"><span><i class="st-sw st-sw-q"></i>Qualifying place<?= $b ? ' (incl. best ' . ordinal($q + 1) . ' places now)' : '' ?></span><span><i class="st-sw st-sw-line"></i>Qualifying line</span></p><?php endif; ?>
        <div class="st-key mb-4"><?php render_group_note($rules); ?></div>
    <?php endif; ?>
<?php endif; ?>

<!-- ===== [C] Under the tables: best third places and the top scorers ===== -->
<div class="row g-4 st-info align-items-start">
    <?php if ($bestRace): ?>
        <div class="col-12"><div class="card" id="best-thirds">
            <div class="card-header">Best <?= ordinal($q + 1) ?>-placed teams</div>
            <ol class="st-race">
                <?php foreach ($bestRace as $i => $r): ?>
                    <?php if ($i === $b): ?><li class="st-race-cut"><span>Not through</span></li><?php endif; ?>
                    <li class="<?= $i < $b ? 'is-in' : '' ?>">
                        <span class="st-race-no"><?= $i + 1 ?></span>
                        <?= team_crest($r['team_name'], $logos[$r['team_id']] ?? null) ?>
                        <span class="st-race-name"><?= e($r['team_name']) ?><small>Group <?= e($r['group']) ?></small></span>
                        <span class="st-race-num"><?= ($r['gd'] > 0 ? '+' : '') . $r['gd'] ?></span>
                        <span class="st-race-num"><?= $r['gf'] ?></span>
                        <b><?= $r['pts'] ?></b>
                    </li>
                <?php endforeach; ?>
            </ol>
            <div class="card-footer bg-white small text-muted">The best <?= $b ?> go through. Columns: goal difference, goals scored, points.</div>
        </div></div>
    <?php endif; ?>
    <div class="col-12"><div class="card" id="scorers-table">
        <div class="card-header">Top scorers</div>
        <?php if (!$scorers): ?>
            <div class="card-body text-muted">No goals recorded yet.</div>
        <?php else: ?>
            <ul class="fx-scorers adm-scorers is-wide">
                <?php $top = $scorers[0]['goals'];
                foreach ($scorers as $p): ?>
                    <li class="<?= $p['rank'] === 1 ? 'is-ours' : '' ?>">
                        <span class="st-rank"><?= $p['rank'] === 1 ? '<i class="bi bi-trophy-fill text-warning" title="Top scorer"></i>' : $p['rank'] ?></span>
                        <?= team_crest($p['team_name'], $logos[$p['team_id']] ?? null) ?>
                        <span class="fx-scorer-name"><span><small class="me-1">No. <?= $p['jersey_no'] ?></small><?= e($p['full_name']) ?></span><small><?= e($p['team_name']) ?> · <?= (int) $p['matches'] ?> match<?= $p['matches'] == 1 ? '' : 'es' ?></small><span class="fx-scorer-bar"><i style="width: <?= round($p['goals'] / $top * 100) ?>%"></i></span></span>
                        <b><?= $p['goals'] ?></b>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="card-footer bg-white small text-muted">Top 10. Players level on goals share a rank; own goals are not counted.</div>
        <?php endif; ?>
    </div></div>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
