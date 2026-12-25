<?php
/**
 * ============================================================================
 *  MODULE 6.0  Match Result and Event Recording
 *  PROGRAM     lk_6001 Record match result           (DFD 6.1, 6.2, 6.3)
 *  SCREEN      Figure 4.13 Record Match Result       USER: Administrator
 * ============================================================================
 *  Opened from admin/results.php (?match=ID). The administrator copies the
 *  score sheet: the goal scorers, the cards and, for a knockout match that
 *  is still level, the penalty shoot-out. The SCORE IS NOT TYPED: it is
 *  worked out from the goals (an own goal counts for the other team), so the
 *  score and the goal list can never disagree. In a knockout match a goal
 *  after full time (2 x half length) is an extra-time goal.
 *  SAVE RESULT checks everything, saves the result, sets the match to
 *  completed and updates the suspensions (D7).
 *  The shared logic (saving, suspensions) is in includes/results.php.
 *
 *  Sections in this file (search for the letter, e.g. "[C2]"):
 *   [A] Load the match, the two squads and the suspended players
 *   [B] Read the form (or the saved result when the page is opened)
 *   [C] Buttons: [C1] delete result, [C2] SAVE RESULT with checks 1 to 5
 *   [D] Score card (score from the goals, extra time, penalties)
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
$fullTime = 2 * (int) $m['half_minutes'];     // last minute of normal time, e.g. 60 for 2 x 30 minutes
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
$f = ['home_pens' => '', 'away_pens' => ''];   // the only scores typed in: the penalty shoot-out
$goals = [];
$cards = [];
if (is_post()) {
    foreach (['home_pens', 'away_pens'] as $k) {
        $f[$k] = input($k);
    }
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
    $f = ['home_pens' => (string) ($m['home_pens'] ?? ''), 'away_pens' => (string) ($m['away_pens'] ?? '')];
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
        if ($why = ko_change_problem($pdo, $m, null, true)) {
            flash('danger', $why);
            redirect('admin/record_result.php?match=' . $id);
        }
        delete_result($pdo, $m);
        flash('success', 'The result of match ' . $m['match_no'] . ' was deleted. The match is scheduled again.');
        redirect('admin/results.php');
    }

    // ---- [C2] SAVE RESULT ----
    if ($action === 'save') {
        // Check 1: every goal and card row has a team, an approved player who is not suspended, and a minute.
        // Check 2: a player gets at most 2 yellow cards and 1 red card in a match.
        $events = [];
        $normal = ['home' => 0, 'away' => 0];   // goals up to full time
        $extra = ['home' => 0, 'away' => 0];    // knockout goals after full time (extra time)
        $firstExtra = null;                     // minute of the first extra-time goal, for the message in check 3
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
                        // The score comes from the goals. An own goal counts for the other team.
                        $for = $r['type'] === 'goal' ? $r['team'] : ($r['team'] === 'home' ? 'away' : 'home');
                        if ($knockout && $minute > $fullTime) {
                            $extra[$for]++;
                            $firstExtra ??= $minute;
                        } else {
                            $normal[$for]++;
                        }
                    } else {
                        $perPlayer[$tp][$r['type']] = ($perPlayer[$tp][$r['type']] ?? 0) + 1;
                        if (($perPlayer[$tp]['yellow'] ?? 0) > 2 || ($perPlayer[$tp]['red'] ?? 0) > 1) {
                            $errors["{$key}_$i"] = 'A player can get at most 2 yellow cards and 1 red card in a match.';
                        }
                    }
                }
            }
        }
        $score = ['home' => $normal['home'], 'away' => $normal['away'], 'home_et' => null, 'away_et' => null, 'home_pens' => null, 'away_pens' => null];

        if ($knockout && !$errors) {
            // Check 3: extra-time goals only when extra time was played
            // (the rules allow it and the match was level at full time).
            $level = $normal['home'] === $normal['away'];
            $useEt = $rules['ko_draw_rule'] === 'et_pens';
            if ($firstExtra !== null && (!$useEt || !$level)) {
                $errors['goals'] = 'A goal is listed at minute ' . $firstExtra . ', after full time (minute ' . $fullTime . '), but '
                                 . (!$useEt ? 'the rules say a drawn match goes straight to penalties, without extra time.' : 'extra time was not played because the match was not level at full time.')
                                 . ' Enter a stoppage-time goal of the second half as minute ' . $fullTime . '.';
            } elseif ($useEt && $level) {
                $score['home_et'] = $normal['home'] + $extra['home'];
                $score['away_et'] = $normal['away'] + $extra['away'];
                $level = $score['home_et'] === $score['away_et'];
            }
            // Check 4: a knockout match that is still level is decided by penalties, which cannot be equal.
            if (!$errors && $level) {
                foreach (['home_pens', 'away_pens'] as $k) {
                    $v = filter_var($f[$k], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 99]]);
                    $v === false ? $errors[$k] = 'Enter the penalty shoot-out score, 0 to 99.' : $score[$k] = $v;
                }
                if (!$errors && $score['home_pens'] === $score['away_pens']) {
                    $errors['home_pens'] = 'Penalty scores cannot be equal: the shoot-out must have a winner.';
                }
            }
        }

        // Check 5 (Module 7.0): the change must not break the knockout bracket.
        if (!$errors && ($why = ko_change_problem($pdo, $m, winner_side($score)))) {
            $errors['goals'] = $why;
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
        if (isset($errors['goals']) && count($errors) > 1) {
            $alert .= ' Please also correct the fields marked in red.';
        }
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
<?php if (!empty($alert)): ?><div class="alert alert-danger"><?= e($alert) ?></div>
<?php elseif ($m['status'] === 'completed' && ($lock = ko_change_problem($pdo, $m, null, true))): ?>
    <div class="alert alert-warning small"><i class="bi bi-lock me-1"></i><?= e($lock) ?></div>
<?php endif; ?>
<?php if ($suspended): ?>
    <div class="alert alert-warning small">
        <i class="bi bi-person-x me-1"></i><strong>Not allowed to play (suspended):</strong>
        <?= e(implode(', ', array_map(fn ($tp) => 'No. ' . $squads[$sideOf[$tp]][$tp]['jersey_no'] . ' ' . $squads[$sideOf[$tp]][$tp]['full_name'] . ' (' . $names[$sideOf[$tp]] . ', ' . strtolower($suspended[$tp]) . ')', array_keys(array_intersect_key($suspended, $sideOf))))) ?>
    </div>
<?php endif; ?>

<form method="post" novalidate id="result-form">
    <?= csrf_field() ?>
    <input type="hidden" name="match" value="<?= $id ?>">

    <!-- ===== [D] Score card: the score is worked out from the goals (page script [G]) ===== -->
    <div class="card mb-4">
        <div class="card-header">Score</div>
        <div class="card-body">
            <div class="d-flex flex-wrap align-items-center justify-content-center gap-3 mb-2">
                <div class="fs-5 fw-bold text-end score-team"><?= e($m['home_name']) ?></div>
                <output class="score-box score-display" id="home-score" aria-label="Home score">0</output>
                <span class="fs-4">–</span>
                <output class="score-box score-display" id="away-score" aria-label="Away score">0</output>
                <div class="fs-5 fw-bold score-team"><?= e($m['away_name']) ?></div>
            </div>
            <div class="form-text text-center mb-0">The score is worked out from the goals below. An own goal counts for the other team.</div>
            <?php if ($knockout): ?>
                <div class="d-flex flex-wrap align-items-center gap-4 border-top pt-3 mt-3">
                    <?php if ($rules['ko_draw_rule'] === 'et_pens'): ?>
                        <div id="et-line" class="d-none">Score after extra time: <strong id="et-score"></strong></div>
                    <?php endif; ?>
                    <div id="pen-line" class="d-flex align-items-center gap-2 d-none">
                        <span class="fw-semibold">Penalty shoot-out</span>
                        <input name="home_pens" class="form-control form-control-sm score-box-sm <?= inv($errors, 'home_pens') ?>" type="number" min="0" max="99" value="<?= e($f['home_pens']) ?>" aria-label="Home penalties">
                        <span>–</span>
                        <input name="away_pens" class="form-control form-control-sm score-box-sm <?= inv($errors, 'away_pens') ?>" type="number" min="0" max="99" value="<?= e($f['away_pens']) ?>" aria-label="Away penalties">
                    </div>
                    <div class="fw-semibold ms-auto" id="winner"></div>
                </div>
                <?php foreach (['home_pens', 'away_pens'] as $k): ?><?= err($errors, $k) ? '<div class="text-danger small mt-2">' . e($errors[$k]) . '</div>' : '' ?><?php endforeach; ?>
                <div class="form-text"><?= $rules['ko_draw_rule'] === 'et_pens'
                    ? 'Knockout rule: a match level at full time goes to extra time, then penalties. Goals after minute ' . $fullTime . ' count as extra time.'
                    : 'Knockout rule: a match level at full time goes straight to penalties.' ?>
                    Enter a stoppage-time goal of the second half as minute <?= $fullTime ?>.</div>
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
                <div class="card-footer bg-white small text-muted" id="goal-count">No goals added: the score is 0 – 0.</div>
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
    const knockout = <?= $knockout ? 'true' : 'false' ?>, useEt = <?= $rules['ko_draw_rule'] === 'et_pens' ? 'true' : 'false' ?>, fullTime = <?= $fullTime ?>;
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
        // The score: goals per team (an own goal counts for the other team).
        // In a knockout match a goal after full time is an extra-time goal.
        const normal = { home: 0, away: 0 }, extra = { home: 0, away: 0 };
        let rows = 0;
        document.querySelectorAll('#goals-table .event-row').forEach(r => {
            const team = r.querySelector('.team-select').value;
            if (!team) return;
            rows++;
            const own = r.querySelector('.type-select').value === 'own_goal';
            const side = own ? (team === 'home' ? 'away' : 'home') : team;
            const minute = parseInt(r.querySelector('.minute').value, 10) || 0;
            (knockout && minute > fullTime ? extra : normal)[side]++;
        });
        document.getElementById('home-score').textContent = normal.home;
        document.getElementById('away-score').textContent = normal.away;
        document.getElementById('goal-count').textContent = rows
            ? rows + ' goal' + (rows > 1 ? 's' : '') + ' listed.' + (extra.home + extra.away ? ' ' + (extra.home + extra.away) + ' in extra time.' : '')
            : 'No goals added: the score is 0 – 0.';

        // Knockout: extra time when level at full time, penalties when still level, then the winner.
        if (knockout) {
            let pair = [normal.home, normal.away];
            const etLine = document.getElementById('et-line');
            const playEt = useEt && pair[0] === pair[1];
            if (etLine) {
                etLine.classList.toggle('d-none', !playEt);
                if (playEt) {
                    pair = [normal.home + extra.home, normal.away + extra.away];
                    document.getElementById('et-score').textContent = pair[0] + ' – ' + pair[1];
                }
            }
            const pens = pair[0] === pair[1];
            document.getElementById('pen-line').classList.toggle('d-none', !pens);
            if (pens) pair = [val('home_pens'), val('away_pens')];
            const w = document.getElementById('winner');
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
