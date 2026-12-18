<?php
/**
 * ============================================================================
 *  MODULE 5.0  Fixture and Bracket Generation
 *  PROGRAM     lk_5002 Reschedule postponed match          (DFD 5.4)
 *  SCREEN      Figure 4.12 Reschedule Postponed Match      USER: Administrator
 * ============================================================================
 *  Opened from the Published fixtures list of admin/fixtures.php (?match=ID).
 *   1. POSTPONE ONLY : marks a scheduled match as postponed and frees its slot
 *                      (used when the new date is not known yet).
 *   2. SHOW SLOTS    : lists the free slots on the new date and runs the
 *                      clash check for each one.
 *   3. SAVE NEW DATE : refuses if any check fails; otherwise moves the match
 *                      to the chosen slot, sets status "scheduled", saves the
 *                      reason and e-mails both team managers if ticked.
 *
 *  Sections in this file (search for the letter, e.g. "[D2]"):
 *   [A] Load the match         [E] Postponed match card
 *   [B] Knockout order limits  [F] Reason card
 *   [C] Free slots + clash     [G] New date and time with the clash check
 *   [D] Buttons: [D1] postpone only, [D2] show slots / save new date
 *   [H] Page script: show the clash check of the clicked slot
 * ============================================================================
 */
require __DIR__ . '/../includes/init.php';
require_login('admin');

/* ----------------------------------------------------------------------------
 *  [A] Load the match (it must belong to a competition the admin can see)
 * ---------------------------------------------------------------------------- */
