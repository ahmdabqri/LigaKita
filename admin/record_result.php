<?php
/**
 * ============================================================================
 *  MODULE 6.0  Match Result and Event Recording
 *  PROGRAM     lk_6001 Record match result           (DFD 6.1, 6.2, 6.3)
 *  SCREEN      Figure 4.13 Record Match Result       USER: Administrator
 * ============================================================================
 *  Opened from admin/results.php (?match=ID). The administrator copies the
 *  score sheet: the score, extra time and penalties (knockout only), the goal
 *  scorers and the cards. SAVE RESULT checks everything, saves the result,
 *  sets the match to completed and updates the suspensions (D7).
 *  The shared logic (saving, suspensions) is in includes/results.php.
 *
 *  Sections in this file (search for the letter, e.g. "[C2]"):
 *   [A] Load the match, the two squads and the suspended players
 *   [B] Read the form (or the saved result when the page is opened)
 *   [C] Buttons: [C1] delete result, [C2] SAVE RESULT with checks 1 to 5
 *   [D] Score card (score, extra time, penalties)
 *   [E] Goals card
 *   [F] Cards card with the suspension preview
 *   [G] Page script: add / remove rows, player lists, winner and ban preview
 * ============================================================================
 */
require __DIR__ . '/../includes/init.php';
require_login('admin');

/* ----------------------------------------------------------------------------
 *  [A] Load the match, the two squads and the suspended players
 * ---------------------------------------------------------------------------- */
$id = (int) ($_GET['match'] ?? $_POST['match'] ?? 0);
$m = result_match($pdo, $id);
if (!$m) {
    flash('warning', 'Match not found.');
    redirect('admin/results.php');
}
$_SESSION['ctx_comp'] = (int) $m['competition_id'];
$_SESSION['ctx_cat'] = (int) $m['category_id'];
if ($m['status'] !== 'completed' && ($why = result_blocked($m))) {
    flash('warning', $why);
    redirect('admin/results.php');
}
$knockout = $m['stage'] !== 'group';
$rules = category_rules($pdo, (int) $m['category_id']) ?? ['yellow_limit' => 2, 'red_ban' => 1, 'ko_draw_rule' => 'et_pens'];
$teams = ['home' => (int) $m['home_team_id'], 'away' => (int) $m['away_team_id']];
$names = ['home' => $m['home_name'], 'away' => $m['away_name']];
$squads = ['home' => approved_squad($pdo, $teams['home']), 'away' => approved_squad($pdo, $teams['away'])];
$suspended = suspended_for_match($pdo, $m);   // [team_player_id => reason]: may not play in this match
$yellows = yellows_before($pdo, $m);          // yellow cards each player already carries
$sideOf = [];                                 // team_player_id => home / away
foreach ($squads as $side => $list) {
    foreach (array_keys($list) as $tp) {
        $sideOf[$tp] = $side;
    }
}

/* ----------------------------------------------------------------------------
 *  [B] Read the form (or the saved result when the page is opened)
 * ---------------------------------------------------------------------------- */
