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
 *   [C] Prepare the draft preview
 *   [D] Generation settings (top card)
 *   [E] Result message and draft preview
 *   [F] Published fixtures with Postpone / Reschedule links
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

$pageTitle = 'Fixtures and Brackets';
$active = 'Fixtures & Brackets';
$crumb = 'Matches / Fixtures & Brackets';
require __DIR__ . '/../includes/header.php';
$statusBadge = ['scheduled' => 'text-bg-light border', 'postponed' => 'text-bg-dark', 'completed' => 'text-bg-success'];
?>
<div class="page-head">
    <h1>Generate Fixtures</h1>
    <p>The system places every match into a free slot so that no team plays twice at the same time<?= $rules ? ' or more than ' . $rules['max_per_day'] . ' match' . ($rules['max_per_day'] > 1 ? 'es' : '') . ' a day' : '' ?>.</p>
</div>
<?php if (!$comp): need_setup('competition'); elseif (!$cat): need_setup('category'); else: ?>

<!-- [D] Generation settings (Figure 4.11, top card) -->
<form method="post" class="card mb-4" novalidate id="generate-form">
    <div class="card-header">Generation settings · <?= e($cat['name']) ?></div>
    <div class="card-body">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="generate">
        <?php foreach ($blocked as $st => $why): ?>
            <div class="small text-muted mb-2"><i class="bi bi-info-circle me-1"></i><strong><?= e($stages[$st]) ?>:</strong> <?= e($why) ?></div>
        <?php endforeach; ?>
        <?php if (!$venues): ?>
            <div class="alert alert-warning mb-0">This competition has no match slots yet. Create them in <a href="<?= url('admin/venues.php') ?>">Venues &amp; Match Slots</a> first.</div>
        <?php else: ?>
        <div class="row g-3 align-items-start">
            <div class="col-md-4 col-xl-3">
                <label class="form-label req" for="stage">Stage</label>
                <select class="form-select <?= inv($errors, 'stage') ?>" id="stage" name="stage">
                    <?php foreach ($stages as $code => $label): ?>
                        <option value="<?= $code ?>" <?= $form['stage'] === $code ? 'selected' : '' ?> <?= isset($blocked[$code]) ? 'disabled' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= err($errors, 'stage') ?>
            </div>
            <div class="col-md-3 col-xl-2">
                <label class="form-label req" for="first_date">First match date</label>
                <input class="form-control <?= inv($errors, 'first_date') ?>" type="date" id="first_date" name="first_date"
                       min="<?= e($comp['start_date']) ?>" max="<?= e($comp['end_date']) ?>" value="<?= e($form['first_date']) ?>">
                <?= err($errors, 'first_date') ?>
            </div>
            <div class="col-md-5 col-xl-5">
                <span class="form-label d-block req">Venues to use</span>
                <div class="d-flex flex-wrap gap-3">
                    <?php foreach ($venues as $v): ?>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="venues[]" value="<?= $v['venue_id'] ?>" id="v<?= $v['venue_id'] ?>" <?= in_array((int) $v['venue_id'], array_map('intval', $form['venues']), true) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="v<?= $v['venue_id'] ?>"><?= e($v['name']) ?> <small class="text-muted">(<?= $v['n_slot'] ?> slots)</small></label>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?= err($errors, 'venues') ?>
                <?php if ($rules): ?><div class="form-text">Max <?= $rules['max_per_day'] ?> match<?= $rules['max_per_day'] > 1 ? 'es' : '' ?> per team per day<?= $rules['min_rest'] ? ' · at least ' . $rules['min_rest'] . ' min rest between matches' : '' ?></div><?php endif; ?>
            </div>
            <div class="col-xl-2 d-grid align-self-end">
                <button class="btn btn-primary" type="submit" <?= count($blocked) === count($stages) ? 'disabled' : '' ?>><?= $draft ? 'Regenerate' : 'Generate Fixtures' ?></button>
            </div>
        </div>
        <?php endif; ?>
    </div>
</form>

