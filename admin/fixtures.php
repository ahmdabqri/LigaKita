<?php
/**
 * ============================================================================
 *  MODULE 5.0  Fixture and Bracket Generation
 *  PROGRAM     lk_5001 Generate fixtures and bracket      (DFD 5.1, 5.2, 5.3)
 *  SCREEN      Figure 4.11 Generate Fixtures              USER: Administrator
 * ============================================================================
 *  What this page does
 *   1. GENERATE  : builds a DRAFT of the matches of the selected category
 *                  (group stage round robin, or the knockout bracket) and
 *                  places every match into a free match slot without clashes.
 *                  The draft is kept in the session, nothing is saved yet.
 *   2. EDIT      : moves one draft match to another free slot, or swaps home/away.
 *   3. PUBLISH   : saves the draft in the matches table with status "scheduled".
 *   4. PUBLISHED : lists the saved fixtures, with Postpone / Reschedule links
 *                  to lk_5002 (admin/reschedule.php).
 *  The generator itself is in includes/fixtures.php.
 *
 *  Sections in this file (search for the letter, e.g. "[B3]"):
 *   [A] Load rules, groups, venues and published matches
 *   [B] Buttons: [B1] generate, [B2] edit a draft match, [B3] publish,
 *                [B4] discard, [B5] delete published fixtures of a stage
 *   [C] Prepare the draft preview, [C2] numbers for the band and stage cards
 *   [B0] Heading band (matches played) and category switch
 *   [S] One card per stage (published / draft / ready / waiting)
 *   [D] Generation settings in three parts (stage, start, venues)
 *   [E] Draft preview: summary, move panel, match days, publish buttons
 *   [F] Published fixtures by match day with Postpone / Reschedule links
 * ============================================================================
 */
require __DIR__ . '/../includes/init.php';
require_login('admin');
handle_context_switch($pdo);
$comp = current_competition($pdo);
$cat = current_category($pdo);

/* ----------------------------------------------------------------------------
 *  [A] Load what the page needs: rules, groups, venues, published matches
 * ---------------------------------------------------------------------------- */