$f = ['home' => '', 'away' => '', 'et' => false, 'home_et' => '', 'away_et' => '', 'pens' => false, 'home_pens' => '', 'away_pens' => ''];
$goals = [];
$cards = [];
if (is_post()) {
    foreach (['home', 'away', 'home_et', 'away_et', 'home_pens', 'away_pens'] as $k) {
        $f[$k] = input($k);
    }
    $f['et'] = $knockout && isset($_POST['et']);
    $f['pens'] = $knockout && isset($_POST['pens']);
    foreach (['goals' => &$goals, 'cards' => &$cards] as $key => &$list) {
        foreach ((array) ($_POST[$key] ?? []) as $row) {
            $row = array_map(fn ($v) => is_string($v) ? trim($v) : '', (array) $row) + ['team' => '', 'player' => '', 'type' => '', 'minute' => ''];
            if ($row['player'] === '' && $row['minute'] === '') {
                continue; // an empty row that was added but not used
            }
            $list[] = $row;
        }
    }
    unset($list);
} elseif ($m['home_score'] !== null) {
    $f = ['home' => $m['home_score'], 'away' => $m['away_score'], 'et' => $m['home_score_et'] !== null,
          'home_et' => $m['home_score_et'] ?? '', 'away_et' => $m['away_score_et'] ?? '',
          'pens' => $m['home_pens'] !== null, 'home_pens' => $m['home_pens'] ?? '', 'away_pens' => $m['away_pens'] ?? ''];
    foreach (match_events($pdo, $id) as $e) {
        $row = ['team' => $sideOf[(int) $e['team_player_id']] ?? '', 'player' => (string) $e['team_player_id'], 'type' => $e['event_type'], 'minute' => (string) $e['minute']];
        if (in_array($e['event_type'], ['goal', 'own_goal'], true)) {
            $goals[] = $row;
        } else {
            $cards[] = $row;
        }
    }
}

/* ----------------------------------------------------------------------------
 *  [C] Buttons
 * ---------------------------------------------------------------------------- */