$id = (int) ($_GET['match'] ?? $_POST['match'] ?? 0);
$s = $pdo->prepare('SELECT m.*, k.name AS cat_name, k.competition_id, c.name AS comp_name, c.format AS comp_format, c.start_date, c.end_date,
                           s.slot_date, s.kickoff, v.name AS venue, g.group_name,
                           h.team_name AS home_name, a.team_name AS away_name, h.manager_id AS home_mgr, a.manager_id AS away_mgr
                      FROM matches m
                      JOIN categories k ON k.category_id = m.category_id
                      JOIN competitions c ON c.competition_id = k.competition_id
                 LEFT JOIN match_slots s ON s.slot_id = m.slot_id
                 LEFT JOIN venues v ON v.venue_id = s.venue_id
                 LEFT JOIN `groups` g ON g.group_id = m.group_id
                 LEFT JOIN teams h ON h.team_id = m.home_team_id
                 LEFT JOIN teams a ON a.team_id = m.away_team_id
                     WHERE m.match_id = ?');
$s->execute([$id]);
$match = $s->fetch();
if (!$match) {
    flash('warning', 'Match not found.');
    redirect('admin/fixtures.php');
}
// Keep the top bar on this match's competition and category.
$_SESSION['ctx_comp'] = (int) $match['competition_id'];
$_SESSION['ctx_cat'] = (int) $match['category_id'];
if ($match['status'] === 'completed') {
    flash('warning', 'Match ' . $match['match_no'] . ' has already been played and cannot be rescheduled.');
    redirect('admin/fixtures.php');
}
$rules = category_rules($pdo, (int) $match['category_id']) ?? ['max_per_day' => 1, 'min_rest' => 0];
$all = category_matches($pdo, (int) $match['category_id']);
$labels = ko_published_labels($pdo, ['format' => $match['comp_format']], ['category_id' => $match['category_id']], $rules, $all);
$home = side_name($match, 'home', $all, $labels);
$away = side_name($match, 'away', $all, $labels);

const REASONS = [
    'Heavy rain, pitch waterlogged',
    'Thunderstorm or lightning',
    'Venue not available',
    'Team request approved by the committee',
    'Referee not available',
    'Other',
];

/* ----------------------------------------------------------------------------
 *  [B] Knockout order: a knockout match must start after the matches that feed it
 *      have ended and end before the match its winner goes to (ko_slot_problem()).
 * ---------------------------------------------------------------------------- */
$bracket = [];   // the knockout matches: [match_id => ['next' => match_id or null, 'slot' => slot or null]]
foreach ($all as $m) {
    if ($m['stage'] !== 'group') {
        $bracket[(int) $m['match_id']] = ['next' => $m['next_match_id'] ? (int) $m['next_match_id'] : null, 'slot' => $m['slot_date'] ? $m : null];
    }
}
$load = group_stage_load($pdo, (int) $match['category_id']);

/* ----------------------------------------------------------------------------
 *  [C] Free slots on a date, each with its clash check (lk_5002 logic)
 *      - the slot must still be free
 *      - neither team may already reach max_per_day matches on that date,
 *        play within min_rest minutes of its other match,
 *        or play at an overlapping time
 *      - knockout matches must stay in round order
 *  Returns [slot_id => ['slot' => ..., 'checks' => [[ok, text], ...], 'ok' => bool]]
 * ---------------------------------------------------------------------------- */
function slot_options(PDO $pdo, array $match, array $rules, string $date, array $bracket, array $load, string $home, string $away): array
{
    $cal = new TeamCalendar((int) $rules['max_per_day'], (int) $rules['min_rest']);
    $cal->loadPublished($pdo, (int) $match['category_id'], (int) $match['match_id']);
    $s = $pdo->prepare('SELECT s.slot_id, s.slot_date, s.kickoff, s.length_min, v.name AS venue, m.match_id AS used_by
                          FROM match_slots s JOIN venues v ON v.venue_id = s.venue_id
                     LEFT JOIN matches m ON m.slot_id = s.slot_id
                         WHERE s.competition_id = ? AND s.slot_date = ?
                      ORDER BY s.kickoff, v.name');
    $s->execute([$match['competition_id'], $date]);
    $out = [];
    foreach ($s->fetchAll() as $slot) {
        if ((int) $slot['used_by'] === (int) $match['match_id']) {
            continue; // the slot the match already has
        }
        $checks = [];
        foreach (['home' => $home, 'away' => $away] as $side => $name) {
            $p = $cal->problem($match[$side . '_team_id'] ? (int) $match[$side . '_team_id'] : null, $slot);
            $checks[] = [$p === null, $p === null ? "$name has no other match at this time" . ($rules['max_per_day'] == 1 ? ' or day' : '') : "$name $p"];
        }
        $checks[] = [!$slot['used_by'], $slot['used_by'] ? 'Slot is already used by another match' : 'Slot is free'];
        if ($match['stage'] === 'group' && $bracket) {
            // A group match must still finish before the knockout stage starts.
            $koStarts = array_filter(array_map(fn ($b) => $b['slot'] ? slot_time($b['slot'])[0] : null, $bracket));
            $okGroup = !$koStarts || slot_time($slot)[1] <= min($koStarts);
            $checks[] = [$okGroup, $okGroup ? 'Ends before the knockout stage starts' : 'Must end before the knockout stage starts'];
        }
        if ($match['stage'] !== 'group') {
            $p = ko_slot_problem($bracket, (int) $match['match_id'], $slot, (int) $rules['max_per_day'], $load, (int) $rules['min_rest']);
            $checks[] = [$p === null, $p === null ? 'Keeps the knockout rounds in order' : 'Knockout: ' . $p];
        }
        $out[$slot['slot_id']] = ['slot' => $slot, 'checks' => $checks, 'ok' => !in_array(false, array_column($checks, 0), true)];
    }
    return $out;
}

/** Send the new date to both team managers. Returns a message saying what happened. */
function notify_managers(PDO $pdo, array $match, array $slot, string $home, string $away, string $reason): string
{
    $s = $pdo->prepare('SELECT full_name, email FROM users WHERE user_id IN (?, ?)');
    $s->execute([$match['home_mgr'] ?? 0, $match['away_mgr'] ?? 0]);
    $sent = $missing = 0;
    foreach ($s->fetchAll() as $u) {
        if (!$u['email']) {
            $missing++;
            continue;
        }
        $body = "Dear {$u['full_name']},\n\nMatch {$match['match_no']} ({$match['cat_name']}), $home v $away, has a new date:\n"
              . format_day($slot['slot_date']) . ', ' . format_kickoff($slot['kickoff']) . " at {$slot['venue']}.\n\nReason: $reason\n\n{$match['comp_name']} committee (LigaKita)";
        // mail() needs a mail server. XAMPP has none until sendmail is set up, so failures are reported, not hidden.
        if (@mail($u['email'], 'New match date: ' . $home . ' v ' . $away, $body)) {
            $sent++;
        }
    }
    if ($sent && !$missing) {
        return ' Both team managers were e-mailed.';
    }
    return ' E-mail sent to ' . $sent . ' manager(s)' . ($missing ? ', ' . $missing . ' have no e-mail address' : '')
         . '. Please also tell the managers by phone or WhatsApp.';
}

/* ----------------------------------------------------------------------------
 *  [D] Handle the buttons
 * ---------------------------------------------------------------------------- */
$form = ['reason' => '', 'notes' => '', 'new_date' => '', 'slot_id' => '', 'notify' => '1'];
if ($match['postpone_reason']) {
    [$form['reason'], $form['notes']] = array_pad(explode(' | ', $match['postpone_reason'], 2), 2, '');
}
$errors = [];
$options = [];
if (is_post()) {
    check_csrf();
    $action = $_POST['action'] ?? '';
    foreach (['reason', 'notes', 'new_date', 'slot_id'] as $k) {
        $form[$k] = input($k);
    }
    $form['notify'] = empty($_POST['notify']) ? '' : '1';
    if ($action !== 'show' && !in_array($form['reason'], REASONS, true)) {
        $errors['reason'] = 'Choose the reason for postponement.';
    }
    if (mb_strlen($form['notes']) > 200) {
        $errors['notes'] = 'Up to 200 characters.';
    }
    $reasonText = $form['reason'] . ($form['notes'] !== '' ? ' | ' . $form['notes'] : '');

    // ---- [D1] POSTPONE ONLY: free the slot, the new date is decided later ----
    if ($action === 'postpone' && !$errors) {
        $pdo->prepare("UPDATE matches SET status = 'postponed', slot_id = NULL, postpone_reason = ? WHERE match_id = ?")->execute([$reasonText, $id]);
        flash('success', "Match {$match['match_no']} ($home v $away) is postponed. Its slot is free again. Choose the new date when it is known.");
        redirect('admin/reschedule.php?match=' . $id);
    }

    // ---- [D2] SHOW SLOTS / SAVE NEW DATE: check the date, then the slot ----
    $date = valid_date($form['new_date']);
    if (!$date) {
        $errors['new_date'] = 'Enter the new date.';
    } elseif ($date < date('Y-m-d')) {
        $errors['new_date'] = 'The new date cannot be in the past.';
    } elseif ($date < $match['start_date'] || $date > $match['end_date']) {
        $errors['new_date'] = 'The date must be within the competition (' . format_date($match['start_date']) . ' to ' . format_date($match['end_date']) . ').';
    } else {
        $options = slot_options($pdo, $match, $rules, $date, $bracket, $load, $home, $away);
    }

    if ($action === 'save' && !$errors) {
        $chosen = $options[(int) $form['slot_id']] ?? null;
        if (!$chosen) {
            $errors['slot_id'] = 'Choose one of the free slots.';
        } elseif (!$chosen['ok']) {
            $errors['slot_id'] = 'This slot fails the clash check. Choose another slot.';
        } else {
            try {
                $pdo->prepare("UPDATE matches SET slot_id = ?, status = 'scheduled', postpone_reason = ? WHERE match_id = ?")
                    ->execute([$chosen['slot']['slot_id'], $reasonText, $id]);
            } catch (PDOException $ex) {
                // The unique key on matches.slot_id stops two matches taking the same slot at the same moment.
                flash('danger', 'That slot was taken just now by another match. Choose another slot.');
                redirect('admin/reschedule.php?match=' . $id);
            }
            $msg = "Match {$match['match_no']} ($home v $away) moved to " . format_day($date) . ', ' . format_kickoff($chosen['slot']['kickoff']) . ' at ' . $chosen['slot']['venue'] . '.';
            if ($form['notify']) {
                $msg .= notify_managers($pdo, $match, $chosen['slot'], $home, $away, $form['reason']);
            }
            flash('success', $msg);
            redirect('admin/fixtures.php');
        }
    }
}
$selected = $options[(int) $form['slot_id']] ?? null;
if (!$selected) {
    foreach ($options as $o) {
        if ($o['ok']) {
            $selected = $o;
            $form['slot_id'] = (string) $o['slot']['slot_id'];
            break;
        }
    }
}

$pageTitle = 'Reschedule Match';
$active = 'Fixtures & Brackets';
$crumb = 'Matches / Reschedule Match';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <h1><?= $match['status'] === 'postponed' ? 'Reschedule Postponed Match' : 'Postpone Match' ?></h1>
    <p>Pick a new free slot. The system checks that neither team already plays at that time<?= $rules['max_per_day'] == 1 ? ' or on that day' : '' ?>.</p>
</div>
<form method="post" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="match" value="<?= $id ?>">
    <div class="row g-4">
        <div class="col-xl-5">
            <!-- [E] Postponed match (left top card) -->
            <div class="card mb-4">
                <div class="card-header">Match</div>
                <div class="card-body">
                    <div class="text-muted small"><?= e($match['cat_name']) ?> · <?= e($match['stage'] === 'group' ? 'Group ' . $match['group_name'] : STAGE_NAMES[$match['stage']]) ?> · Match <?= $match['match_no'] ?></div>
                    <h2 class="h4 fw-bold my-2"><?= e($home) ?> v <?= e($away) ?></h2>
                    <dl class="row mb-0">
                        <dt class="col-5 fw-normal text-muted"><?= $match['status'] === 'postponed' ? 'Original date' : 'Date' ?></dt>
                        <dd class="col-7"><?= $match['slot_date'] ? format_day($match['slot_date']) . ', ' . format_kickoff($match['kickoff']) : 'Not set (slot was freed)' ?></dd>
                        <dt class="col-5 fw-normal text-muted">Venue</dt><dd class="col-7"><?= e($match['venue'] ?? '–') ?></dd>
                        <dt class="col-5 fw-normal text-muted">Status</dt>
                        <dd class="col-7"><span class="badge <?= $match['status'] === 'postponed' ? 'text-bg-dark' : 'text-bg-light border' ?>"><?= ucfirst($match['status']) ?></span></dd>
                    </dl>
                </div>
            </div>
            <!-- [F] Reason (left bottom card) -->
            <div class="card">
                <div class="card-header">Reason</div>
                <div class="card-body">
                    <label class="form-label req" for="reason">Reason for postponement</label>
                    <select class="form-select mb-3 <?= inv($errors, 'reason') ?>" id="reason" name="reason">
                        <option value="">Choose a reason</option>
                        <?php foreach (REASONS as $r): ?><option <?= $form['reason'] === $r ? 'selected' : '' ?>><?= e($r) ?></option><?php endforeach; ?>
                    </select>
                    <?= err($errors, 'reason') ?>
                    <label class="form-label" for="notes">Notes</label>
                    <textarea class="form-control <?= inv($errors, 'notes') ?>" id="notes" name="notes" rows="3" maxlength="200" placeholder="Optional details for the teams"><?= e($form['notes']) ?></textarea>
                    <?= err($errors, 'notes') ?>
                </div>
                <?php if ($match['status'] === 'scheduled'): ?>
                <div class="card-footer bg-white text-end">
                    <button class="btn btn-outline-danger" name="action" value="postpone" onclick="return confirm('Postpone this match and free its slot?')">Postpone Only (new date later)</button>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="col-xl-7">
            <!-- [G] New date and time, with the clash check (right card) -->
            <div class="card">
                <div class="card-header">New date and time</div>
                <div class="card-body">
                    <label class="form-label req" for="new_date">New date</label>
                    <div class="d-flex gap-2 mb-3" style="max-width: 360px">
                        <input class="form-control <?= inv($errors, 'new_date') ?>" type="date" id="new_date" name="new_date" min="<?= date('Y-m-d') ?>" value="<?= e($form['new_date']) ?>">
                        <button class="btn btn-outline-secondary text-nowrap" name="action" value="show">Show Free Slots</button>
                    </div>
                    <?= err($errors, 'new_date') ?>

                    <?php if ($options): ?>
                        <span class="form-label d-block req">Free slots on this date</span>
                        <div class="slot-options mb-3">
                            <?php foreach ($options as $sid => $o): ?>
                                <label class="slot-option <?= $o['ok'] ? '' : 'disabled' ?>">
                                    <input class="form-check-input me-2" type="radio" name="slot_id" value="<?= $sid ?>" <?= $o['ok'] ? '' : 'disabled' ?> <?= (string) $sid === $form['slot_id'] ? 'checked' : '' ?>
                                           data-checks='<?= e(json_encode($o['checks'])) ?>'>
                                    <?= format_kickoff($o['slot']['kickoff']) ?> · <?= e($o['slot']['venue']) ?>
                                    <?php if (!$o['ok']): ?><small class="text-danger ms-2"><?= e(implode('; ', array_column(array_filter($o['checks'], fn ($c) => !$c[0]), 1))) ?></small><?php endif; ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <?= err($errors, 'slot_id') ?>
                        <h6 class="fw-semibold">Clash check</h6>
                        <ul class="check-list list-unstyled" id="clash-check">
                            <?php foreach ($selected['checks'] ?? [] as [$ok, $text]): ?>
                                <li><i class="bi <?= $ok ? 'bi-check-lg' : 'bi-exclamation-circle-fill' ?>"></i><?= e($text) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php elseif (is_post() && !isset($errors['new_date'])): ?>
                        <div class="alert alert-warning">There are no match slots on <?= format_date($form['new_date']) ?>. Add slots for that day in <a href="<?= url('admin/venues.php') ?>">Venues &amp; Match Slots</a>, or choose another date.</div>
                    <?php else: ?>
                        <p class="text-muted small">Choose the new date and press Show Free Slots.</p>
                    <?php endif; ?>

                    <div class="form-check mt-3">
                        <input class="form-check-input" type="checkbox" id="notify" name="notify" value="1" <?= $form['notify'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="notify">Notify both team managers of the new date</label>
                    </div>
                </div>
                <div class="card-footer bg-white text-end">
                    <a class="btn btn-outline-secondary" href="<?= url('admin/fixtures.php') ?>">Cancel</a>
                    <button class="btn btn-primary" name="action" value="save" <?= $options ? '' : 'disabled' ?>>Save New Date</button>
                </div>
            </div>
        </div>
    </div>
</form>
<script>
// [H] Show the clash check of the slot that is clicked.
document.querySelectorAll('input[name=slot_id]').forEach(r => r.addEventListener('change', () => {
    const list = document.getElementById('clash-check');
    list.innerHTML = '';
    for (const [ok, text] of JSON.parse(r.dataset.checks)) {
        const li = document.createElement('li');
        li.innerHTML = '<i class="bi ' + (ok ? 'bi-check-lg' : 'bi-exclamation-circle-fill') + '"></i>';
        li.append(text);
        list.append(li);
    }
}));
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