$rules = $groups = $venues = $published = [];
$stages = [];        // stages that can be generated now: code => label
$blocked = [];       // why a stage cannot be generated yet: code => reason
$draft = null;
if ($comp && $cat) {
    $catId = (int) $cat['category_id'];
    $rules = category_rules($pdo, $catId);
    $groups = category_groups($pdo, $catId);
    $venues = $pdo->prepare('SELECT v.venue_id, v.name, COUNT(s.slot_id) AS n_slot FROM venues v
                               JOIN match_slots s ON s.venue_id = v.venue_id AND s.competition_id = ?
                           GROUP BY v.venue_id ORDER BY v.name');
    $venues->execute([$comp['competition_id']]);
    $venues = $venues->fetchAll();
    $published = category_matches($pdo, $catId);
    $draft = $_SESSION['fixture_draft'][$catId] ?? null;

    $hasGroupMatches = (bool) array_filter($published, fn ($m) => $m['stage'] === 'group');
    $hasKoMatches = (bool) array_filter($published, fn ($m) => $m['stage'] !== 'group');
    $lastGroupDate = max(array_map(fn ($m) => $m['stage'] === 'group' ? (string) $m['slot_date'] : '', $published) ?: ['']);

    // Which stages does the competition format use, and can they be generated now?
    if ($comp['format'] !== 'knockout') {
        $stages['group'] = $comp['format'] === 'league' ? 'League (round robin)' : 'Group stage (round robin)';
        if (!$rules) {
            $blocked['group'] = 'Set the competition rules of ' . $cat['name'] . ' first (Competition Rules).';
        } elseif (!$groups || min(array_map(fn ($g) => count($g['teams']), $groups)) < 2) {
            $blocked['group'] = 'Create the groups of ' . $cat['name'] . ' first (Groups).';
        } elseif ($hasGroupMatches) {
            $blocked['group'] = 'The group fixtures are already published.';
        }
    }
    if ($comp['format'] !== 'league') {
        $stages['knockout'] = 'Knockout bracket';
        $qualifiers = knockout_qualifiers($pdo, $comp, $cat, $rules);
        if (!$rules) {
            $blocked['knockout'] = 'Set the competition rules of ' . $cat['name'] . ' first (Competition Rules).';
        } elseif ($comp['format'] === 'group_knockout' && !$hasGroupMatches) {
            $blocked['knockout'] = 'Publish the group stage fixtures first, so the bracket can start after them.';
        } elseif ($qualifiers < 2) {
            $blocked['knockout'] = 'At least 2 teams must go into the knockout stage.';
        } elseif ($qualifiers > 16) {
            $blocked['knockout'] = "$qualifiers qualifiers is more than the largest bracket (16 teams).";
        } elseif ($hasKoMatches) {
            $blocked['knockout'] = 'The knockout bracket is already published.';
        } elseif ($comp['format'] === 'group_knockout' && $qualifiers !== (int) ($rules['ko_teams'] ?? 0)) {
            $blocked['knockout'] = 'Competition Rules say the knockout starts at the ' . strtolower(KO_START[(int) $rules['ko_teams']] ?? '?') . ' (' . (int) $rules['ko_teams']
                . " teams), but the groups and qualification rules give $qualifiers. Change the rules or the groups first.";
        }
    }
}

$form = ['stage' => $draft['stage'] ?? (array_key_first(array_diff_key($stages, $blocked)) ?? 'group'),
         'first_date' => $draft['first_date'] ?? ($comp['start_date'] ?? ''),
         'venues' => $draft['venues'] ?? array_column($venues, 'venue_id')];
if (($form['stage'] === 'knockout') && !empty($lastGroupDate) && !$draft) {
    // With "max 1 match per team per day" the knockout starts the day after the group stage;
    // with 2 or 3 it may start on the last group day, after the last group match.
    $form['first_date'] = ($rules['max_per_day'] ?? 1) > 1 ? $lastGroupDate : date('Y-m-d', strtotime($lastGroupDate . ' +1 day'));
}
$errors = [];

/* ----------------------------------------------------------------------------
 *  [B] Handle the buttons
 * ---------------------------------------------------------------------------- */
if ($comp && $cat && is_post()) {
    check_csrf();
    $action = $_POST['action'] ?? '';

    // ---- [B1] GENERATE FIXTURES / REGENERATE: build a new draft -------------
    if ($action === 'generate') {
        $form = ['stage' => input('stage'), 'first_date' => input('first_date'),
                 'venues' => array_map('intval', (array) ($_POST['venues'] ?? []))];
        if (!isset($stages[$form['stage']])) {
            $errors['stage'] = 'Choose the stage.';
        } elseif (isset($blocked[$form['stage']])) {
            $errors['stage'] = $blocked[$form['stage']];
        }
        $first = valid_date($form['first_date']);
        if (!$first) {
            $errors['first_date'] = 'Enter the first match date.';
        } elseif ($first < $comp['start_date'] || $first > $comp['end_date']) {
            $errors['first_date'] = 'The date must be within the competition (' . format_date($comp['start_date']) . ' to ' . format_date($comp['end_date']) . ').';
        } elseif ($form['stage'] === 'knockout' && $lastGroupDate !== '' && $first < $lastGroupDate) {
            $errors['first_date'] = 'The knockout stage cannot start before the last group match day (' . format_date($lastGroupDate) . ').';
        }
        $form['venues'] = array_values(array_intersect($form['venues'], array_map('intval', array_column($venues, 'venue_id'))));
        if (!$form['venues']) {
            $errors['venues'] = 'Tick at least one venue.';
        }
        if (!$errors) {
            $draft = $form['stage'] === 'group'
                ? draft_group_stage($pdo, $comp, $cat, $rules, $form['venues'], $first)
                : draft_knockout($pdo, $comp, $cat, $rules, $form['venues'], $first, $qualifiers);
            $_SESSION['fixture_draft'][$catId] = $draft;
            redirect('admin/fixtures.php?generated=1');
        }
    }

    // ---- [B2] EDIT: move one draft match to another slot, or swap home and away ----
    if (($action === 'move' || $action === 'swap') && $draft) {
        $k = (int) ($_POST['k'] ?? -1);
        if (!isset($draft['matches'][$k])) {
            redirect('admin/fixtures.php');
        }
        if ($action === 'swap') {
            $m = &$draft['matches'][$k];
            [$m['home'], $m['away']] = [$m['away'], $m['home']];
            unset($m);
            $_SESSION['fixture_draft'][$catId] = $draft;
            flash('success', 'Home and away swapped for match ' . ($k + 1) . '.');
            redirect('admin/fixtures.php?day=' . urlencode($_POST['day'] ?? ''));
        }
        $options = move_options($pdo, $comp, $cat, $rules, $draft, $k);
        $slotId = (int) ($_POST['slot_id'] ?? 0);
        if (!isset($options[$slotId]) || $options[$slotId]['problem']) {
            flash('danger', 'That slot cannot be used: ' . ($options[$slotId]['problem'] ?? 'it is no longer free') . '.');
            redirect('admin/fixtures.php?edit=' . $k);
        }
        $draft['matches'][$k]['slot'] = $options[$slotId]['slot'];
        $draft = finish_draft($draft['matches'], $draft['stage'], $draft['venues'], $draft['first_date'], $draft['qualifiers'], $draft['size']);
        $_SESSION['fixture_draft'][$catId] = $draft;
        flash('success', 'Match moved to ' . format_day($options[$slotId]['slot']['slot_date']) . ' ' . format_kickoff($options[$slotId]['slot']['kickoff']) . ', ' . $options[$slotId]['slot']['venue'] . '.');
        redirect('admin/fixtures.php');
    }

    // ---- [B3] PUBLISH FIXTURES: save the draft in the matches table ---------
    if ($action === 'publish' && $draft) {
        if ($draft['unplaced'] > 0) {
            flash('danger', $draft['unplaced'] . ' match(es) still have no slot. Add more match slots in Venues & Match Slots, then Regenerate.');
        } elseif (isset($blocked[$draft['stage']])) {
            flash('danger', $blocked[$draft['stage']]);
        } else {
            try {
                $n = publish_draft($pdo, $cat, $draft);
                unset($_SESSION['fixture_draft'][$catId]);
                flash('success', "$n matches published for {$cat['name']}. They now appear in the fixtures list below.");
            } catch (RuntimeException $ex) {
                flash('danger', $ex->getMessage());
            }
        }
        redirect('admin/fixtures.php');
    }

    // ---- [B4] DISCARD the draft -------------------------------------------
    if ($action === 'discard') {
        unset($_SESSION['fixture_draft'][$catId]);
        flash('info', 'Draft discarded.');
        redirect('admin/fixtures.php');
    }

    // ---- [B5] DELETE PUBLISHED FIXTURES of one stage (only before any match is played) ----
    if ($action === 'delete_stage') {
        $group = ($_POST['stage'] ?? '') === 'group';
        $rows = array_filter($published, fn ($m) => ($m['stage'] === 'group') === $group);
        if (array_filter($rows, fn ($m) => $m['status'] === 'completed')) {
            flash('danger', 'Some of these matches are already played, so the fixtures cannot be deleted.');
        } elseif ($group && $hasKoMatches) {
            flash('danger', 'Delete the knockout bracket first.');
        } else {
            $ids = array_column($rows, 'match_id');
            if ($ids) {
                $pdo->prepare('DELETE FROM matches WHERE category_id = ? AND match_id IN (' . implode(',', array_map('intval', $ids)) . ')')->execute([$catId]);
            }
            flash('success', count($ids) . ' ' . ($group ? 'group' : 'knockout') . ' matches deleted. Their slots are free again.');
        }
        redirect('admin/fixtures.php');
    }
}

/**
 * Free slots that one draft match could move to, each with a problem text or null when allowed.
 * Checks: the slot is not used by another match, neither team clashes on that day,
 * and in the knockout stage the match stays after the matches that feed it and before its next match.
 */
function move_options(PDO $pdo, array $comp, array $cat, ?array $rules, array $draft, int $k): array
{
    $max = (int) ($rules['max_per_day'] ?? 1);
    $rest = (int) ($rules['min_rest'] ?? 0);
    $cal = new TeamCalendar($max, $rest);
    $cal->loadPublished($pdo, (int) $cat['category_id']);
    $used = [];
    foreach ($draft['matches'] as $j => $m) {
        if ($j !== $k && $m['slot']) {
            $used[$m['slot']['slot_id']] = true;
            $cal->add([$m['home'], $m['away']], $m['slot']);
        }
    }
    $me = $draft['matches'][$k];
    $load = $draft['stage'] === 'knockout' ? group_stage_load($pdo, (int) $cat['category_id']) : null;
    $names = team_names($pdo, (int) $cat['category_id']);
    $out = [];
    foreach (free_slots($pdo, (int) $comp['competition_id'], $draft['venues'], $draft['first_date']) as $date => $slots) {
        foreach ($slots as $slot) {
            if (isset($used[$slot['slot_id']])) {
                continue;
            }
            $problem = null;
            foreach (['home', 'away'] as $side) {
                if ($p = $cal->problem($me[$side], $slot)) {
                    $problem = $names[$me[$side]] . ' ' . $p;
                }
            }
            if ($problem === null && $load !== null) {
                // Knockout: round order and the max matches per day along the bracket path.
                $problem = ko_slot_problem($draft['matches'], $k, $slot, $max, $load, $rest);
            }
            $out[$slot['slot_id']] = ['slot' => $slot, 'problem' => $problem];
        }
    }
    return $out;
}

/* ----------------------------------------------------------------------------
 *  [C] Prepare the draft preview
 * ---------------------------------------------------------------------------- */
$names = $cat ? team_names($pdo, (int) $cat['category_id']) : [];
$koLabels = $cat ? ko_published_labels($pdo, $comp, $cat, $rules, $published) : [];
$day = $_GET['day'] ?? '';
$editK = isset($_GET['edit']) && $draft && isset($draft['matches'][(int) $_GET['edit']]) ? (int) $_GET['edit'] : null;
$moveOptions = $editK !== null ? move_options($pdo, $comp, $cat, $rules, $draft, $editK) : [];

/** Name of one side of a DRAFT match: team name, "Winner of match N", or its place ("Winner Group A", "Draw position 1"). */
function draft_side(array $draft, int $k, string $side, array $names): string
{
    $m = $draft['matches'][$k];
    if ($m[$side]) {
        return $names[$m[$side]] ?? '?';
    }
    foreach ($draft['matches'] as $j => $f) {
        if ($f['next'] === $k && $f['next_side'] === $side) {
            return 'Winner of match ' . ($j + 1);
        }
    }
    return $m[$side . '_label'] ?? 'To be decided';
}

/* ----------------------------------------------------------------------------
 *  [C2] Numbers for the heading band, stage cards and the published list
 * ---------------------------------------------------------------------------- */
$scores = $logos = [];   // match_id => result row; team name => logo
if ($cat) {
    $s = $pdo->prepare('SELECT r.* FROM match_results r JOIN matches m ON m.match_id = r.match_id WHERE m.category_id = ?');
    $s->execute([$cat['category_id']]);
    foreach ($s->fetchAll() as $r) {
        $scores[(int) $r['match_id']] = $r;
    }
    $s = $pdo->prepare('SELECT team_name, logo_path FROM teams WHERE category_id = ?');
    $s->execute([$cat['category_id']]);
    $logos = array_column($s->fetchAll(), 'logo_path', 'team_name');
}
$nPlayed = count(array_filter($published, fn ($m) => $m['status'] === 'completed'));
$nPub = count($published);
$nextMatch = null;
foreach ($published as $m) {
    if ($m['status'] === 'scheduled' && $m['slot_date'] && (!$nextMatch || $m['slot_date'] . $m['kickoff'] < $nextMatch['slot_date'] . $nextMatch['kickoff'])) {
        $nextMatch = $m;
    }
}
// Category switch: a tick when the category has published fixtures
$catList = [];
if ($comp) {
    $s = $pdo->prepare('SELECT k.category_id, k.name, EXISTS (SELECT 1 FROM matches m WHERE m.category_id = k.category_id) AS has_fx
                          FROM categories k WHERE k.competition_id = ? ORDER BY k.name');
    $s->execute([$comp['competition_id']]);
    $catList = $s->fetchAll();
}
// One card per stage: published / draft / ready / waiting
$stageInfo = [];
foreach ($stages as $code => $label) {
    $rows = array_filter($published, fn ($m) => ($m['stage'] === 'group') === ($code === 'group'));
    $done = count(array_filter($rows, fn ($m) => $m['status'] === 'completed'));
    if ($rows) {
        $st = ['Published', 'st-approved', count($rows) . ' matches · ' . $done . ' played'];
    } elseif ($draft && $draft['stage'] === $code) {
        $st = ['Draft ready', 'st-pending', 'Check the draft below, then publish it.'];
    } elseif (!isset($blocked[$code])) {
        $st = ['Ready to generate', 'st-pending', 'Choose the first date and venues below.'];
    } else {
        $st = ['Waiting', 'st-draft', $blocked[$code]];
    }
    $stageInfo[$code] = ['label' => $label, 'icon' => $code === 'knockout' ? 'bi-diagram-3' : ($comp['format'] === 'league' ? 'bi-list-ol' : 'bi-grid-3x2-gap'),
                         'state' => $st[0], 'cls' => $st[1], 'note' => $st[2], 'rows' => $rows, 'done' => $done];
}
$canGenerate = count($blocked) < count($stages);
// Published list filter: all, group stage or knockout
$show = in_array($_GET['show'] ?? '', ['group', 'knockout'], true) ? $_GET['show'] : 'all';
$listed = array_filter($published, fn ($m) => $show === 'all' || ($m['stage'] === 'group') === ($show === 'group'));
$dayNo = array_flip(array_values(array_unique(array_filter(array_map(fn ($m) => (string) $m['slot_date'], $published)))));
usort($listed, fn ($a, $b) => [$a['slot_date'] === null, $a['slot_date'], $a['kickoff'], $a['match_no']] <=> [$b['slot_date'] === null, $b['slot_date'], $b['kickoff'], $b['match_no']]);
$listedDays = [];
foreach ($listed as $m) {
    $listedDays[(string) $m['slot_date']][] = $m;
}
$stateText = ['scheduled' => 'Scheduled', 'postponed' => 'Postponed', 'completed' => 'Played'];

$pageTitle = 'Fixtures and Brackets';
$active = 'Fixtures & Brackets';
$crumb = 'Matches / Fixtures & Brackets';
$pageCss = ['assets/css/home.css', 'assets/css/manager.css', 'assets/css/admin.css'];
require __DIR__ . '/../includes/header.php';
?>
<!-- ===== [B0] Heading band and category switch ===== -->
<section class="dash-band reg-band">
    <div class="reg-band-main">
        <span class="crest crest-lg crest-new rules-crest" aria-hidden="true"><?= $cat ? e($cat['name']) : '<i class="bi bi-calendar3"></i>' ?></span>
        <div>
            <p class="dash-kicker">Matches · Fixtures and brackets</p>
            <h1 class="dash-title"><?= $comp ? e($comp['name']) : 'Fixtures and Brackets' ?></h1>
            <p class="dash-sub"><?= $cat ? 'Category ' . e($cat['name']) . ' · ' . e(FORMATS[$comp['format']])
                . ($rules ? ' · max ' . $rules['max_per_day'] . ' match' . ($rules['max_per_day'] > 1 ? 'es' : '') . ' per team a day' . ($rules['min_rest'] ? ', ' . $rules['min_rest'] . ' min rest' : '') : '')
                : 'The system places every match into a free slot so that no team plays twice at the same time.' ?></p>
        </div>
    </div>
    <?php if ($cat): ?>
        <div class="adm-progress">
            <span class="nm-kicker">Matches played</span>
            <div class="adm-progress-num"><b><?= $nPlayed ?></b><span>of <?= $nPub ?> published</span></div>
            <div class="sm-bar"><i style="width: <?= $nPub ? round($nPlayed / $nPub * 100) : 0 ?>%"></i></div>
            <small><?= $nextMatch ? 'Next: ' . date('D j M', strtotime($nextMatch['slot_date'])) . ', ' . format_kickoff($nextMatch['kickoff']) . ' · ' . e(stage_text($nextMatch, $comp['format']))
                : ($nPub ? ($nPlayed === $nPub ? 'Every published match is played' : 'No scheduled match with a date') : 'Nothing published yet') ?></small>
        </div>
    <?php endif; ?>
</section>
<?php if (!$comp): need_setup('competition'); elseif (!$cat): need_setup('category'); else: ?>
<div class="fx-list-head">
    <h2 class="block-title">Stages of <?= e($cat['name']) ?></h2>
    <?php if (count($catList) > 1): ?>
        <nav class="sq-seg" aria-label="Category">
            <?php foreach ($catList as $k): ?>
                <a class="<?= (int) $k['category_id'] === (int) $cat['category_id'] ? 'active' : '' ?>" href="?ctx_cat=<?= $k['category_id'] ?>"
                   title="<?= $k['has_fx'] ? 'Fixtures published' : 'No fixtures yet' ?>"><?= e($k['name']) ?><span><i class="bi <?= $k['has_fx'] ? 'bi-check-circle-fill rs-set' : 'bi-circle rs-unset' ?>"></i></span></a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>
</div>

<!-- ===== [S] One card per stage the format uses ===== -->
<div class="stage-grid mb-4">
    <?php foreach ($stageInfo as $code => $si): ?>
        <div class="stage-card">
            <span class="fmt-icon"><i class="bi <?= $si['icon'] ?>"></i></span>
            <div class="stage-body">
                <div class="stage-top"><strong><?= e($si['label']) ?></strong><span class="reg-status <?= $si['cls'] ?>"><?= $si['state'] ?></span></div>
                <p><?= e($si['note']) ?></p>
                <?php if ($si['rows']): ?>
                    <div class="sm-bar"><i style="width: <?= round($si['done'] / count($si['rows']) * 100) ?>%"></i></div>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php if (!$venues): ?>
    <p class="rules-info mb-4"><i class="bi bi-info-circle"></i><span>This competition has no match slots yet. Create them in <a href="<?= url('admin/venues.php?tab=slots') ?>">Venues &amp; Match Slots</a> first.</span></p>
<?php elseif ($canGenerate || $draft): ?>
<!-- ===== [D] Generation settings (Figure 4.11, top card) ===== -->
<form method="post" class="card reg-form mb-4" novalidate id="generate-form">
    <div class="card-header"><?= $draft ? 'Regenerate fixtures' : 'Generate fixtures' ?></div>
    <div class="card-body">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="generate">
        <div class="row g-4">
            <div class="col-xl-4">
                <h3 class="form-sec"><i class="bi bi-diagram-2"></i>Stage</h3>
                <div class="d-grid gap-2">
                    <?php foreach ($stages as $code => $label): if (isset($blocked[$code]) && !($draft && $draft['stage'] === $code)) continue; ?>
                        <label class="fmt-card fmt-row">
                            <input class="visually-hidden" type="radio" name="stage" value="<?= $code ?>" <?= $form['stage'] === $code ? 'checked' : '' ?>>
                            <span class="fmt-icon"><i class="bi <?= $stageInfo[$code]['icon'] ?>"></i></span>
                            <span><strong><?= e($label) ?></strong>
                                <small><?= $code === 'knockout' ? 'Bracket of the ' . ($qualifiers ?? 0) . ' qualifiers. Teams are filled in later.' : count($groups) . ' group' . (count($groups) === 1 ? '' : 's') . ', every team plays the others once.' ?></small></span>
                            <i class="bi bi-check-circle-fill fmt-tick"></i>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?= err($errors, 'stage') ? '<div class="text-danger small mt-1">' . e($errors['stage']) . '</div>' : '' ?>
            </div>
            <div class="col-xl-3">
                <h3 class="form-sec"><i class="bi bi-calendar-event"></i>Start</h3>
                <label class="form-label req" for="first_date">First match date</label>
                <input class="form-control <?= inv($errors, 'first_date') ?>" type="date" id="first_date" name="first_date"
                       min="<?= e($comp['start_date']) ?>" max="<?= e($comp['end_date']) ?>" value="<?= e($form['first_date']) ?>">
                <?= err($errors, 'first_date') ?: '<div class="form-text">Competition runs ' . format_date($comp['start_date']) . ' to ' . format_date($comp['end_date']) . '.</div>' ?>
            </div>
            <div class="col-xl-5">
                <h3 class="form-sec"><i class="bi bi-geo-alt"></i>Venues to use</h3>
                <div class="venue-picks">
                    <?php foreach ($venues as $v): ?>
                        <input class="btn-check" type="checkbox" name="venues[]" value="<?= $v['venue_id'] ?>" id="v<?= $v['venue_id'] ?>" <?= in_array((int) $v['venue_id'], array_map('intval', $form['venues']), true) ? 'checked' : '' ?>>
                        <label for="v<?= $v['venue_id'] ?>"><i class="bi bi-check-lg"></i><?= e($v['name']) ?><small><?= $v['n_slot'] ?> slots</small></label>
                    <?php endforeach; ?>
                </div>
                <?= err($errors, 'venues') ? '<div class="text-danger small mt-1">' . e($errors['venues']) . '</div>' : '' ?>
                <p class="rules-hint mt-2 mb-0">Matches only go into free slots from the first date on. No team plays twice at the same time.</p>
            </div>
        </div>
    </div>
    <div class="card-footer reg-actions">
        <button class="btn btn-gold" type="submit"><i class="bi bi-shuffle"></i> <?= $draft ? 'Regenerate' : 'Generate fixtures' ?></button>
    </div>
</form>
<?php endif; ?>

<?php if ($draft): $shown = array_filter($draft['matches'], fn ($m) => $day === '' || ($m['slot']['slot_date'] ?? '') === $day);
    $draftDays = [];
    foreach ($shown as $k => $m) {
        $draftDays[$m['slot']['slot_date'] ?? ''][$k] = $m;
    }
    ksort($draftDays);
    if (isset($draftDays[''])) { $none = $draftDays['']; unset($draftDays['']); $draftDays[''] = $none; } ?>
<!-- ===== [E] Draft preview (Figure 4.11, bottom card) ===== -->
<section class="review-card draft-card mb-4" id="draft-preview">
    <div class="review-head">
        <span class="crest crest-lg crest-new" aria-hidden="true"><i class="bi bi-pencil-square"></i></span>
        <div class="me-auto">
            <span class="nm-kicker">Draft · not published yet</span>
            <h2 class="draft-title"><?= count($draft['matches']) ?> <?= $draft['stage'] === 'group' ? ($comp['format'] === 'league' ? 'league' : 'group') : 'knockout' ?> matches over <?= count($draft['dates']) ?> match day<?= count($draft['dates']) === 1 ? '' : 's' ?></h2>
            <small><?php if ($draft['stage'] === 'knockout'): ?><?= $draft['qualifiers'] ?> qualifiers in a bracket of <?= $draft['size'] ?><?= $draft['size'] > $draft['qualifiers'] ? ', top ' . ($draft['size'] - $draft['qualifiers']) . ' seed(s) get a bye' : '' ?>. Teams are filled in on Knockout Progression.<?php else: ?>Kept until you publish or discard it.<?php endif; ?></small>
        </div>
        <span class="reg-status <?= $draft['unplaced'] ? 'st-rejected' : 'st-approved' ?>"><i class="bi <?= $draft['unplaced'] ? 'bi-exclamation-triangle' : 'bi-check-lg' ?>"></i> <?= $draft['unplaced'] ? $draft['unplaced'] . ' without a slot' : 'No clashes' ?></span>
    </div>
    <?php if ($draft['unplaced']): ?>
        <p class="draft-warn"><i class="bi bi-exclamation-triangle"></i><?= $draft['unplaced'] ?> match(es) could not be placed because there are not enough free slots. Add slots in <a href="<?= url('admin/venues.php?tab=slots') ?>">Venues &amp; Match Slots</a>, then press Regenerate.</p>
    <?php endif; ?>

    <?php if ($editK !== null): $m = $draft['matches'][$editK]; ?>
    <form method="post" class="move-panel" id="move-form">
        <?= csrf_field() ?><input type="hidden" name="k" value="<?= $editK ?>">
        <div class="move-what"><span class="slot-no"><?= $editK + 1 ?></span><strong><?= e(draft_side($draft, $editK, 'home', $names)) ?> v <?= e(draft_side($draft, $editK, 'away', $names)) ?></strong></div>
        <div class="move-pick">
            <label class="form-label" for="slot_id">Move to another free slot</label>
            <select class="form-select" id="slot_id" name="slot_id">
                <?php foreach ($moveOptions as $id => $o): ?>
                    <option value="<?= $id ?>" <?= $o['problem'] ? 'disabled' : '' ?>>
                        <?= format_day($o['slot']['slot_date']) ?>, <?= format_kickoff($o['slot']['kickoff']) ?> · <?= e($o['slot']['venue']) ?><?= $o['problem'] ? ' (not possible: ' . e($o['problem']) . ')' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="move-btns">
            <a class="btn btn-outline-secondary" href="<?= url('admin/fixtures.php') ?>">Cancel</a>
            <?php if ($m['stage'] === 'group'): ?><button class="btn btn-outline-secondary" name="action" value="swap"><i class="bi bi-arrow-left-right"></i> Swap home/away</button><?php endif; ?>
            <button class="btn btn-ink" name="action" value="move" <?= array_filter($moveOptions, fn ($o) => !$o['problem']) ? '' : 'disabled' ?>>Move match</button>
        </div>
    </form>
    <?php endif; ?>

    <div class="draft-body">
        <nav class="day-strip" aria-label="Match day">
            <a class="day-chip day-all <?= $day === '' ? 'active' : '' ?>" href="?#draft-preview"><b>All</b><small><?= count($draft['matches']) ?> matches</small></a>
            <?php foreach ($draft['dates'] as $i => $d): $t = strtotime($d); $n = count(array_filter($draft['matches'], fn ($m) => ($m['slot']['slot_date'] ?? '') === $d)); ?>
                <a class="day-chip <?= $day === $d ? 'active' : '' ?>" href="?day=<?= e($d) ?>#draft-preview">
                    <span class="dc-dow"><?= date('D', $t) ?></span><b><?= date('j', $t) ?></b><span class="dc-mon"><?= date('M', $t) ?></span>
                    <small><?= $n ?> match<?= $n === 1 ? '' : 'es' ?></small>
                </a>
            <?php endforeach; ?>
        </nav>
        <?php foreach ($draftDays as $d => $rows): ?>
            <div class="slot-day mb-3">
                <div class="slot-day-head">
                    <strong><?= $d ? 'Match day ' . (array_search($d, $draft['dates'], true) + 1) . ' · ' . date('l, j F Y', strtotime($d)) : 'No free slot' ?></strong>
                    <span><?= count($rows) ?> match<?= count($rows) === 1 ? '' : 'es' ?></span>
                </div>
                <ul class="slot-list">
                    <?php foreach ($rows as $k => $m): $h = draft_side($draft, $k, 'home', $names); $a = draft_side($draft, $k, 'away', $names); ?>
                        <li class="fx-row <?= $m['slot'] ? 'is-booked' : 'is-none' ?> <?= $k === $editK ? 'is-editing' : '' ?>">
                            <span class="slot-no"><?= $k + 1 ?></span>
                            <span class="slot-time"><b><?= format_kickoff($m['slot']['kickoff'] ?? null) ?></b><small><?= e($m['slot']['venue'] ?? 'No slot yet') ?></small></span>
                            <span class="slot-match">
                                <span class="adm-cat fx-stage"><?= e($m['stage'] === 'group' ? ($comp['format'] === 'league' ? 'League' : 'Group ' . $m['group_name']) : STAGE_NAMES[$m['stage']]) ?></span>
                                <span class="sm-team sm-home"><?= team_crest($m['home'] ? $h : null, $logos[$h] ?? null) ?><span class="sm-name"><?= e($h) ?></span></span>
                                <span class="sm-v">v</span>
                                <span class="sm-team"><?= team_crest($m['away'] ? $a : null, $logos[$a] ?? null) ?><span class="sm-name"><?= e($a) ?></span></span>
                            </span>
                            <span class="fx-act"><a class="btn btn-sm btn-outline-secondary" href="?edit=<?= $k ?>#move-form" title="Move this match" aria-label="Move match <?= $k + 1 ?>"><i class="bi bi-arrows-move"></i></a></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="reg-actions draft-foot">
        <span class="rules-hint me-auto">Showing <?= count($shown) ?> of <?= count($draft['matches']) ?> matches. Nothing is saved until you publish.</span>
        <form method="post" class="d-inline"><?= csrf_field() ?><button class="btn btn-outline-secondary" name="action" value="discard"><i class="bi bi-x-lg"></i> Discard draft</button></form>
        <button class="btn btn-outline-secondary" type="submit" form="generate-form"><i class="bi bi-shuffle"></i> Regenerate</button>
        <form method="post" class="d-inline" onsubmit="return confirm('Publish these fixtures? They will be shown to the teams and the public.')">
            <?= csrf_field() ?><button class="btn btn-gold" name="action" value="publish" <?= $draft['unplaced'] ? 'disabled' : '' ?>><i class="bi bi-megaphone"></i> Publish fixtures</button>
        </form>
    </div>
</section>
<?php endif; ?>

<!-- ===== [F] Published fixtures, by match day, with links to lk_5002 Reschedule ===== -->
<h2 class="block-title" id="published">Published fixtures</h2>
<?php if (!$published): ?>
    <p class="block-empty">No fixtures have been published for <?= e($cat['name']) ?> yet.</p>
<?php else: ?>
    <?php if (count($stageInfo) > 1): ?>
    <div class="rules-tabbar page-bar mb-3">
        <ul class="nav rules-tabs page-tabs">
            <li class="nav-item"><a class="nav-link <?= $show === 'all' ? 'active' : '' ?>" href="?show=all#published"><i class="bi bi-list-ul"></i>All <span class="tab-count"><?= $nPub ?></span></a></li>
            <?php foreach ($stageInfo as $code => $si): ?>
                <li class="nav-item"><a class="nav-link <?= $show === $code ? 'active' : '' ?>" href="?show=<?= $code ?>#published"><i class="bi <?= $si['icon'] ?>"></i><?= $code === 'group' ? 'Group stage' : 'Knockout' ?> <span class="tab-count"><?= count($si['rows']) ?></span></a></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>
    <?php if (!$listed): ?>
        <p class="block-empty">No <?= $show === 'group' ? 'group stage' : 'knockout' ?> fixtures published yet.</p>
    <?php endif; ?>
    <?php foreach ($listedDays as $d => $rows): $nDone = count(array_filter($rows, fn ($m) => $m['status'] === 'completed')); ?>
        <div class="slot-day mb-3">
            <div class="slot-day-head">
                <strong><?= $d !== '' ? 'Match day ' . ($dayNo[$d] + 1) . ' · ' . date('l, j F Y', strtotime($d)) : 'Waiting for a new date' ?></strong>
                <span><?= count($rows) ?> match<?= count($rows) === 1 ? '' : 'es' ?><?= $d !== '' ? ' · ' . ($nDone === count($rows) ? 'all played' : $nDone . ' played') : '' ?></span>
            </div>
            <ul class="slot-list">
                <?php foreach ($rows as $m):
                    $h = side_name($m, 'home', $published, $koLabels); $a = side_name($m, 'away', $published, $koLabels);
                    $r = $scores[(int) $m['match_id']] ?? null;
                    $state = ['scheduled' => 'booked', 'postponed' => 'postponed', 'completed' => 'played'][$m['status']]; ?>
                    <li class="fx-row is-<?= $state ?>">
                        <span class="slot-no"><?= $m['match_no'] ?></span>
                        <span class="slot-time"><b><?= format_kickoff($m['kickoff']) ?></b><small><?= e($m['venue'] ?? 'Slot freed') ?></small></span>
                        <span class="slot-match">
                            <span class="adm-cat fx-stage"><?= e(stage_text($m, $comp['format'])) ?></span>
                            <span class="sm-team sm-home"><?= team_crest($m['home_name'], $logos[$m['home_name']] ?? null) ?><span class="sm-name"><?= e($h) ?></span></span>
                            <?php if ($r): [$hs, $as] = $r['home_score_et'] !== null ? [$r['home_score_et'], $r['away_score_et']] : [$r['home_score'], $r['away_score']]; ?>
                                <span class="adm-score"><b><?= $hs ?>–<?= $as ?></b><?= $r['home_pens'] !== null ? '<small>' . $r['home_pens'] . '–' . $r['away_pens'] . ' pens</small>' : ($r['home_score_et'] !== null ? '<small>aet</small>' : '') ?></span>
                            <?php else: ?>
                                <span class="sm-v">v</span>
                            <?php endif; ?>
                            <span class="sm-team"><?= team_crest($m['away_name'], $logos[$m['away_name']] ?? null) ?><span class="sm-name"><?= e($a) ?></span></span>
                        </span>
                        <span class="slot-state"><?= $stateText[$m['status']] ?></span>
                        <span class="fx-act">
                            <?php if ($m['status'] !== 'completed'): ?>
                                <a class="btn btn-sm <?= $m['status'] === 'postponed' ? 'btn-ink' : 'btn-outline-secondary' ?>" href="<?= url('admin/reschedule.php?match=' . $m['match_id']) ?>"><?= $m['status'] === 'postponed' ? 'Reschedule' : 'Postpone' ?></a>
                            <?php endif; ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endforeach; ?>

    <div class="fx-foot">
        <p class="rules-hint mb-0"><i class="bi bi-info-circle me-1"></i>Fixtures of a stage can be deleted only before any of its matches is played<?= $hasKoMatches && $hasGroupMatches ? ', and the knockout bracket goes first' : '' ?>.</p>
        <?php foreach (['knockout' => $hasKoMatches, 'group' => $hasGroupMatches] as $st => $has):
            if (!$has || ($stageInfo[$st]['done'] ?? 0) > 0 || ($st === 'group' && $hasKoMatches)) continue; ?>
            <form method="post" class="d-inline" onsubmit="return confirm('Delete all <?= $st ?> matches of <?= e($cat['name']) ?>? Their slots become free again.')">
                <?= csrf_field() ?><input type="hidden" name="action" value="delete_stage"><input type="hidden" name="stage" value="<?= $st ?>">
                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> Delete <?= $st === 'group' ? ($comp['format'] === 'league' ? 'league' : 'group stage') : 'knockout' ?> fixtures</button>
            </form>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
