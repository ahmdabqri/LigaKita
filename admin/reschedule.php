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
 *   [B0] Heading band and match board   [G1] Date strip of match days with slots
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
                           h.team_name AS home_name, a.team_name AS away_name, h.logo_path AS home_logo, a.logo_path AS away_logo, h.manager_id AS home_mgr, a.manager_id AS away_mgr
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
    if (isset($_POST['pick_date'])) {
        // A date chip was pressed: show the slots of that date.
        $form['new_date'] = input('pick_date');
        $form['slot_id'] = '';
        $action = 'show';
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
    if ($action === 'postpone') {
        // Postpone only (the reason was missing): no new date is needed.
    } elseif (!$date) {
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

// [G1] Match days from today within the competition that have slots, with how many slots would fit this match.
$days = [];
$s = $pdo->prepare('SELECT slot_date FROM match_slots WHERE competition_id = ? AND slot_date >= ? AND slot_date BETWEEN ? AND ?
                     GROUP BY slot_date ORDER BY slot_date LIMIT 14');
$s->execute([$match['competition_id'], date('Y-m-d'), $match['start_date'], $match['end_date']]);
foreach ($s->fetchAll(PDO::FETCH_COLUMN) as $d) {
    $opts = $d === $form['new_date'] && $options ? $options : slot_options($pdo, $match, $rules, $d, $bracket, $load, $home, $away);
    $days[$d] = count(array_filter($opts, fn ($o) => $o['ok']));
}
$postponed = $match['status'] === 'postponed';
[$reasonNow] = array_pad(explode(' | ', (string) $match['postpone_reason'], 2), 1, '');

$pageTitle = 'Reschedule Match';
$active = 'Fixtures & Brackets';
$crumb = 'Matches / Reschedule Match';
$pageCss = ['assets/css/home.css', 'assets/css/manager.css', 'assets/css/admin.css'];
require __DIR__ . '/../includes/header.php';
?>
<!-- ===== [B0] Heading band ===== -->
<section class="dash-band reg-band">
    <div class="reg-band-main">
        <span class="crest crest-lg crest-new rules-crest" aria-hidden="true"><?= e($match['cat_name']) ?></span>
        <div>
            <p class="dash-kicker">Fixtures &amp; brackets · Match <?= $match['match_no'] ?> · <?= e(stage_text($match, $match['comp_format'])) ?></p>
            <h1 class="dash-title"><?= $postponed ? 'Reschedule match' : 'Postpone or move match' ?></h1>
            <p class="dash-sub"><?= e($match['comp_name']) ?> · <?= e($match['cat_name']) ?> · max <?= (int) $rules['max_per_day'] ?> match<?= $rules['max_per_day'] > 1 ? 'es' : '' ?> per team a day<?= $rules['min_rest'] ? ', ' . (int) $rules['min_rest'] . ' min rest' : '' ?></p>
        </div>
    </div>
    <div class="reg-band-side">
        <span class="reg-status <?= $postponed ? 'st-rejected' : 'st-approved' ?>"><?= $postponed ? 'Postponed' : 'Scheduled' ?></span>
        <a class="btn btn-sm btn-outline-light" href="<?= url('admin/fixtures.php') ?>"><i class="bi bi-arrow-left"></i> All fixtures</a>
    </div>
</section>

<!-- [E] The match on a board -->
<section class="scoreboard res-board rs-board mb-4">
    <div class="sb-head">
        <span class="sb-kicker">Match <?= $match['match_no'] ?></span>
        <span><?= $postponed ? 'Called off' . ($reasonNow !== '' ? ': ' . e($reasonNow) : '') . '. Its slot has been freed for other matches.' : 'Postpone it, or move it straight to a new slot.' ?></span>
    </div>
    <div class="sb-body">
        <div class="sb-team"><?= team_crest($home, $match['home_logo'], 'crest-lg') ?><span><?= e($home) ?></span><small>Home</small></div>
        <div class="sb-centre">
            <?php if ($postponed): ?>
                <div class="rs-pp">P <i>–</i> P</div>
                <div class="sb-note">Postponed · new date to be set</div>
            <?php else: ?>
                <div class="rs-when"><b><?= e(format_kickoff($match['kickoff'])) ?></b><span><?= e(format_day($match['slot_date'])) ?></span></div>
                <div class="sb-note"><i class="bi bi-geo-alt"></i> <?= e($match['venue']) ?></div>
            <?php endif; ?>
        </div>
        <div class="sb-team"><?= team_crest($away, $match['away_logo'], 'crest-lg') ?><span><?= e($away) ?></span><small>Away</small></div>
    </div>
</section>

<form method="post" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="match" value="<?= $id ?>">

    <!-- [F] Reason -->
    <div class="card reg-form mb-4">
        <div class="card-body">
            <h3 class="form-sec"><span class="rs-step">1</span>Why is it postponed?</h3>
            <div class="venue-picks rs-reasons <?= isset($errors['reason']) ? 'has-error' : '' ?>" role="radiogroup" aria-label="Reason for postponement">
                <?php foreach (REASONS as $i => $r): ?>
                    <input class="btn-check" type="radio" name="reason" id="rsn<?= $i ?>" value="<?= e($r) ?>" <?= $form['reason'] === $r ? 'checked' : '' ?>>
                    <label for="rsn<?= $i ?>"><i class="bi bi-check-lg"></i><?= e($r) ?></label>
                <?php endforeach; ?>
            </div>
            <?= isset($errors['reason']) ? '<div class="invalid-feedback d-block">' . e($errors['reason']) . '</div>' : '' ?>
            <label class="form-label mt-3" for="notes">Notes for the teams <span class="text-secondary fw-normal">(optional)</span></label>
            <textarea class="form-control <?= inv($errors, 'notes') ?>" id="notes" name="notes" rows="2" maxlength="200" placeholder="For example: pitch flooded after the evening storm"><?= e($form['notes']) ?></textarea>
            <?= err($errors, 'notes') ?>
        </div>
    </div>

    <!-- [G] New date and slot, with the clash check -->
    <div class="card reg-form mb-4">
        <div class="card-body">
            <h3 class="form-sec"><span class="rs-step">2</span>Choose the new date</h3>
            <?php if ($days): ?>
                <nav class="day-strip" aria-label="Match days with slots">
                    <?php foreach ($days as $d => $fit): $t = strtotime($d); ?>
                        <button class="day-chip <?= $d === $form['new_date'] ? 'active' : '' ?> <?= $fit ? '' : 'is-full' ?>" name="pick_date" value="<?= e($d) ?>" formnovalidate>
                            <span class="dc-dow"><?= date('D', $t) ?></span><b><?= date('j', $t) ?></b><span class="dc-mon"><?= date('M', $t) ?></span>
                            <small><?= $fit ? $fit . ($fit === 1 ? ' slot fits' : ' slots fit') : 'none fit' ?></small>
                        </button>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>
            <div class="rs-date">
                <label class="form-label mb-0" for="new_date">Or any date</label>
                <input class="form-control <?= inv($errors, 'new_date') ?>" type="date" id="new_date" name="new_date" min="<?= date('Y-m-d') ?>" max="<?= e($match['end_date']) ?>" value="<?= e($form['new_date']) ?>">
                <button class="btn btn-ink" name="action" value="show"><i class="bi bi-search"></i> Show slots</button>
            </div>
            <?= err($errors, 'new_date') ?>
            <p class="rules-hint mt-2 mb-0"><i class="bi bi-info-circle me-1"></i>"Fits" counts the slots on that day that pass every check for this match. Add more slots in <a href="<?= url('admin/venues.php?tab=slots') ?>">Venues &amp; Match Slots</a>.</p>

            <?php if ($options): ?>
                <h3 class="form-sec mt-4"><span class="rs-step">3</span>Pick a slot on <?= e(format_day($form['new_date'])) ?></h3>
                <div class="rs-slots">
                    <?php foreach ($options as $sid => $o): $bad = array_column(array_filter($o['checks'], fn ($c) => !$c[0]), 1); ?>
                        <label class="rs-slot <?= $o['ok'] ? 'is-ok' : 'is-bad' ?>">
                            <input class="visually-hidden" type="radio" name="slot_id" value="<?= $sid ?>" <?= $o['ok'] ? '' : 'disabled' ?> <?= (string) $sid === $form['slot_id'] ? 'checked' : '' ?>
                                   data-checks='<?= e(json_encode($o['checks'])) ?>'>
                            <span class="rs-slot-time"><?= e(format_kickoff($o['slot']['kickoff'])) ?></span>
                            <span class="rs-slot-venue"><i class="bi bi-geo-alt"></i><?= e($o['slot']['venue']) ?></span>
                            <?php if ($o['ok']): ?>
                                <span class="rs-fit"><i class="bi bi-check-circle-fill"></i> Fits</span>
                            <?php else: ?>
                                <ul class="rs-why"><?php foreach ($bad as $b): ?><li><?= e($b) ?></li><?php endforeach; ?></ul>
                            <?php endif; ?>
                            <i class="bi bi-check-circle-fill fmt-tick" aria-hidden="true"></i>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?= err($errors, 'slot_id') ?>
                <?php if ($selected): ?>
                    <div class="rs-check" id="clash-panel">
                        <span class="rs-check-title"><i class="bi bi-shield-check"></i> Clash check</span>
                        <ul class="list-unstyled mb-0" id="clash-check">
                            <?php foreach ($selected['checks'] as [$ok, $text]): ?>
                                <li class="<?= $ok ? 'ok' : 'bad' ?>"><i class="bi <?= $ok ? 'bi-check-lg' : 'bi-x-lg' ?>"></i><?= e($text) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php else: ?>
                    <p class="rules-info mt-3 mb-0"><i class="bi bi-exclamation-circle"></i><span>No slot on this day fits the match. Choose another day, or add a slot for it in Venues &amp; Match Slots.</span></p>
                <?php endif; ?>
            <?php elseif (is_post() && $form['new_date'] !== '' && !isset($errors['new_date'])): ?>
                <div class="block-empty mt-3"><i class="bi bi-calendar-x"></i><p>There are no match slots on <?= e(format_date($form['new_date'])) ?>. Add slots for that day in <a href="<?= url('admin/venues.php?tab=slots') ?>">Venues &amp; Match Slots</a>, or choose another date.</p></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="res-actions">
        <div class="form-check form-switch mb-0 me-auto">
            <input class="form-check-input" type="checkbox" role="switch" id="notify" name="notify" value="1" <?= $form['notify'] ? 'checked' : '' ?>>
            <label class="form-check-label" for="notify">E-mail both team managers the new date</label>
        </div>
        <a class="btn btn-outline-secondary" href="<?= url('admin/fixtures.php') ?>">Cancel</a>
        <?php if (!$postponed): ?>
            <button class="btn btn-outline-danger" name="action" value="postpone" onclick="return confirm('Postpone this match and free its slot?')"><i class="bi bi-pause-circle"></i> Postpone only</button>
        <?php endif; ?>
        <button class="btn btn-gold" name="action" value="save" <?= $selected ? '' : 'disabled' ?>><i class="bi bi-calendar-check"></i> Save new date</button>
    </div>
</form>
<script>
// [H] Show the clash check of the slot that is clicked.
document.querySelectorAll('input[name=slot_id]').forEach(r => r.addEventListener('change', () => {
    const list = document.getElementById('clash-check');
    if (!list) return;
    list.innerHTML = '';
    for (const [ok, text] of JSON.parse(r.dataset.checks)) {
        const li = document.createElement('li');
        li.className = ok ? 'ok' : 'bad';
        li.innerHTML = '<i class="bi ' + (ok ? 'bi-check-lg' : 'bi-x-lg') + '"></i>';
        li.append(text);
        list.append(li);
    }
}));
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
