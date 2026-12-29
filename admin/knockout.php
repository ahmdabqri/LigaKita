<?php
/**
 * ============================================================================
 *  MODULE 7.0  Knockout Progression
 *  PROGRAM     lk_7001 Determine qualifiers and knockout draw   (DFD 7.1, 7.2)
 *              lk_7002 Advance match winner (bracket view)       (DFD 7.3)
 *  SCREEN      Figure 4.24 Qualified Teams and Knockout Draw,
 *              Figure 4.19 Knockout bracket                      USER: Administrator
 * ============================================================================
 *  For the category chosen in the top bar:
 *   - Group stage + knockout: shows the group winners and runners-up and the
 *     ranking of the third-placed teams, worked out from the group tables, and
 *     the first-round pairings they give.
 *   - Knockout format: draws the approved teams into the bracket at random.
 *  CONFIRM AND PUBLISH saves the teams into the knockout matches. After that,
 *  each knockout result recorded in Match Results moves the winner on
 *  (lk_7002, called from includes/results.php), as the bracket below shows.
 *  The shared logic is in includes/knockout.php and includes/standings.php.
 *
 *  Sections in this file (search for the letter, e.g. "[C]"):
 *   [A] Load the draw; buttons REGENERATE, CONFIRM AND PUBLISH, CLEAR DRAW,
 *       SAVE SHOOT-OUT (teams still level after every tie-break)
 *   [B] Group winners and runners-up / ranking of third-placed teams
 *   [B2] Penalty shoot-out between teams still level
 *   [C] First-round pairings with the buttons
 *   [D] Bracket with the results and the champion
 * ============================================================================
 */
require __DIR__ . '/../includes/init.php';
require_login('admin');
handle_context_switch($pdo);
$comp = current_competition($pdo);
$cat = current_category($pdo);

/* ----------------------------------------------------------------------------
 *  [A] Load the draw; buttons REGENERATE, CONFIRM AND PUBLISH, CLEAR DRAW, SAVE SHOOT-OUT
 * ---------------------------------------------------------------------------- */