$errors = [];
if (is_post()) {
    check_csrf();
    $action = $_POST['action'] ?? '';

    // ---- [C1] DELETE RESULT (entered by mistake): the match is scheduled again ----
    if ($action === 'delete' && $m['status'] === 'completed') {
        delete_result($pdo, $m);
        flash('success', 'The result of match ' . $m['match_no'] . ' was deleted. The match is scheduled again.');
        redirect('admin/results.php');
    }

    // ---- [C2] SAVE RESULT ----
    if ($action === 'save') {
        // Check 1: scores are whole numbers from 0 to 99.
        $num = function (string $k) use (&$errors, $f): ?int {
            $v = filter_var($f[$k], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 99]]);
            if ($v === false) {
                $errors[$k] = 'Enter 0 to 99.';
                return null;
            }
            return $v;
        };
        $score = ['home' => $num('home'), 'away' => $num('away'), 'home_et' => null, 'away_et' => null, 'home_pens' => null, 'away_pens' => null];
        $final = [$score['home'], $score['away']];

        // Check 3: a knockout match that is level must have a winner (extra time and/or penalties).
        if ($knockout && !$errors) {
            $level = $score['home'] === $score['away'];
            $useEt = $rules['ko_draw_rule'] === 'et_pens';
            if ($f['et'] && (!$useEt || !$level)) {
                $errors['et'] = !$useEt ? 'The rules say a drawn match goes straight to penalties, without extra time.' : 'Extra time is only played when the score is level.';
            } elseif ($level && $useEt && !$f['et']) {
                $errors['et'] = 'The score is level: tick Extra time played and enter the score after extra time.';
            }
            if ($f['et'] && empty($errors['et'])) {
                $score['home_et'] = $num('home_et');
                $score['away_et'] = $num('away_et');
                if ($score['home_et'] !== null && $score['away_et'] !== null) {
                    if ($score['home_et'] < $score['home'] || $score['away_et'] < $score['away']) {
                        $errors['home_et'] = 'The score after extra time cannot be lower than the score after normal time.';
                    }
                    $final = [$score['home_et'], $score['away_et']];
                    $level = $score['home_et'] === $score['away_et'];
                }
            }
            if (!$errors) {
                if ($f['pens'] && !$level) {
                    $errors['pens'] = 'A penalty shoot-out is only needed when the score is still level.';
                } elseif ($level && !$f['pens']) {
                    $errors['pens'] = 'The match is still level: tick Penalty shoot-out and enter the penalties.';
                } elseif ($f['pens']) {
                    $score['home_pens'] = $num('home_pens');
                    $score['away_pens'] = $num('away_pens');
                    if ($score['home_pens'] !== null && $score['home_pens'] === $score['away_pens']) {
                        $errors['home_pens'] = 'Penalty scores cannot be equal: the shoot-out must have a winner.';
                    }
                }
            }
        }

        // Check 4: every goal and card row has a team, an approved player who is not suspended, and a minute.
        $events = [];
        $count = ['home' => 0, 'away' => 0];
        $perPlayer = [];
        foreach (['goals' => [$goals, ['goal', 'own_goal']], 'cards' => [$cards, ['yellow', 'red']]] as $key => [$rows, $types]) {
            foreach ($rows as $i => $r) {
                $tp = (int) $r['player'];
                $minute = filter_var($r['minute'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 130]]);
                if (!isset($squads[$r['team']]) || !isset($squads[$r['team']][$tp])) {
                    $errors["{$key}_$i"] = 'Choose the team and an approved player.';
                } elseif (isset($suspended[$tp])) {
                    $errors["{$key}_$i"] = 'No. ' . $squads[$r['team']][$tp]['jersey_no'] . ' is suspended for this match (' . strtolower($suspended[$tp]) . ') and cannot play.';
                } elseif (!in_array($r['type'], $types, true)) {
                    $errors["{$key}_$i"] = 'Choose the type.';
                } elseif ($minute === false) {
                    $errors["{$key}_$i"] = 'Enter the minute, 1 to 130.';
                } else {
                    $events[] = ['team_player_id' => $tp, 'event_type' => $r['type'], 'minute' => $minute];
                    if ($key === 'goals') {
                        // An own goal counts for the other team.
                        $count[$r['type'] === 'goal' ? $r['team'] : ($r['team'] === 'home' ? 'away' : 'home')]++;
                    } else {
                        $perPlayer[$tp][$r['type']] = ($perPlayer[$tp][$r['type']] ?? 0) + 1;
                        if (($perPlayer[$tp]['yellow'] ?? 0) > 2 || ($perPlayer[$tp]['red'] ?? 0) > 1) {
                            $errors["{$key}_$i"] = 'A player can get at most 2 yellow cards and 1 red card in a match.';
                        }
                    }
                }
            }
        }
        // Check 2: the goals of each team must add up to its final score.
        if (!$errors && [$count['home'], $count['away']] !== $final) {
            $errors['goals'] = 'The goals listed (' . $count['home'] . ' – ' . $count['away'] . ') do not match the final score ('
                             . $final[0] . ' – ' . $final[1] . '). Add or remove goals. An own goal counts for the other team.';
        }

        // Save (lk_6001 steps 4 to 6), then show the result and any new suspension (step 8).
        if (!$errors) {
            $wasEdit = $m['status'] === 'completed';
            $bans = save_result($pdo, $m, $score, $events);
            $msg = ($wasEdit ? 'Result updated: ' : 'Result saved: ') . e($m['home_name']) . ' ' . e(score_text(result_match($pdo, $id))) . ' ' . e($m['away_name']) . '.';
            foreach ($bans as $b) {
                $p = $squads[$sideOf[$b['team_player_id']]][$b['team_player_id']];
                $msg .= '<br><i class="bi bi-exclamation-triangle me-1"></i>No. ' . e((string) $p['jersey_no']) . ' ' . e($p['full_name']) . ' ('
                      . e($names[$sideOf[$b['team_player_id']]]) . ') is suspended for the next ' . ($b['banned'] > 1 ? $b['banned'] . ' matches' : 'match')
                      . ($b['reason'] === 'red_card' ? ' (red card).' : ' (' . $rules['yellow_limit'] . ' yellow cards).');
            }
            flash('success', $msg, true);
            redirect('admin/results.php?show=done');
        }
        $alert = $errors['goals'] ?? 'Please correct the fields marked in red.';
    }
}

$pageTitle = 'Record Match Result';
$active = 'Match Results';
$crumb = 'Match Results / Record Result';
require __DIR__ . '/../includes/header.php';

