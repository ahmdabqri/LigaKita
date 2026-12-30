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
 *   [A5] Band numbers, team logos and the category switch
 *   [B0] Heading band (knockout matches played, champion) and category switch
 *   [B] Group qualifiers as cards / ranking of third-placed teams
 *   [B2] Penalty shoot-out between teams still level
 *   [C] First-round pairings as tie cards with the buttons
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

/* ----------------------------------------------------------------------------
 *  [A5] Band numbers, team logos and the category switch
 * ---------------------------------------------------------------------------- */
$logos = $catList = [];
$koTotal = 0;
$koNext = $champion = null;
if ($comp && $cat && $draw) {
    $s = $pdo->prepare('SELECT team_name, logo_path FROM teams WHERE category_id = ?');
    $s->execute([$cat['category_id']]);
    $logos = array_column($s->fetchAll(), 'logo_path', 'team_name');
    $koMatches = array_filter($draw['all'], fn ($m) => $m['stage'] !== 'group');
    $koTotal = count($koMatches);
    foreach ($koMatches as $m) {
        if ($m['status'] === 'scheduled' && $m['slot_date'] && (!$koNext || $m['slot_date'] . $m['kickoff'] < $koNext['slot_date'] . $koNext['kickoff'])) {
            $koNext = $m;
        }
        if ($m['stage'] === 'final' && $m['status'] === 'completed' && isset($results[$m['match_id']])) {
            $w = match_winner($m + $results[$m['match_id']]);
            $champion = $w;
        }
    }
}
if ($comp) {
    $s = $pdo->prepare("SELECT k.category_id, k.name, EXISTS (SELECT 1 FROM matches m WHERE m.category_id = k.category_id AND m.stage <> 'group' AND m.home_team_id IS NOT NULL) AS drawn
                          FROM categories k WHERE k.competition_id = ? ORDER BY k.name");
    $s->execute([$comp['competition_id']]);
    $catList = $s->fetchAll();
}
$crest = fn (?string $name) => team_crest($name, $name ? ($logos[$name] ?? null) : null);
[$stText, $stCls] = !$draw || !$draw['places'] ? ['No bracket yet', 'st-draft']
    : ($draw['published'] ? ['Draw published', 'st-approved'] : ($draw['ready'] ? ['Draw ready to publish', 'st-pending'] : ['Provisional', 'st-draft']));

$pageTitle = 'Knockout Progression';
$active = 'Knockout Progression';
$crumb = 'Matches / Knockout Progression';
$pageCss = ['assets/css/home.css', 'assets/css/manager.css', 'assets/css/admin.css'];
require __DIR__ . '/../includes/header.php';
?>
<!-- ===== [B0] Heading band and category switch ===== -->
<section class="dash-band reg-band">
    <div class="reg-band-main">
        <span class="crest crest-lg crest-new rules-crest" aria-hidden="true"><?= $cat ? e($cat['name']) : '<i class="bi bi-diagram-3"></i>' ?></span>
        <div>
            <p class="dash-kicker">Matches · Knockout progression</p>
            <h1 class="dash-title"><?= $comp ? e($comp['name']) : 'Knockout Progression' ?></h1>
            <p class="dash-sub"><?= $comp && $comp['format'] === 'knockout' ? 'Teams are drawn into the bracket at random. Winners move on automatically.'
                : 'Qualifiers come from the group tables. Winners move on automatically.' ?></p>
        </div>
    </div>
    <?php if ($draw && $draw['places']): ?>
        <div class="adm-progress">
            <span class="nm-kicker">Knockout matches</span>
            <div class="adm-progress-num"><b><?= $koPlayed ?></b><span>of <?= $koTotal ?> played</span></div>
            <div class="sm-bar"><i style="width: <?= $koTotal ? round($koPlayed / $koTotal * 100) : 0 ?>%"></i></div>
            <small><?= $champion ? '<i class="bi bi-trophy-fill text-warning me-1"></i>Champions: ' . e($champion)
                : ($koNext ? 'Next: ' . e(STAGE_NAMES[$koNext['stage']]) . ', ' . date('D j M', strtotime($koNext['slot_date'])) : $stText) ?></small>
        </div>
    <?php endif; ?>
</section>
<?php if (!$comp): need_setup('competition'); elseif (!$cat): need_setup('category'); else: ?>
<div class="fx-list-head">
    <h2 class="block-title"><?= $comp['format'] === 'knockout' ? 'Draw of ' : 'Qualified teams of ' ?><?= e($cat['name']) ?></h2>
    <?php if (count($catList) > 1): ?>
        <nav class="sq-seg" aria-label="Category">
            <?php foreach ($catList as $k): ?>
                <a class="<?= (int) $k['category_id'] === (int) $cat['category_id'] ? 'active' : '' ?>" href="?ctx_cat=<?= $k['category_id'] ?>"
                   title="<?= $k['drawn'] ? 'Draw published' : 'No draw yet' ?>"><?= e($k['name']) ?><span><i class="bi <?= $k['drawn'] ? 'bi-check-circle-fill rs-set' : 'bi-circle rs-unset' ?>"></i></span></a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>
</div>
<?php if ($comp['format'] === 'league'): ?>
    <p class="rules-info"><i class="bi bi-info-circle"></i><span>This competition is a league (round robin), so it has no knockout stage. The final table is on the Standings page.</span></p>
<?php elseif (!$draw['places']): ?>
    <p class="rules-info"><i class="bi bi-info-circle"></i><span><?= e($draw['why']) ?> <a href="<?= url('admin/fixtures.php') ?>">Go to Fixtures &amp; Brackets</a>.</span></p>
<?php else:
    $byId = array_column($draw['all'], null, 'match_id');
    $firstPlace = array_values(array_filter($draw['places'], fn ($p) => !$p['bye']))[0] ?? $draw['places'][0];
    $firstStage = STAGE_NAMES[$byId[$firstPlace['match_id']]['stage']];   // name of the first knockout round
    ?>
    <?php if ($draw['why'] && !$draw['published']): ?>
        <p class="rules-info mb-3"><i class="bi bi-hourglass-split"></i><span><?= e($draw['why']) ?></span></p>
    <?php endif; ?>

    <?php if ($comp['format'] === 'group_knockout'):
        $q = (int) $rules['qualify_per_group'];
        $b = (int) $rules['best_thirds'];
        $nextPlace = $q === 1 ? 'runner-up' : ordinal($q + 1) . '-placed';
        ?>
    <!-- ===== [B] Group qualifiers (one card per group) and the ranking of third-placed teams ===== -->
    <div class="qual-grid mb-2" id="qualified-table">
        <?php foreach ($draw['standings'] as $g): $done = $g['played'] >= $g['total']; ?>
            <div class="grp-card qual-card">
                <div class="grp-head">
                    <span class="grp-letter"><?= e($g['name']) ?></span><strong>Group <?= e($g['name']) ?></strong>
                    <span class="grp-count <?= $done ? '' : 'is-live' ?>"><?= $done ? 'Finished' : $g['played'] . ' / ' . $g['total'] . ' played' ?></span>
                </div>
                <ul class="qual-list">
                    <?php for ($i = 0; $i < $q; $i++): $r = $g['rows'][$i] ?? null; ?>
                        <li class="is-through">
                            <span class="slot-no"><?= e($g['name']) . ($i + 1) ?></span>
                            <?= $crest($r['team_name'] ?? null) ?>
                            <span class="ql-name"><?= $r ? e($r['team_name']) : '–' ?><small><?= $i === 0 ? 'Winner' : ($i === 1 ? 'Runner-up' : ordinal($i + 1)) ?></small></span>
                            <b><?= $r ? $r['pts'] : '' ?><small>pts</small></b>
                        </li>
                    <?php endfor; ?>
                </ul>
            </div>
        <?php endforeach; ?>
        <?php if ($b): ?>
            <div class="grp-card qual-card" id="thirds-table">
                <div class="grp-head is-gold">
                    <span class="grp-letter"><i class="bi bi-list-ol"></i></span><strong>Best <?= $q === 1 ? 'runners-up' : ordinal($q + 1) . 's' ?></strong>
                    <span class="grp-count">Top <?= $b ?> of <?= count($draw['thirds']) ?></span>
                </div>
                <ul class="qual-list">
                    <?php foreach ($draw['thirds'] as $i => $r): ?>
                        <li class="<?= $i < $b ? 'is-through' : 'is-out' ?>">
                            <span class="slot-no"><?= $i + 1 ?></span>
                            <?= $crest($r['team_name']) ?>
                            <span class="ql-name"><?= e($r['team_name']) ?><small>Group <?= e($r['group']) ?> · GD <?= ($r['gd'] > 0 ? '+' : '') . $r['gd'] ?> · GF <?= $r['gf'] ?></small></span>
                            <b><?= $r['pts'] ?><small>pts</small></b>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>
    <p class="rules-hint mb-4"><i class="bi bi-info-circle me-1"></i>Group order: points, then <?= e(implode(', ', array_map(fn ($c) => strtolower(TIEBREAKS[$c] ?? $c), explode(',', $rules['tiebreak_order'])))) ?>, then a penalty shoot-out if still level.<?= $b ? ' Best ' . e($nextPlace) . ' teams: points, goal difference, goals scored.' : '' ?></p>
    <?php endif; ?>

    <?php if ($draw['level'] && !$draw['published'] && group_stage_finished($draw['standings'])): ?>
    <!-- ===== [B2] Penalty shoot-out between teams still level after every tie-break ===== -->
    <section class="shootout-card mb-4" id="shootout-card">
        <div class="so-head"><i class="bi bi-exclamation-triangle-fill"></i><div><strong>Penalty shoot-out needed</strong>
            <span>These teams are level on points and every tie-break, and their order decides a knockout place. Enter how many penalties each team scored: more goals takes the higher place.</span></div></div>
        <?php foreach ($draw['level'] as $set): $pos = array_column($set['teams'], 'pos'); ?>
            <form method="post" class="so-row shootout-form" data-group="<?= e($set['group']) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="group_id" value="<?= $set['group_id'] ?>">
                <span class="so-group">Group <?= e($set['group']) ?><small><?= ordinal(min($pos)) ?> to <?= ordinal(max($pos)) ?> place</small></span>
                <?php foreach ($set['teams'] as $t): ?>
                    <label class="so-team"><?= $crest($t['team_name']) ?><?= e($t['team_name']) ?>
                        <input type="number" name="so[<?= $t['team_id'] ?>]" class="form-control" min="0" max="99" required aria-label="Shoot-out goals of <?= e($t['team_name']) ?>">
                    </label>
                <?php endforeach; ?>
                <button class="btn btn-gold ms-auto" name="action" value="shootout"><i class="bi bi-check-lg"></i> Save shoot-out</button>
            </form>
        <?php endforeach; ?>
    </section>
    <?php endif; ?>

    <!-- ===== [C] First-round pairings with the buttons ===== -->
    <div class="fx-list-head">
        <h2 class="block-title"><?= e($firstStage) ?> pairings</h2>
        <span class="reg-status draw-pill <?= $stCls ?>" id="draw-status"><?= $draw['published'] ? 'Published' : ($draw['ready'] ? 'Generated' : 'Provisional') ?></span>
    </div>
    <div class="tie-grid" id="pairings-table">
        <?php foreach ($placeOf as $mid => $sides): $m = $byId[$mid]; if (count($sides) < 2) { continue; }
            $r = $results[$mid] ?? null; $win = $r ? match_winner($m + $r) : null; ?>
            <div class="tie-card <?= $r ? 'is-played' : '' ?>">
                <div class="tie-head"><span>Match <?= $m['match_no'] ?></span><span><?= $m['slot_date'] ? date('D j M', strtotime($m['slot_date'])) . ' · ' . format_kickoff($m['kickoff']) : 'Date to be decided' ?></span></div>
                <?php foreach (['home', 'away'] as $side): $p = $sides[$side];
                    $sc = $r ? ($r['home_score_et'] !== null ? $r[$side . '_score_et'] : $r[$side . '_score']) : null; ?>
                    <div class="tie-team <?= $win && $win === $p['team_name'] ? 'is-winner' : ($win ? 'is-loser' : '') ?>">
                        <span class="tie-place"><?= e(place_short($p['label'])) ?></span>
                        <?= $crest($p['team_name'] ?: null) ?>
                        <span class="tie-name"><?= $p['team_name'] ? e($p['team_name']) : '<span class="text-muted">' . e($p['label']) . '</span>' ?></span>
                        <?php if ($r): ?><b><?= $sc ?><?= $r['home_pens'] !== null ? '<small>(' . $r[$side . '_pens'] . ')</small>' : '' ?></b><?php endif; ?>
                    </div>
                <?php endforeach; ?>
                <div class="tie-foot"><i class="bi bi-geo-alt"></i><?= e($m['venue'] ?? 'Venue to be decided') ?></div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php foreach ($draw['places'] as $p): if (!$p['bye']) { continue; } $m = $byId[$p['match_id']]; ?>
        <p class="bye-note"><i class="bi bi-skip-forward-fill"></i><strong>Bye:</strong>
            <?= $p['team_name'] ? e($p['team_name']) . ' (' . e(place_short($p['label'])) . ')' : e($p['label']) ?>
            goes straight to the <?= e(strtolower(STAGE_NAMES[$m['stage']])) ?> (match <?= $m['match_no'] ?>).</p>
    <?php endforeach; ?>
    <div class="res-actions draw-actions mt-3 mb-4">
        <span class="rules-hint me-auto">
            <?= $comp['format'] === 'knockout' ? 'Teams are drawn at random. Regenerate draws again.' : 'Teams from the same group do not meet in their first knockout match.' ?>
            <?= $draw['published'] ? ' The winners move on automatically when their results are recorded in Match Results.' : ' Publishing puts the teams into the knockout fixtures.' ?>
        </span>
        <form method="post" class="d-flex flex-wrap gap-2">
            <?= csrf_field() ?>
            <?php if ($draw['published']): ?>
                <?php if (!$koPlayed): ?>
                    <button class="btn btn-outline-danger" name="action" value="clear" onclick="return confirm('Clear the draw? The teams are taken out of the knockout matches.')"><i class="bi bi-x-lg"></i> Clear draw</button>
                <?php else: ?>
                    <span class="draw-lock"><i class="bi bi-lock-fill"></i> Locked: knockout results recorded</span>
                <?php endif; ?>
            <?php else: ?>
                <?php if ($draw['ready'] && $draw['variants'] > 1): ?>
                    <button class="btn btn-outline-secondary" name="action" value="regenerate"><i class="bi bi-shuffle"></i> Regenerate</button>
                <?php endif; ?>
                <button class="btn btn-gold" name="action" value="publish" <?= $draw['ready'] ? '' : 'disabled' ?>><i class="bi bi-megaphone"></i> Confirm and publish</button>
            <?php endif; ?>
        </form>
    </div>

    <!-- ===== [D] Bracket with the results and the champion (drawn by render_bracket() in includes/portal.php) ===== -->
    <h2 class="block-title">Bracket</h2>
    <div class="mgr-bracket adm-bracket"><?php render_bracket($pdo, $comp, $cat, $rules, 0, true); ?></div>
<?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