$draw = null;
if ($comp && $cat && $comp['format'] !== 'league') {
    $catId = (int) $cat['category_id'];
    $rules = category_rules($pdo, $catId);
    // The draw shown is kept in the session until it is published, so REGENERATE can change it.
    $_SESSION['ko_variant'][$catId] ??= $comp['format'] === 'knockout' ? random_int(1, 999999) : 0;

    if (is_post()) {
        check_csrf();
        $action = $_POST['action'] ?? '';
        try {
            if ($action === 'regenerate') {
                // ---- [A1] REGENERATE: another valid pairing (or a new random draw) ----
                $_SESSION['ko_variant'][$catId] = $comp['format'] === 'knockout' ? random_int(1, 999999) : $_SESSION['ko_variant'][$catId] + 1;
                flash('info', $comp['format'] === 'knockout' ? 'The teams were drawn again.' : 'Another valid pairing is shown.');
            } elseif ($action === 'publish') {
                // ---- [A2] CONFIRM AND PUBLISH: save the teams into the knockout matches ----
                $d = ko_draw($pdo, $comp, $cat, $rules, $_SESSION['ko_variant'][$catId]);
                if (!$d['ready'] || $d['published']) {
                    throw new RuntimeException($d['published'] ? 'The draw has already been published.' : (string) $d['why']);
                }
                publish_draw($pdo, $d['places']);
                flash('success', 'The knockout draw was published. The teams now appear in the fixtures, and each winner moves on when its result is recorded.');
            } elseif ($action === 'shootout') {
                // ---- [A4] SAVE SHOOT-OUT: separates teams still level after every tie-break ----
                $d = ko_draw($pdo, $comp, $cat, $rules, $_SESSION['ko_variant'][$catId]);
                $gid = (int) ($_POST['group_id'] ?? 0);
                $set = array_values(array_filter($d['level'], fn ($l) => $l['group_id'] === $gid))[0] ?? null;
                if ($d['published'] || !$set) {
                    throw new RuntimeException('There is no shoot-out to enter for this group.');
                }
                $goals = [];
                foreach ($set['teams'] as $t) {
                    $v = filter_var($_POST['so'][$t['team_id']] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 99]]);
                    if ($v === false) {
                        throw new RuntimeException('Enter the shoot-out goals of every team in Group ' . $set['group'] . ', 0 to 99.');
                    }
                    $goals[$t['team_id']] = $v;
                }
                if (count(array_unique($goals)) < count($goals)) {
                    throw new RuntimeException('The shoot-out must have a winner: two teams cannot have the same number of goals.');
                }
                save_shootout($pdo, $gid, $goals);
                arsort($goals);
                $names = array_column($set['teams'], 'team_name', 'team_id');
                flash('success', 'Shoot-out saved for Group ' . $set['group'] . ': ' . implode(', ', array_map(fn ($t, $n) => $names[$t] . ' ' . $n, array_keys($goals), $goals))
                               . '. ' . $names[array_key_first($goals)] . ' takes the higher place.');
            } elseif ($action === 'clear') {
                // ---- [A3] CLEAR DRAW: only before any knockout result ----
                clear_draw($pdo, $catId);
                flash('success', 'The draw was cleared. The group results can be changed again.');
            }
        } catch (RuntimeException $ex) {
            flash('danger', $ex->getMessage());
        }
        redirect('admin/knockout.php');
    }
    $draw = ko_draw($pdo, $comp, $cat, $rules, $_SESSION['ko_variant'][$catId]);

    // Results of the knockout matches, for the pairings and the bracket.
    $s = $pdo->prepare('SELECT r.* FROM match_results r JOIN matches m ON m.match_id = r.match_id WHERE m.category_id = ?');
    $s->execute([$catId]);
    $results = array_column($s->fetchAll(), null, 'match_id');
    $labels = ko_published_labels($pdo, $comp, $cat, $rules, $draw['all']);
    $placeOf = [];   // [match_id][side] => place from the draw
    foreach ($draw['places'] as $p) {
        $placeOf[$p['match_id']][$p['side']] = $p;
    }
    $koPlayed = count(array_filter($draw['all'], fn ($m) => $m['stage'] !== 'group' && $m['status'] === 'completed'));
}

/** Short name of a place for the pairings table: A1, B2, 3rd ... */
function place_short(string $label): string
{
    if (preg_match('/^(Winner|Runner-up|(\d+)(?:st|nd|rd|th) place) Group (\S+)$/', $label, $m)) {
        return $m[3] . ($m[1] === 'Winner' ? 1 : ($m[1] === 'Runner-up' ? 2 : $m[2]));
    }
    return preg_match('/^Best (.*) #\d+$/', $label, $m) ? ($m[1] === 'runner-up' ? 'best 2nd' : str_replace(' place', '', $m[1])) : $label;
}

$pageTitle = 'Knockout Progression';
$active = 'Knockout Progression';
$crumb = 'Matches / Knockout Progression';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <h1>Qualified Teams and Knockout Draw</h1>
    <p><?= $comp && $comp['format'] === 'knockout' ? 'The approved teams are drawn into the bracket at random.' : 'Worked out from the group tables using the competition rules.' ?></p>
</div>
<?php if (!$comp): need_setup('competition'); elseif (!$cat): need_setup('category'); elseif ($comp['format'] === 'league'): ?>
    <div class="card"><div class="card-body text-muted">This competition is a league (round robin), so it has no knockout stage.</div></div>
<?php elseif (!$draw['places']): ?>
    <div class="card"><div class="card-body text-muted"><?= e($draw['why']) ?>
        <a href="<?= url('admin/fixtures.php') ?>">Go to Fixtures &amp; Brackets</a>.</div></div>
