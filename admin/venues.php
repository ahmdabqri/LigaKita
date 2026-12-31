<?php
/**
 * ============================================================================
 *  MODULE 3.0  Venue and Match Slot Management
 *  PROGRAM     lk_3001 Manage venues and match slots         (DFD 3.1, 3.2)
 *  SCREEN      Figure 4.6 Venues and Match Slots             USER: Administrator
 * ============================================================================
 *  Venues are shared by all competitions. Match slots belong to the
 *  competition chosen in the top bar, and the fixture generator
 *  (Module 5.0, lk_5001) only places matches into these slots.
 *
 *  The page has two tabs: Venues (DFD 3.1) and Match Slots (DFD 3.2).
 *
 *  Sections in this file (search for the letter, e.g. "[B]"):
 *   [A] Small time helpers
 *   [B] Form actions: [B1] venues (DFD 3.1), [B2] match slots (DFD 3.2)
 *   [C] Data for the page and the open tab
 *   [B0] Heading band and tab bar
 *   [F] Venues tab: venue cards
 *   [D] Venues tab: venue form (under the cards)
 *   [G] Match Slots tab: match days and the slots of the chosen day
 *   [E] Match Slots tab: Add Match Slots form (under the slots)
 *   [H] Page script: tabs and live preview of kick-off times
 * ============================================================================
 */
require __DIR__ . '/../includes/init.php';
require_login('admin');
handle_context_switch($pdo);
$comp = current_competition($pdo);

/* ----------------------------------------------------------------------------
 *  [A] Small time helpers
 * ---------------------------------------------------------------------------- */
/** Minutes after midnight for a HH:MM or HH:MM:SS time. */
function to_minutes(string $time): int
{
    [$h, $m] = array_map('intval', explode(':', $time));
    return $h * 60 + $m;
}

/** 8:00 am style time for display. */
function format_time(string $time): string
{
    return date('g:i a', strtotime($time));
}

$editVenue = (int) ($_GET['edit_venue'] ?? $_POST['venue_id'] ?? 0);
$venueForm = ['name' => '', 'town' => ''];
$slotForm = ['slot_venue' => '', 'slot_date' => $comp['start_date'] ?? '', 'first_kickoff' => '08:00', 'length_min' => '90', 'n_slots' => '2'];
$venueErrors = $slotErrors = [];
// Keep the last slot settings so the next venue or match day is quicker to add.
if (isset($_SESSION['slot_form']) && ($_SESSION['slot_form']['competition_id'] ?? 0) == ($comp['competition_id'] ?? -1)) {
    $slotForm = array_merge($slotForm, array_intersect_key($_SESSION['slot_form'], $slotForm));
}

if ($editVenue) {
    $stmt = $pdo->prepare('SELECT name, town FROM venues WHERE venue_id = ?');
    $stmt->execute([$editVenue]);
    if ($row = $stmt->fetch()) {
        $venueForm = ['name' => $row['name'], 'town' => (string) $row['town']];
    } else {
        $editVenue = 0;
    }
}

/* ----------------------------------------------------------------------------
 *  [B] Form actions (POST)
 * ---------------------------------------------------------------------------- */