/** One goal or card row. $kind is goals or cards; $i is the row number (or __i__ in the template). */
function event_row(string $kind, string $i, array $r, array $squads, array $names, array $suspended, ?string $error): void
{
    $types = $kind === 'goals' ? ['goal' => 'Goal', 'own_goal' => 'Own goal'] : ['yellow' => 'Yellow', 'red' => 'Red'];
    ?>
    <tr class="event-row">
        <td>
            <select name="<?= $kind ?>[<?= $i ?>][team]" class="form-select form-select-sm team-select <?= $error ? 'is-invalid' : '' ?>" aria-label="Team">
                <option value="">Team</option>
                <?php foreach ($names as $side => $name): ?>
                    <option value="<?= $side ?>" <?= $r['team'] === $side ? 'selected' : '' ?>><?= e($name) ?></option>
                <?php endforeach; ?>
            </select>
        </td>
        <td>
            <select name="<?= $kind ?>[<?= $i ?>][player]" class="form-select form-select-sm player-select <?= $error ? 'is-invalid' : '' ?>" aria-label="Player" data-value="<?= e($r['player']) ?>">
                <option value="">Player</option>
                <?php foreach ($squads[$r['team']] ?? [] as $tp => $p): ?>
                    <option value="<?= $tp ?>" <?= (string) $tp === $r['player'] ? 'selected' : '' ?> <?= isset($suspended[$tp]) ? 'disabled' : '' ?>>No. <?= $p['jersey_no'] ?> <?= e($p['full_name']) ?><?= isset($suspended[$tp]) ? ' (suspended)' : '' ?></option>
                <?php endforeach; ?>
            </select>
        </td>
        <td>
            <select name="<?= $kind ?>[<?= $i ?>][type]" class="form-select form-select-sm type-select" aria-label="Type">
                <?php foreach ($types as $k => $label): ?>
                    <option value="<?= $k ?>" <?= $r['type'] === $k ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </td>
        <td style="width: 90px"><input name="<?= $kind ?>[<?= $i ?>][minute]" class="form-control form-control-sm minute" type="number" min="1" max="130" placeholder="Min" value="<?= e($r['minute']) ?>" aria-label="Minute"></td>
        <td class="text-end" style="width: 44px"><button type="button" class="btn btn-sm btn-outline-secondary remove-row" aria-label="Remove row"><i class="bi bi-x-lg"></i></button></td>
    </tr>
    <?php if ($error): ?><tr class="row-error"><td colspan="5" class="pt-0 border-0"><div class="small text-danger"><?= e($error) ?></div></td></tr><?php endif;
}
$stageText = $m['stage'] === 'group' ? 'Group ' . $m['group_name'] : STAGE_NAMES[$m['stage']];
$blank = ['team' => '', 'player' => '', 'type' => '', 'minute' => ''];
?>
<div class="page-head">
    <h1>Record Match Result</h1>
    <p><?= e($m['cat_name'] . ' · ' . $stageText . ' · Match ' . $m['match_no'] . ' · ' . format_day($m['slot_date']) . ', ' . format_kickoff($m['kickoff']) . ' · ' . $m['venue']) ?></p>
</div>
<?php if (!empty($alert)): ?><div class="alert alert-danger"><?= e($alert) ?></div><?php endif; ?>
<?php if ($suspended): ?>
    <div class="alert alert-warning small">
        <i class="bi bi-person-x me-1"></i><strong>Not allowed to play (suspended):</strong>
        <?= e(implode(', ', array_map(fn ($tp) => 'No. ' . $squads[$sideOf[$tp]][$tp]['jersey_no'] . ' ' . $squads[$sideOf[$tp]][$tp]['full_name'] . ' (' . $names[$sideOf[$tp]] . ', ' . strtolower($suspended[$tp]) . ')', array_keys(array_intersect_key($suspended, $sideOf))))) ?>
    </div>
<?php endif; ?>