<?php if ($draft): $shown = array_filter($draft['matches'], fn ($m) => $day === '' || ($m['slot']['slot_date'] ?? '') === $day); ?>
<!-- [E] Result message and draft preview (Figure 4.11, bottom card) -->
<div class="alert <?= $draft['unplaced'] ? 'alert-warning' : 'alert-success' ?>">
    <i class="bi <?= $draft['unplaced'] ? 'bi-exclamation-triangle' : 'bi-check-lg' ?> me-1"></i>
    Generated <?= count($draft['matches']) ?> <?= $draft['stage'] === 'group' ? 'group' : 'knockout' ?> matches
    over <?= count($draft['dates']) ?> match day<?= count($draft['dates']) === 1 ? '' : 's' ?>
    (<?= e(implode(', ', array_map(fn ($d) => date('d/m', strtotime($d)), $draft['dates']))) ?>).
    <?php if ($draft['stage'] === 'knockout'): ?>
        <?= $draft['qualifiers'] ?> qualifiers in a bracket of <?= $draft['size'] ?><?= $draft['size'] > $draft['qualifiers'] ? ', so the top ' . ($draft['size'] - $draft['qualifiers']) . ' seed(s) get a bye' : '' ?>.
        The teams are filled in after the group stage (Knockout Progression).
    <?php endif; ?>
    <?= $draft['unplaced'] ? '<strong>' . $draft['unplaced'] . ' match(es) could not be placed</strong>: there are not enough free slots. Add slots in <a href="' . url('admin/venues.php') . '">Venues &amp; Match Slots</a>, then press Regenerate.' : 'No clashes found.' ?>
</div>

<?php if ($editK !== null): $m = $draft['matches'][$editK]; ?>
<form method="post" class="card mb-4 border-primary" id="move-form">
    <div class="card-header">Edit match <?= $editK + 1 ?>: <?= e(draft_side($draft, $editK, 'home', $names)) ?> v <?= e(draft_side($draft, $editK, 'away', $names)) ?></div>
    <div class="card-body row g-3 align-items-end">
        <?= csrf_field() ?><input type="hidden" name="k" value="<?= $editK ?>">
        <div class="col-md-8">
            <label class="form-label" for="slot_id">Move to another free slot</label>
            <select class="form-select" id="slot_id" name="slot_id">
                <?php foreach ($moveOptions as $id => $o): ?>
                    <option value="<?= $id ?>" <?= $o['problem'] ? 'disabled' : '' ?>>
                        <?= format_day($o['slot']['slot_date']) ?>, <?= format_kickoff($o['slot']['kickoff']) ?> · <?= e($o['slot']['venue']) ?><?= $o['problem'] ? ' (not possible: ' . e($o['problem']) . ')' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4 d-flex gap-2 justify-content-end">
            <a class="btn btn-outline-secondary" href="<?= url('admin/fixtures.php') ?>">Cancel</a>
            <?php if ($m['stage'] === 'group'): ?><button class="btn btn-outline-secondary" name="action" value="swap">Swap Home/Away</button><?php endif; ?>
            <button class="btn btn-primary" name="action" value="move" <?= array_filter($moveOptions, fn ($o) => !$o['problem']) ? '' : 'disabled' ?>>Move Match</button>
        </div>
    </div>
</form>
<?php endif; ?>