<?php else:
    $byId = array_column($draw['all'], null, 'match_id');
    $firstPlace = array_values(array_filter($draw['places'], fn ($p) => !$p['bye']))[0] ?? $draw['places'][0];
    $firstStage = STAGE_NAMES[$byId[$firstPlace['match_id']]['stage']];   // name of the first knockout round
    ?>
    <?php if ($draw['why'] && !$draw['published']): ?>
        <div class="alert alert-info"><i class="bi bi-info-circle me-1"></i><?= e($draw['why']) ?></div>
    <?php endif; ?>

    <?php if ($comp['format'] === 'group_knockout'):
        $q = (int) $rules['qualify_per_group'];
        $b = (int) $rules['best_thirds'];
        $nextPlace = $q === 1 ? 'runner-up' : ordinal($q + 1) . '-placed';
        ?>
    <!-- ===== [B] Group winners and runners-up / ranking of third-placed teams ===== -->
    <div class="row g-4 mb-4">
        <div class="<?= $b ? 'col-xl-6' : 'col-12' ?>">
            <div class="card h-100">
                <div class="card-header">Group <?= $q === 1 ? 'winners' : ($q === 2 ? 'winners and runners-up' : 'qualifiers') ?></div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0" id="qualified-table">
                        <thead><tr><th>Group</th><?php for ($i = 1; $i <= $q; $i++): ?><th><?= $i === 1 ? 'Winner' : ($i === 2 ? 'Runner-up' : ordinal($i)) ?></th><?php endfor; ?><th class="text-end">Played</th></tr></thead>
                        <tbody>
                        <?php foreach ($draw['standings'] as $g): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($g['name']) ?></td>
                                <?php for ($i = 0; $i < $q; $i++): $r = $g['rows'][$i] ?? null; ?>
                                    <td><?= $r ? e($r['team_name']) . ' <span class="small text-muted">' . $r['pts'] . ' pts</span>' : '–' ?></td>
                                <?php endfor; ?>
                                <td class="text-end small <?= $g['played'] < $g['total'] ? 'text-warning-emphasis' : 'text-muted' ?>"><?= $g['played'] ?> / <?= $g['total'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="card-footer bg-white small text-muted">Order: points, then <?= e(implode(', ', array_map(fn ($c) => strtolower(TIEBREAKS[$c] ?? $c), explode(',', $rules['tiebreak_order'])))) ?>, then a penalty shoot-out if still level.</div>
            </div>
        </div>
        <?php if ($b): ?>
        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-header">Ranking of <?= e($nextPlace) ?> teams</div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0" id="thirds-table">
                        <thead><tr><th>Rank</th><th>Team</th><th>Group</th><th class="text-end">Pts</th><th class="text-end">GD</th><th class="text-end">GF</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($draw['thirds'] as $i => $r): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><?= e($r['team_name']) ?></td>
                                <td><?= e($r['group']) ?></td>
                                <td class="text-end"><?= $r['pts'] ?></td>
                                <td class="text-end"><?= ($r['gd'] > 0 ? '+' : '') . $r['gd'] ?></td>
                                <td class="text-end"><?= $r['gf'] ?></td>
                                <td class="text-end"><span class="badge <?= $i < $b ? 'text-bg-success' : 'text-bg-light border' ?>"><?= $i < $b ? 'Qualified' : 'Out' ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="card-footer bg-white small text-muted">The best <?= $b ?> of <?= count($draw['thirds']) ?> <?= e($nextPlace) ?> teams go through (points, then goal difference, then goals scored).</div>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if ($draw['level'] && !$draw['published'] && group_stage_finished($draw['standings'])): ?>
    <!-- ===== [B2] Penalty shoot-out between teams still level after every tie-break ===== -->
    <div class="card mb-4 border-warning" id="shootout-card">
        <div class="card-header"><i class="bi bi-exclamation-triangle text-warning me-1"></i>Penalty shoot-out to separate level teams</div>
        <div class="card-body">
            <p class="small text-muted">These teams are level on points and on every tie-break in the competition rules, and their
                order decides a place in the knockout stage. They take a penalty shoot-out; enter how many penalties each team scored.
                The team with more goals takes the higher place.</p>
            <?php foreach ($draw['level'] as $set): $pos = array_column($set['teams'], 'pos'); ?>
                <form method="post" class="d-flex flex-wrap align-items-center gap-3 py-2 border-top shootout-form" data-group="<?= e($set['group']) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="group_id" value="<?= $set['group_id'] ?>">
                    <span class="fw-semibold">Group <?= e($set['group']) ?> <span class="small text-muted fw-normal">(<?= ordinal(min($pos)) ?> to <?= ordinal(max($pos)) ?> place)</span></span>
                    <?php foreach ($set['teams'] as $t): ?>
                        <label class="d-flex align-items-center gap-2"><?= e($t['team_name']) ?>
                            <input type="number" name="so[<?= $t['team_id'] ?>]" class="form-control form-control-sm score-box-sm" min="0" max="99" required aria-label="Shoot-out goals of <?= e($t['team_name']) ?>">
                        </label>
                    <?php endforeach; ?>
                    <button class="btn btn-sm btn-primary ms-auto" name="action" value="shootout">Save shoot-out</button>
                </form>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- ===== [C] First-round pairings with the buttons ===== -->
    <div class="card mb-4">
        <div class="card-header d-flex align-items-center justify-content-between"><?= e($firstStage) ?> pairings
            <span class="badge <?= $draw['published'] ? 'text-bg-success' : ($draw['ready'] ? 'text-bg-primary' : 'text-bg-light border') ?>" id="draw-status"><?= $draw['published'] ? 'Published' : ($draw['ready'] ? 'Generated' : 'Provisional') ?></span>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0" id="pairings-table">
                <thead><tr><th>Match</th><th>Home</th><th>Away</th><th>Date</th><th>Kick-off</th><th>Venue</th></tr></thead>
                <tbody>
                <?php foreach ($placeOf as $mid => $sides): $m = $byId[$mid]; if (count($sides) < 2) { continue; } ?>
                    <tr>
                        <td><?= $m['match_no'] ?></td>
                        <?php foreach (['home', 'away'] as $side): $p = $sides[$side]; ?>
                            <td><?= $p['team_name'] ? '<span class="fw-semibold">' . e($p['team_name']) . '</span> ' : '' ?><span class="small text-muted">(<?= e(place_short($p['label'])) ?>)</span></td>
                        <?php endforeach; ?>
                        <td class="text-nowrap"><?= format_day($m['slot_date']) ?></td>
                        <td><?= format_kickoff($m['kickoff']) ?></td>
                        <td><?= e($m['venue'] ?? '–') ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php foreach ($draw['places'] as $p): if (!$p['bye']) { continue; } $m = $byId[$p['match_id']]; ?>
                    <tr class="table-light">
                        <td colspan="6" class="small"><i class="bi bi-skip-forward me-1"></i><strong>Bye:</strong>
                            <?= $p['team_name'] ? e($p['team_name']) . ' (' . e(place_short($p['label'])) . ')' : e($p['label']) ?>
                            goes straight to the <?= e(strtolower(STAGE_NAMES[$m['stage']])) ?> (match <?= $m['match_no'] ?>).</td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card-body d-flex flex-wrap align-items-center gap-2 border-top">
            <span class="small text-muted me-auto">
                <?= $comp['format'] === 'knockout' ? 'Teams are drawn at random. Regenerate draws again.' : 'Teams from the same group do not meet in their first knockout match.' ?>
                <?php if ($draw['published']): ?> The winners move on automatically when their results are recorded in Match Results.<?php endif; ?>
            </span>
            <form method="post" class="d-flex gap-2">
                <?= csrf_field() ?>
                <?php if ($draw['published']): ?>
                    <?php if (!$koPlayed): ?>
                        <button class="btn btn-outline-danger" name="action" value="clear" onclick="return confirm('Clear the draw? The teams are taken out of the knockout matches.')">Clear draw</button>
                    <?php endif; ?>
                <?php else: ?>
                    <?php if ($draw['ready'] && $draw['variants'] > 1): ?>
                        <button class="btn btn-outline-secondary" name="action" value="regenerate">Regenerate</button>
                    <?php endif; ?>
                    <button class="btn btn-primary" name="action" value="publish" <?= $draw['ready'] ? '' : 'disabled' ?>>Confirm and Publish</button>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <?php
    /* ---- [D] Bracket: each round is a column; a match of round r takes 2^r rows of the grid ---- */
    $sizes = ['r16' => 16, 'qf' => 8, 'sf' => 4, 'final' => 2];
    $ko = array_filter($draw['all'], fn ($m) => $m['stage'] !== 'group');
    $size = max(array_map(fn ($m) => $sizes[$m['stage']], $ko));
    $rounds = (int) round(log($size, 2));
    $feeders = [];
    $final = null;
    foreach ($ko as $m) {
        if ($m['next_match_id']) {
            $feeders[$m['next_match_id']][$m['next_side']] = (int) $m['match_id'];
        } else {
            $final = (int) $m['match_id'];
        }
    }
    $cells = [];   // [round][position] => match_id
    $walk = function (int $id, int $round, int $pos) use (&$walk, &$cells, $feeders): void {
        $cells[$round][$pos] = $id;
        foreach (['home' => 0, 'away' => 1] as $side => $half) {
            if (isset($feeders[$id][$side])) {
                $walk($feeders[$id][$side], $round - 1, $pos * 2 + $half);
            }
        }
    };
    $walk($final, $rounds - 1, 0);
    $champion = null;
    if (isset($results[$final]) && ($w = winner_side($results[$final]))) {
        $champion = $byId[$final][$w . '_name'];
    }
    ?>
    <!-- ===== [D] Bracket with the results and the champion ===== -->
    <div class="card">
        <div class="card-header">Knockout bracket · <?= e($cat['name']) ?></div>
        <div class="card-body overflow-auto">
            <div class="bracket" style="--rows: <?= $size / 2 ?>; grid-template-columns: repeat(<?= $rounds ?>, minmax(190px, 1fr)) 170px; min-width: <?= $rounds * 222 + 170 ?>px">
                <?php for ($r = 0; $r < $rounds; $r++): $anyId = reset($cells[$r]); ?>
                    <div class="bracket-head" style="grid-column: <?= $r + 1 ?>"><?= e(STAGE_NAMES[$byId[$anyId]['stage']]) ?></div>
                    <?php foreach ($cells[$r] as $pos => $id): $m = $byId[$id]; $res = $results[$id] ?? null; $w = $res ? winner_side($res) : null; ?>
                        <?php
                        // Lines: "feeds" = has a next match; "fed" = an earlier match feeds it; the vertical
                        // line goes down from the upper match of a pair and up from the lower one.
                        $line = ($m['next_match_id'] ? ' feeds' . ($pos % 2 ? ' feeds-up' : ' feeds-down') : '') . (isset($feeders[$id]) ? ' fed' : '');
                        ?>
                        <div class="bracket-cell<?= $line ?>" style="grid-column: <?= $r + 1 ?>; grid-row: <?= $pos * 2 ** $r + 2 ?> / span <?= 2 ** $r ?>">
                            <div class="bracket-match" data-match="<?= $m['match_no'] ?>">
                                <?php foreach (['home', 'away'] as $side): ?>
                                    <div class="bracket-team <?= $w === $side ? 'fw-bold' : '' ?> <?= $m[$side . '_name'] ? '' : 'text-muted' ?>">
                                        <span class="text-truncate"><?= e(side_name($m, $side, $draw['all'], $labels)) ?></span>
                                        <span><?= $res ? ($res[$side . '_score_et'] ?? $res[$side . '_score']) . ($res['home_pens'] !== null ? ' (' . $res[$side . '_pens'] . ')' : '') : '–' ?></span>
                                    </div>
                                <?php endforeach; ?>
                                <div class="bracket-meta">Match <?= $m['match_no'] ?> · <?= $m['slot_date'] ? date('d/m', strtotime($m['slot_date'])) . ' ' . format_kickoff($m['kickoff']) : 'Date to be decided' ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endfor; ?>
                <div class="bracket-head" style="grid-column: <?= $rounds + 1 ?>">Champion</div>
                <div class="bracket-cell" style="grid-column: <?= $rounds + 1 ?>; grid-row: 2 / span <?= $size / 2 ?>">
                    <div class="bracket-champion" id="champion"><i class="bi bi-trophy d-block fs-4 mb-1"></i><?= $champion ? '<strong>' . e($champion) . '</strong>' : '<span class="text-muted">To be decided</span>' ?></div>
                </div>
            </div>
            <div class="small text-muted mt-3">Winners in bold. Scores after extra time where played; penalty scores in brackets.</div>
        </div>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