if (is_post()) {
    check_csrf();
    $action = $_POST['action'] ?? '';

    // ---- [B1] DFD 3.1 Add, edit or delete a venue ----
    if ($action === 'save_venue') {
        $venueForm = ['name' => input('name'), 'town' => input('town')];
        if ($venueForm['name'] === '' || mb_strlen($venueForm['name']) > 100) {
            $venueErrors['name'] = 'Venue name is required (up to 100 characters).';
        } else {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM venues WHERE name = ? AND venue_id <> ?');
            $stmt->execute([$venueForm['name'], $editVenue]);
            if ($stmt->fetchColumn() > 0) {
                $venueErrors['name'] = 'A venue with this name already exists.';
            }
        }
        if (mb_strlen($venueForm['town']) > 50) {
            $venueErrors['town'] = 'Up to 50 characters.';
        }
        if (!$venueErrors) {
            $town = $venueForm['town'] === '' ? null : $venueForm['town'];
            if ($editVenue) {
                $pdo->prepare('UPDATE venues SET name = ?, town = ? WHERE venue_id = ?')->execute([$venueForm['name'], $town, $editVenue]);
                flash('success', 'Venue ' . $venueForm['name'] . ' updated.');
            } else {
                $pdo->prepare('INSERT INTO venues (name, town) VALUES (?, ?)')->execute([$venueForm['name'], $town]);
                flash('success', 'Venue ' . $venueForm['name'] . ' added. You can now create its match slots.');
            }
            redirect('admin/venues.php?tab=venues');
        }
    }

    if ($action === 'delete_venue') {
        $id = (int) ($_POST['id'] ?? 0);
        // A venue can go while none of its slots holds a match; its free slots are deleted with it.
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM match_slots s JOIN matches m ON m.slot_id = s.slot_id WHERE s.venue_id = ?');
        $stmt->execute([$id]);
        if ($stmt->fetchColumn() > 0) {
            flash('danger', 'This venue has slots booked by matches, so it cannot be deleted.');
        } else {
            $pdo->prepare('DELETE FROM match_slots WHERE venue_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM venues WHERE venue_id = ?')->execute([$id]);
            flash('success', 'Venue and its free slots deleted.');
        }
        redirect('admin/venues.php?tab=venues');
    }

    // ---- [B2] DFD 3.2 Generate match slots for one venue and match day, delete slots ----
    if ($action === 'generate' && $comp) {
        foreach (array_keys($slotForm) as $k) {
            $slotForm[$k] = input($k);
        }
        $venueId = (int) $slotForm['slot_venue'];
        $stmt = $pdo->prepare('SELECT name FROM venues WHERE venue_id = ?');
        $stmt->execute([$venueId]);
        $venueName = $stmt->fetchColumn();
        if (!$venueName) {
            $slotErrors['slot_venue'] = 'Choose a venue.';
        }
        $date = valid_date($slotForm['slot_date']);
        if (!$date) {
            $slotErrors['slot_date'] = 'Enter the match date.';
        } elseif ($date < $comp['start_date'] || $date > $comp['end_date']) {
            $slotErrors['slot_date'] = 'The date must be within the competition (' . format_date($comp['start_date']) . ' to ' . format_date($comp['end_date']) . ').';
        }
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $slotForm['first_kickoff'])) {
            $slotErrors['first_kickoff'] = 'Choose the first kick-off time.';
        }
        $length = filter_var($slotForm['length_min'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 30, 'max_range' => 180]]);
        if ($length === false) {
            $slotErrors['length_min'] = 'Enter a number from 30 to 180.';
        }
        $count = filter_var($slotForm['n_slots'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10]]);
        if ($count === false) {
            $slotErrors['n_slots'] = 'Enter a number from 1 to 10.';
        }
        if (!$slotErrors && to_minutes($slotForm['first_kickoff']) + $count * $length > 24 * 60) {
            $slotErrors['n_slots'] = 'The last slot would end after midnight. Use fewer slots or an earlier kick-off.';
        }

        if (!$slotErrors) {
            // A new slot is skipped if it overlaps any slot already at this venue on this date
            // (in any competition), so the same pitch is never booked twice.
            $overlap = $pdo->prepare('SELECT COUNT(*) FROM match_slots WHERE venue_id = ? AND slot_date = ?
                                         AND kickoff < ? AND ADDTIME(kickoff, SEC_TO_TIME(length_min * 60)) > ?');
            $insert = $pdo->prepare('INSERT INTO match_slots (competition_id, venue_id, slot_date, kickoff, length_min) VALUES (?, ?, ?, ?, ?)');
            $made = 0;
            $skipped = [];
            $time = to_minutes($slotForm['first_kickoff']);
            $pdo->beginTransaction();
            for ($i = 0; $i < $count; $i++, $time += $length) {
                $start = sprintf('%02d:%02d:00', intdiv($time, 60), $time % 60);
                $end = $time + $length >= 24 * 60 ? '24:00:00' : sprintf('%02d:%02d:00', intdiv($time + $length, 60), ($time + $length) % 60);
                $overlap->execute([$venueId, $date, $end, $start]);
                if ($overlap->fetchColumn() > 0) {
                    $skipped[] = format_time($start);
                    continue;
                }
                $insert->execute([$comp['competition_id'], $venueId, $date, $start, $length]);
                $made++;
            }
            $pdo->commit();
            $_SESSION['slot_form'] = $slotForm + ['competition_id' => $comp['competition_id']];

            $msg = $made . ' match slot' . ($made === 1 ? '' : 's') . ' created at ' . $venueName . ' on ' . format_date($date) . '.';
            if ($skipped) {
                $msg .= ' Skipped ' . implode(', ', $skipped) . ' because the venue is already used at that time.';
            }
            flash($made ? 'success' : 'warning', $msg);
            redirect('admin/venues.php?tab=slots&date=' . $date);
        }
    }

    if ($action === 'delete_slot' && $comp) {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM matches WHERE slot_id = ?');
        $stmt->execute([$id]);
        if ($stmt->fetchColumn() > 0) {
            flash('danger', 'This slot is booked by a match and cannot be deleted.');
        } else {
            $pdo->prepare('DELETE FROM match_slots WHERE slot_id = ? AND competition_id = ?')->execute([$id, $comp['competition_id']]);
            flash('success', 'Match slot deleted.');
        }
        redirect('admin/venues.php?tab=slots&date=' . urlencode((string) ($_POST['date'] ?? '')));
    }

    if ($action === 'delete_free_day' && $comp) {
        $date = valid_date((string) ($_POST['date'] ?? ''));
        if ($date) {
            $stmt = $pdo->prepare('DELETE FROM match_slots WHERE competition_id = ? AND slot_date = ?
                                     AND slot_id NOT IN (SELECT slot_id FROM matches WHERE slot_id IS NOT NULL)');
            $stmt->execute([$comp['competition_id'], $date]);
            flash('success', $stmt->rowCount() . ' free slot(s) on ' . format_date($date) . ' deleted.');
        }
        redirect('admin/venues.php?tab=slots');
    }
}