<div class="card mb-4" id="draft-preview">
    <div class="card-header d-flex flex-wrap align-items-center gap-2">
        <span class="me-auto">Preview (draft, not yet published)</span>
        <form method="get">
            <select name="day" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="Match day">
                <option value="">All match days</option>
                <?php foreach ($draft['dates'] as $i => $d): ?>
                    <option value="<?= $d ?>" <?= $day === $d ? 'selected' : '' ?>>Match day <?= $i + 1 ?> · <?= format_day($d) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>No.</th><th>Date</th><th>Kick-off</th><th>Venue</th><th><?= $draft['stage'] === 'group' ? 'Group' : 'Round' ?></th><th>Home</th><th>Away</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($shown as $k => $m): ?>
                <tr class="<?= $m['slot'] ? '' : 'table-warning' ?> <?= $k === $editK ? 'table-active' : '' ?>">
                    <td><?= $k + 1 ?></td>
                    <td class="text-nowrap"><?= $m['slot'] ? format_day($m['slot']['slot_date']) : '<strong>No free slot</strong>' ?></td>
                    <td><?= format_kickoff($m['slot']['kickoff'] ?? null) ?></td>
                    <td><?= e($m['slot']['venue'] ?? '–') ?></td>
                    <td><?= e($m['stage'] === 'group' ? $m['group_name'] : STAGE_NAMES[$m['stage']]) ?></td>
                    <td><?= e(draft_side($draft, $k, 'home', $names)) ?></td>
                    <td><?= e(draft_side($draft, $k, 'away', $names)) ?></td>
                    <td class="text-end"><a class="btn btn-sm btn-outline-secondary" href="?edit=<?= $k ?>#move-form">Edit</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white d-flex flex-wrap align-items-center gap-2">
        <span class="small text-muted me-auto">Showing <?= count($shown) ?> of <?= count($draft['matches']) ?> matches</span>
        <form method="post" class="d-inline"><?= csrf_field() ?><button class="btn btn-outline-secondary" name="action" value="discard">Discard Draft</button></form>
        <button class="btn btn-outline-secondary" type="submit" form="generate-form">Regenerate</button>
        <form method="post" class="d-inline" onsubmit="return confirm('Publish these fixtures? They will be shown to the teams and the public.')">
            <?= csrf_field() ?><button class="btn btn-primary" name="action" value="publish" <?= $draft['unplaced'] ? 'disabled' : '' ?>><i class="bi bi-megaphone me-1"></i>Publish Fixtures</button>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- [F] Published fixtures, with links to lk_5002 Reschedule -->
<div class="card">
    <div class="card-header">Published fixtures · <?= e($cat['name']) ?> (<?= count($published) ?>)</div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>No.</th><th>Date</th><th>Kick-off</th><th>Venue</th><th>Stage</th><th>Home</th><th>Away</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php if (!$published): ?><tr><td colspan="9" class="text-center text-muted py-4">No fixtures have been published for <?= e($cat['name']) ?> yet.</td></tr><?php endif; ?>
            <?php foreach ($published as $m): ?>
                <tr>
                    <td><?= $m['match_no'] ?></td>
                    <td class="text-nowrap"><?= format_day($m['slot_date']) ?></td>
                    <td><?= format_kickoff($m['kickoff']) ?></td>
                    <td><?= e($m['venue'] ?? '–') ?></td>
                    <td><?= e($m['stage'] === 'group' ? 'Group ' . $m['group_name'] : STAGE_NAMES[$m['stage']]) ?></td>
                    <td><?= e(side_name($m, 'home', $published, $koLabels)) ?></td>
                    <td><?= e(side_name($m, 'away', $published, $koLabels)) ?></td>
                    <td><span class="badge <?= $statusBadge[$m['status']] ?>"><?= ucfirst($m['status']) ?></span></td>
                    <td class="text-end text-nowrap">
                        <?php if ($m['status'] !== 'completed'): ?>
                            <a class="btn btn-sm btn-outline-secondary" href="<?= url('admin/reschedule.php?match=' . $m['match_id']) ?>"><?= $m['status'] === 'postponed' ? 'Reschedule' : 'Postpone' ?></a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($published): ?>
    <div class="card-footer bg-white text-end">
        <?php foreach (['knockout' => $hasKoMatches, 'group' => $hasGroupMatches] as $st => $has): if (!$has) continue; ?>
            <form method="post" class="d-inline" onsubmit="return confirm('Delete all <?= $st ?> matches of <?= e($cat['name']) ?>? This can only be done before any of them is played.')">
                <?= csrf_field() ?><input type="hidden" name="action" value="delete_stage"><input type="hidden" name="stage" value="<?= $st ?>">
                <button class="btn btn-sm btn-outline-danger">Delete <?= $st === 'group' ? 'group stage' : 'knockout' ?> fixtures</button>
            </form>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