<form method="post" novalidate id="result-form">
    <?= csrf_field() ?>
    <input type="hidden" name="match" value="<?= $id ?>">

    <!-- ===== [D] Score card (score, extra time, penalties) ===== -->
    <div class="card mb-4">
        <div class="card-header">Score</div>
        <div class="card-body">
            <div class="d-flex flex-wrap align-items-center justify-content-center gap-3 mb-3">
                <div class="fs-5 fw-bold text-end score-team"><?= e($m['home_name']) ?></div>
                <input name="home" id="home" class="form-control score-box <?= inv($errors, 'home') ?>" type="number" min="0" max="99" value="<?= e((string) $f['home']) ?>" aria-label="Home score">
                <span class="fs-4">–</span>
                <input name="away" id="away" class="form-control score-box <?= inv($errors, 'away') ?>" type="number" min="0" max="99" value="<?= e((string) $f['away']) ?>" aria-label="Away score">
                <div class="fs-5 fw-bold score-team"><?= e($m['away_name']) ?></div>
            </div>
            <?php if (isset($errors['home']) || isset($errors['away'])): ?><div class="text-danger small text-center mb-2">Enter both scores, 0 to 99.</div><?php endif; ?>
            <?php if ($knockout): ?>
                <div class="d-flex flex-wrap align-items-center gap-3 border-top pt-3">
                    <?php if ($rules['ko_draw_rule'] === 'et_pens'): ?>
                    <div class="form-check mb-0">
                        <input class="form-check-input" type="checkbox" id="et" name="et" value="1" <?= $f['et'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="et">Extra time played</label>
                    </div>
                    <div class="d-flex align-items-center gap-2 et-fields">
                        <span class="small fw-semibold">Score after extra time</span>
                        <input name="home_et" class="form-control form-control-sm score-box-sm <?= inv($errors, 'home_et') ?>" type="number" min="0" max="99" value="<?= e((string) $f['home_et']) ?>" aria-label="Home score after extra time">
                        <input name="away_et" class="form-control form-control-sm score-box-sm <?= inv($errors, 'away_et') ?>" type="number" min="0" max="99" value="<?= e((string) $f['away_et']) ?>" aria-label="Away score after extra time">
                    </div>
                    <?php endif; ?>
                    <div class="form-check mb-0 ms-lg-3">
                        <input class="form-check-input" type="checkbox" id="pens" name="pens" value="1" <?= $f['pens'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="pens">Penalty shoot-out</label>
                    </div>
                    <div class="d-flex align-items-center gap-2 pen-fields">
                        <input name="home_pens" class="form-control form-control-sm score-box-sm <?= inv($errors, 'home_pens') ?>" type="number" min="0" max="99" value="<?= e((string) $f['home_pens']) ?>" aria-label="Home penalties">
                        <input name="away_pens" class="form-control form-control-sm score-box-sm <?= inv($errors, 'away_pens') ?>" type="number" min="0" max="99" value="<?= e((string) $f['away_pens']) ?>" aria-label="Away penalties">
                    </div>
                    <div class="fw-semibold ms-auto" id="winner"></div>
                </div>
                <?php foreach (['et', 'home_et', 'pens', 'home_pens'] as $k): ?><?= err($errors, $k) ? '<div class="text-danger small mt-2">' . e($errors[$k]) . '</div>' : '' ?><?php endforeach; ?>
                <div class="form-text"><?= $rules['ko_draw_rule'] === 'et_pens' ? 'Knockout rule: a drawn match goes to extra time, then penalties.' : 'Knockout rule: a drawn match goes straight to penalties.' ?></div>
            <?php else: ?>
                <div class="form-text text-center">Group match: extra time and penalties are not used. A draw is allowed.</div>
            <?php endif; ?>
        </div>
    </div>

    <div class="row g-4">
        <!-- ===== [E] Goals card ===== -->
        <div class="col-12">
            <div class="card h-100">
                <div class="card-header d-flex align-items-center justify-content-between">Goals
                    <button type="button" class="btn btn-sm btn-outline-secondary add-row" data-kind="goals"><i class="bi bi-plus-lg me-1"></i>Add goal</button>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0" id="goals-table">
                        <thead><tr><th>Team</th><th>Player</th><th>Type</th><th>Minute</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($goals as $i => $r) { event_row('goals', (string) $i, $r, $squads, $names, $suspended, $errors["goals_$i"] ?? null); } ?>
                        </tbody>
                    </table>
                </div>
                <div class="card-footer bg-white small text-muted" id="goal-count"></div>
            </div>
        </div>

        <!-- ===== [F] Cards card with the suspension preview ===== -->
        <div class="col-12">
            <div class="card h-100">
                <div class="card-header d-flex align-items-center justify-content-between">Cards
                    <button type="button" class="btn btn-sm btn-outline-secondary add-row" data-kind="cards"><i class="bi bi-plus-lg me-1"></i>Add card</button>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0" id="cards-table">
                        <thead><tr><th>Team</th><th>Player</th><th>Card</th><th>Minute</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($cards as $i => $r) { event_row('cards', (string) $i, $r, $squads, $names, $suspended, $errors["cards_$i"] ?? null); } ?>
                        </tbody>
                    </table>
                </div>
                <div class="card-footer bg-white small">
                    <div id="ban-preview" class="text-muted">Rules: a ban after <?= (int) $rules['yellow_limit'] ?> yellow card<?= $rules['yellow_limit'] > 1 ? 's' : '' ?>; a red card bans for <?= (int) $rules['red_ban'] ?> match<?= $rules['red_ban'] > 1 ? 'es' : '' ?>.</div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4">
        <span>
            <?php if ($m['status'] === 'completed'): ?>
                <button class="btn btn-outline-danger" name="action" value="delete" formnovalidate onclick="return confirm('Delete this result? The match will be scheduled again and the suspensions recalculated.')">Delete result</button>
            <?php endif; ?>
        </span>
        <span>
            <a class="btn btn-outline-secondary" href="<?= url('admin/results.php') ?>">Cancel</a>
            <button class="btn btn-primary" name="action" value="save">Save Result</button>
        </span>
    </div>
</form>

<template id="row-goals"><?php event_row('goals', '__i__', $blank, $squads, $names, $suspended, null); ?></template>
<template id="row-cards"><?php event_row('cards', '__i__', $blank, $squads, $names, $suspended, null); ?></template>

<!-- ===== [G] Page script: add / remove rows, player lists, winner and ban preview ===== -->
<script>
(() => {
    const squads = <?= json_encode(array_map(fn ($l) => array_map(fn ($p) => ['id' => $p['team_player_id'], 'label' => 'No. ' . $p['jersey_no'] . ' ' . $p['full_name']], array_values($l)), $squads), JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    const suspended = <?= json_encode((object) $suspended, JSON_HEX_TAG) ?>;
    const carried = <?= json_encode((object) $yellows) ?>;        // yellow cards each player already has
    const names = <?= json_encode($names, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    const limit = <?= (int) $rules['yellow_limit'] ?>, redBan = <?= (int) $rules['red_ban'] ?>;
    const form = document.getElementById('result-form');
    let next = 1000;

    // Fill the player list of a row with the squad of the chosen team.
    function fillPlayers(row) {
        const team = row.querySelector('.team-select').value;
        const sel = row.querySelector('.player-select');
        const keep = sel.value || sel.dataset.value;
        sel.innerHTML = '<option value="">Player</option>';
        (squads[team] || []).forEach(p => {
            const o = new Option(p.label + (suspended[p.id] ? ' (suspended)' : ''), p.id);
            o.disabled = !!suspended[p.id];
            o.selected = String(p.id) === keep;
            sel.add(o);
        });
    }

    document.querySelectorAll('.add-row').forEach(btn => btn.addEventListener('click', () => {
        const kind = btn.dataset.kind;
        const html = document.getElementById('row-' + kind).innerHTML.replaceAll('__i__', next++);
        document.querySelector('#' + kind + '-table tbody').insertAdjacentHTML('beforeend', html);
        update();
    }));
    form.addEventListener('click', ev => {
        const b = ev.target.closest('.remove-row');
        if (!b) return;
        const tr = b.closest('tr');
        if (tr.nextElementSibling && tr.nextElementSibling.classList.contains('row-error')) tr.nextElementSibling.remove();
        tr.remove();
        update();
    });
    form.addEventListener('change', ev => {
        if (ev.target.classList.contains('team-select')) fillPlayers(ev.target.closest('tr'));
        update();
    });
    form.addEventListener('input', update);

    const val = n => { const el = form.elements[n]; return el && el.value !== '' ? parseInt(el.value, 10) : null; };
    function update() {
        // Goals per team (an own goal counts for the other team).
        const g = { home: 0, away: 0 };
        document.querySelectorAll('#goals-table .event-row').forEach(r => {
            const team = r.querySelector('.team-select').value;
            if (!team || !r.querySelector('.player-select').value) return;
            const own = r.querySelector('.type-select').value === 'own_goal';
            g[own ? (team === 'home' ? 'away' : 'home') : team]++;
        });
        const et = form.elements.et && form.elements.et.checked;
        const target = et ? [val('home_et'), val('away_et')] : [val('home'), val('away')];
        const gc = document.getElementById('goal-count');
        gc.textContent = 'Goals listed: ' + g.home + ' – ' + g.away + (target[0] !== null && target[1] !== null ? ' (final score ' + target[0] + ' – ' + target[1] + ')' : '');
        gc.className = 'card-footer bg-white small ' + (target[0] !== null && (g.home !== target[0] || g.away !== target[1]) ? 'text-danger' : 'text-muted');

        // Extra time and penalty fields only when they are ticked.
        document.querySelectorAll('.et-fields').forEach(el => el.style.visibility = et ? 'visible' : 'hidden');
        const pens = form.elements.pens && form.elements.pens.checked;
        document.querySelectorAll('.pen-fields').forEach(el => el.style.visibility = pens ? 'visible' : 'hidden');
        const w = document.getElementById('winner');
        if (w) {
            let pair = pens ? [val('home_pens'), val('away_pens')] : target;
            w.textContent = pair[0] !== null && pair[1] !== null && pair[0] !== pair[1] ? 'Winner: ' + names[pair[0] > pair[1] ? 'home' : 'away'] : '';
        }

        // Which players will be suspended for the next match.
        const count = {}, red = {}, label = {};
        document.querySelectorAll('#cards-table .event-row').forEach(r => {
            const p = r.querySelector('.player-select');
            if (!p.value) return;
            label[p.value] = p.options[p.selectedIndex].text + ' (' + names[r.querySelector('.team-select').value] + ')';
            if (r.querySelector('.type-select').value === 'red') red[p.value] = true; else count[p.value] = (count[p.value] || 0) + 1;
        });
        const msgs = [];
        Object.keys(label).forEach(id => {
            if (red[id]) msgs.push(label[id] + ' will be suspended for ' + (redBan > 1 ? redBan + ' matches' : 'the next match') + ' (red card).');
            else if ((carried[id] || 0) + (count[id] || 0) >= limit) msgs.push(label[id] + ' will be suspended for the next match (' + limit + ' yellow cards).');
        });
        const bp = document.getElementById('ban-preview');
        bp.dataset.rules ??= bp.textContent;
        bp.className = msgs.length ? 'text-danger' : 'text-muted';
        bp.textContent = msgs.length ? '' : bp.dataset.rules;
        msgs.forEach(t => { const d = document.createElement('div'); d.textContent = '(!) ' + t; bp.appendChild(d); });
    }
    update();
})();
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