/* ----------------------------------------------------------------------------
 *  [C] Data for the page and the open tab
 * ---------------------------------------------------------------------------- */
$venues = $pdo->query('SELECT v.*, (SELECT COUNT(*) FROM match_slots s WHERE s.venue_id = v.venue_id) AS n_slot,
                              (SELECT COUNT(*) FROM match_slots s JOIN matches m ON m.slot_id = s.slot_id WHERE s.venue_id = v.venue_id) AS n_booked
                         FROM venues v ORDER BY v.name')->fetchAll();

$days = $slots = [];
$summary = ['total' => 0, 'free' => 0, 'days' => 0];
$selDate = null;
if ($comp) {
    $stmt = $pdo->prepare('SELECT s.slot_date, COUNT(*) AS n, SUM(m.match_id IS NULL) AS n_free
                             FROM match_slots s LEFT JOIN matches m ON m.slot_id = s.slot_id
                            WHERE s.competition_id = ? GROUP BY s.slot_date ORDER BY s.slot_date');
    $stmt->execute([$comp['competition_id']]);
    $days = $stmt->fetchAll();
    foreach ($days as $d) {
        $summary['total'] += $d['n'];
        $summary['free'] += $d['n_free'];
    }
    $summary['days'] = count($days);

    $dates = array_column($days, 'slot_date');
    $selDate = in_array($_GET['date'] ?? '', $dates, true) ? $_GET['date'] : ($dates[0] ?? null);
    if ($selDate) {
        $stmt = $pdo->prepare('SELECT s.*, v.name AS venue_name, m.match_id, m.status AS match_status, k.name AS cat_name,
                                      h.team_name AS home, a.team_name AS away
                                 FROM match_slots s
                                 JOIN venues v ON v.venue_id = s.venue_id
                            LEFT JOIN matches m ON m.slot_id = s.slot_id
                            LEFT JOIN categories k ON k.category_id = m.category_id
                            LEFT JOIN teams h ON h.team_id = m.home_team_id
                            LEFT JOIN teams a ON a.team_id = m.away_team_id
                                WHERE s.competition_id = ? AND s.slot_date = ?
                             ORDER BY s.kickoff, v.name');
        $stmt->execute([$comp['competition_id'], $selDate]);
        $slots = $stmt->fetchAll();
    }
}

// Open tab: the one asked for; else the tab of the form being edited or with errors;
// else Venues while there is no venue yet, Match Slots after that.
$tab = $_GET['tab'] ?? '';
if ($venueErrors || $editVenue) {
    $tab = 'venues';
} elseif ($slotErrors || isset($_GET['date'])) {
    $tab = 'slots';
}
if (!in_array($tab, ['venues', 'slots'], true)) {
    $tab = $venues ? 'slots' : 'venues';
}

$booked = $summary['total'] - $summary['free'];
$pct = $summary['total'] ? round($booked / $summary['total'] * 100) : 0;

$pageTitle = 'Venues and Match Slots';
$active = 'Venues & Match Slots';
$crumb = 'Competition Setup / Venues & Match Slots';
$pageCss = ['assets/css/home.css', 'assets/css/manager.css', 'assets/css/admin.css'];
require __DIR__ . '/../includes/header.php';
?>
<!-- ===== [B0] Heading band and tab bar ===== -->
<section class="dash-band reg-band">
    <div class="reg-band-main">
        <span class="crest crest-lg crest-new" aria-hidden="true"><i class="bi bi-geo-alt"></i></span>
        <div>
            <p class="dash-kicker">Competition setup · Venues and match slots</p>
            <h1 class="dash-title"><?= $comp ? e($comp['name']) : 'Venues and Match Slots' ?></h1>
            <p class="dash-sub">Add the pitches you can use, then create the kick-off slots that fixtures are placed into.</p>
        </div>
    </div>
    <?php if ($comp): ?>
        <div class="adm-progress" id="slot-progress">
            <span class="nm-kicker">Match slots</span>
            <div class="adm-progress-num"><b><?= $booked ?></b><span>of <?= $summary['total'] ?> slots booked</span></div>
            <div class="sm-bar"><i style="width: <?= $pct ?>%"></i></div>
            <small><?= $summary['total'] ? $summary['days'] . ' match day' . ($summary['days'] === 1 ? '' : 's') . ' · ' . $summary['free'] . ' still free' : 'No slots yet' ?></small>
        </div>
    <?php endif; ?>
</section>
<div class="rules-tabbar page-bar mb-4">
    <ul class="nav rules-tabs page-tabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link <?= $tab === 'venues' ? 'active' : '' ?>" type="button" role="tab" data-bs-toggle="tab" data-bs-target="#tab-venues" data-tab="venues"><i class="bi bi-geo-alt"></i>Venues <span class="tab-count"><?= count($venues) ?></span></button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link <?= $tab === 'slots' ? 'active' : '' ?>" type="button" role="tab" data-bs-toggle="tab" data-bs-target="#tab-slots" data-tab="slots"><i class="bi bi-calendar3"></i>Match Slots <span class="tab-count"><?= $summary['total'] ?></span></button>
        </li>
    </ul>
</div>
<div class="tab-content">
<div class="tab-pane fade <?= $tab === 'venues' ? 'show active' : '' ?>" id="tab-venues" role="tabpanel">
    <!-- ===== [F] Venues tab: venue cards ===== -->
    <h2 class="block-title">Venues</h2>
    <?php if (!$venues): ?>
        <p class="block-empty">No venues yet. Add the first pitch with the form below.</p>
    <?php else: ?>
        <div class="venue-grid" id="venue-cards">
            <?php foreach ($venues as $v): ?>
                <article class="venue-card <?= $v['venue_id'] == $editVenue ? 'is-editing' : '' ?>">
                    <span class="venue-pin"><i class="bi bi-geo-alt-fill"></i></span>
                    <div class="venue-name">
                        <strong><?= e($v['name']) ?></strong>
                        <span><?= e($v['town'] ?? 'Town not given') ?></span>
                    </div>
                    <span class="venue-slots"><b><?= $v['n_slot'] ?></b> slot<?= $v['n_slot'] == 1 ? '' : 's' ?></span>
                    <div class="venue-actions">
                        <a class="btn btn-sm btn-outline-secondary" href="?edit_venue=<?= $v['venue_id'] ?>#venue-form" aria-label="Edit <?= e($v['name']) ?>"><i class="bi bi-pencil"></i></a>
                        <?php if (!$v['n_booked']): ?><form method="post" class="d-inline" onsubmit="return confirm('Delete this venue?')">
                            <?= csrf_field() ?><input type="hidden" name="action" value="delete_venue"><input type="hidden" name="id" value="<?= $v['venue_id'] ?>">
                            <button class="btn btn-sm btn-outline-danger" title="Delete this venue<?= $v['n_slot'] ? ' and its free slots' : '' ?>" aria-label="Delete"><i class="bi bi-trash"></i></button>
                        </form><?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <p class="comp-note mt-2"><i class="bi bi-info-circle"></i><span>Venues are shared by all competitions. A venue can be deleted while none of its slots is booked by a match; its free slots are deleted with it.</span></p>
    <?php endif; ?>

    <!-- ===== [D] Venues tab: venue form (under the cards) ===== -->
    <form method="post" class="card reg-form mt-4" novalidate id="venue-form">
        <div class="card-header"><?= $editVenue ? 'Edit Venue ' . e($venueForm['name']) : 'Add Venue' ?></div>
        <div class="card-body">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_venue">
            <input type="hidden" name="venue_id" value="<?= $editVenue ?>">
            <div class="row g-3 align-items-start">
                <div class="col-md-6">
                    <label class="form-label req" for="name">Venue name</label>
                    <input class="form-control <?= inv($venueErrors, 'name') ?>" id="name" name="name" maxlength="100" value="<?= e($venueForm['name']) ?>" placeholder="e.g. Padang Bandar Pontian">
                    <?= err($venueErrors, 'name') ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="town">Address / town</label>
                    <input class="form-control <?= inv($venueErrors, 'town') ?>" id="town" name="town" maxlength="50" value="<?= e($venueForm['town']) ?>" placeholder="e.g. Pontian">
                    <?= err($venueErrors, 'town') ?>
                </div>
            </div>
        </div>
        <div class="card-footer reg-actions">
            <?php if ($editVenue): ?><a class="btn btn-outline-secondary" href="<?= url('admin/venues.php?tab=venues') ?>">Cancel</a><?php endif; ?>
            <button class="btn btn-gold" type="submit"><?= $editVenue ? 'Save changes' : 'Add venue' ?> <i class="bi bi-arrow-right"></i></button>
        </div>
    </form>
</div>

<div class="tab-pane fade <?= $tab === 'slots' ? 'show active' : '' ?>" id="tab-slots" role="tabpanel">
    <?php if (!$comp): need_setup('competition'); else: ?>
    <!-- ===== [G] Match Slots tab: match days and the slots of the chosen day ===== -->
    <h2 class="block-title">Match days</h2>
    <?php if (!$days): ?>
        <p class="block-empty">No match slots yet. Use Add Match Slots below to create the kick-off times of a match day.</p>
    <?php else: ?>
        <nav class="day-strip" aria-label="Match day">
            <?php foreach ($days as $d): $t = strtotime($d['slot_date']); ?>
                <a class="day-chip <?= $d['slot_date'] === $selDate ? 'active' : '' ?> <?= (int) $d['n_free'] === 0 ? 'is-full' : '' ?>" href="?tab=slots&date=<?= e($d['slot_date']) ?>">
                    <span class="dc-dow"><?= date('D', $t) ?></span><b><?= date('j', $t) ?></b><span class="dc-mon"><?= date('M', $t) ?></span>
                    <small><?= $d['n_free'] ?>/<?= $d['n'] ?> free</small>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="slot-day">
            <div class="slot-day-head">
                <strong><?= date('l, j F Y', strtotime($selDate)) ?></strong>
                <span><?= count($slots) ?> slot<?= count($slots) === 1 ? '' : 's' ?> · <?= count(array_filter($slots, fn ($x) => !$x['match_id'])) ?> free</span>
                <?php if ($slots && array_filter($slots, fn ($x) => !$x['match_id'])): ?>
                    <form method="post" class="ms-auto" onsubmit="return confirm('Delete all free slots on this day? Booked slots are kept.')">
                        <?= csrf_field() ?><input type="hidden" name="action" value="delete_free_day"><input type="hidden" name="date" value="<?= e($selDate) ?>">
                        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> Delete free slots</button>
                    </form>
                <?php endif; ?>
            </div>
            <ul class="slot-list" id="slot-list">
                <?php foreach ($slots as $sl):
                    $state = !$sl['match_id'] ? 'free' : ($sl['match_status'] === 'completed' ? 'played' : 'booked'); ?>
                    <li class="slot-row is-<?= $state ?>">
                        <span class="slot-time"><b><?= format_time($sl['kickoff']) ?></b><small>to <?= format_time(date('H:i', strtotime($sl['kickoff']) + $sl['length_min'] * 60)) ?></small></span>
                        <span class="slot-venue"><i class="bi bi-geo-alt"></i><?= e($sl['venue_name']) ?></span>
                        <span class="slot-match">
                            <?php if ($sl['match_id']): ?>
                                <span class="adm-cat"><?= e($sl['cat_name']) ?></span>
                                <span class="sm-team sm-home"><?= team_crest($sl['home']) ?><span class="sm-name"><?= e($sl['home'] ?? 'To be decided') ?></span></span>
                                <span class="sm-v">v</span>
                                <span class="sm-team"><?= team_crest($sl['away']) ?><span class="sm-name"><?= e($sl['away'] ?? 'To be decided') ?></span></span>
                            <?php else: ?>
                                <span class="text-muted">No match yet</span>
                            <?php endif; ?>
                        </span>
                        <span class="slot-state"><?= ['free' => 'Free', 'booked' => 'Booked', 'played' => 'Played'][$state] ?></span>
                        <span class="slot-del">
                            <?php if (!$sl['match_id']): ?>
                                <form method="post" class="d-inline" onsubmit="return confirm('Delete this slot?')">
                                    <?= csrf_field() ?><input type="hidden" name="action" value="delete_slot"><input type="hidden" name="id" value="<?= $sl['slot_id'] ?>"><input type="hidden" name="date" value="<?= e($selDate) ?>">
                                    <button class="btn btn-sm btn-link text-danger p-0" title="Delete slot" aria-label="Delete slot"><i class="bi bi-trash"></i></button>
                                </form>
                            <?php endif; ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- ===== [E] Match Slots tab: Add Match Slots form (under the slots) ===== -->
    <form method="post" class="card reg-form mt-4" novalidate id="slot-form">
        <div class="card-header">Add Match Slots</div>
        <?php if (!$venues): ?>
            <div class="card-body text-muted">Add a venue first in the <a href="?tab=venues">Venues</a> tab, then create its match slots here.</div>
        <?php else: ?>
        <div class="card-body">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="generate">
            <div class="row g-4">
                <div class="col-xl-4">
                    <h3 class="form-sec"><i class="bi bi-geo-alt"></i>Where and when</h3>
                    <div class="mb-3">
                        <label class="form-label req" for="slot_venue">Venue</label>
                        <select class="form-select <?= inv($slotErrors, 'slot_venue') ?>" id="slot_venue" name="slot_venue">
                            <option value="">Choose a venue</option>
                            <?php foreach ($venues as $v): ?>
                                <option value="<?= $v['venue_id'] ?>" <?= (string) $v['venue_id'] === $slotForm['slot_venue'] ? 'selected' : '' ?>><?= e($v['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= err($slotErrors, 'slot_venue') ?>
                    </div>
                    <div>
                        <label class="form-label req" for="slot_date">Match date</label>
                        <input class="form-control <?= inv($slotErrors, 'slot_date') ?>" type="date" id="slot_date" name="slot_date"
                               min="<?= e($comp['start_date']) ?>" max="<?= e($comp['end_date']) ?>" value="<?= e($slotForm['slot_date']) ?>">
                        <?= err($slotErrors, 'slot_date') ?: '<div class="form-text">From ' . format_date($comp['start_date']) . ' to ' . format_date($comp['end_date']) . '.</div>' ?>
                    </div>
                </div>
                <div class="col-xl-4">
                    <h3 class="form-sec"><i class="bi bi-clock"></i>Kick-off times</h3>
                    <div class="mb-3">
                        <label class="form-label req" for="first_kickoff">First kick-off</label>
                        <select class="form-select <?= inv($slotErrors, 'first_kickoff') ?>" id="first_kickoff" name="first_kickoff">
                            <?php for ($t = 7 * 60; $t <= 22 * 60; $t += 30): $hm = sprintf('%02d:%02d', intdiv($t, 60), $t % 60); ?>
                                <option value="<?= $hm ?>" <?= $hm === $slotForm['first_kickoff'] ? 'selected' : '' ?>><?= format_time($hm) ?></option>
                            <?php endfor; ?>
                        </select>
                        <?= err($slotErrors, 'first_kickoff') ?>
                    </div>
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label req" for="length_min">Slot length (min)</label>
                            <input class="form-control <?= inv($slotErrors, 'length_min') ?>" type="number" min="30" max="180" step="5" id="length_min" name="length_min" value="<?= e($slotForm['length_min']) ?>">
                            <?= err($slotErrors, 'length_min') ?: '<div class="form-text">Match time plus break</div>' ?>
                        </div>
                        <div class="col-6">
                            <label class="form-label req" for="n_slots">Number of slots</label>
                            <input class="form-control <?= inv($slotErrors, 'n_slots') ?>" type="number" min="1" max="10" id="n_slots" name="n_slots" value="<?= e($slotForm['n_slots']) ?>">
                            <?= err($slotErrors, 'n_slots') ?>
                        </div>
                    </div>
                </div>
                <div class="col-xl-4">
                    <h3 class="form-sec"><i class="bi bi-eye"></i>Preview</h3>
                    <div class="slot-preview" id="slot-preview"></div>
                    <p class="rules-hint mt-2 mb-0">A slot is skipped if the venue is already used at that time, in any competition.</p>
                </div>
            </div>
        </div>
        <div class="card-footer reg-actions">
            <button class="btn btn-gold" type="submit"><i class="bi bi-calendar-plus"></i> Generate slots</button>
        </div>
        <?php endif; ?>
    </form>
    <?php endif; ?>
</div>
</div>
<!-- ===== [H] Page script: tabs and live preview of kick-off times ===== -->
<script>
// Keep the open tab in the address, so a reload or Back returns to it.
document.querySelectorAll('.page-tabs [data-tab]').forEach(b => b.addEventListener('shown.bs.tab', () => {
    const u = new URL(location.href);
    u.searchParams.set('tab', b.dataset.tab);
    u.searchParams.delete(b.dataset.tab === 'venues' ? 'date' : 'edit_venue');
    history.replaceState(null, '', u);
}));

// Live preview of the kick-off times that Generate Slots will create.
(function () {
    const f = document.getElementById('slot-form'), out = document.getElementById('slot-preview');
    if (!f || !out) return;
    const show = () => {
        const [h, m] = f.first_kickoff.value.split(':').map(Number);
        const len = parseInt(f.length_min.value, 10), n = parseInt(f.n_slots.value, 10);
        if (!(len >= 30 && len <= 180 && n >= 1 && n <= 10)) { out.textContent = ''; return; }
        const times = [];
        for (let i = 0, t = h * 60 + m; i < n; i++, t += len) {
            if (t + len > 24 * 60) { out.innerHTML = '<span class="text-danger small">The last slot would end after midnight.</span>'; return; }
            const fmt = x => { const hh = Math.floor(x / 60) % 24, mm = x % 60; return ((hh + 11) % 12 + 1) + ':' + String(mm).padStart(2, '0') + (hh < 12 ? ' am' : ' pm'); };
            times.push('<span class="pv-slot"><b>' + fmt(t) + '</b><small>to ' + fmt(t + len) + '</small></span>');
        }
        out.innerHTML = times.join('');
    };
    f.addEventListener('input', show);
    show();
})();
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
