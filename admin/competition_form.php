<?php
/**
 * ============================================================================
 *  MODULE 2.0  Competition, Category and Group Management
 *  PROGRAM     lk_2001 Create competition                    (DFD 2.1)
 *  SCREEN      Figure 4.3 Create Competition                 USER: Administrator
 * ============================================================================
 *  Also used to edit an existing competition (?id=ID).
 *  The season list starts at the current year (a new competition is not held
 *  in the past). The status is not shown or chosen here: a new competition is
 *  Upcoming, and the system changes it to Ongoing on the start date and to
 *  Completed after the last final (refresh_competition_status() in
 *  includes/helpers.php, section [H]).
 *
 *  Sections in this file (search for the letter, e.g. "[B]"):
 *   [A] Load the competition being edited (?id=ID)
 *   [B] Validate and save the competition
 *   [B0] Heading band
 *   [C] Competition details form (competition, season and dates, format, notes)
 *   [D] Setup steps of the competition (what is done and what comes next)
 * ============================================================================
 */
require __DIR__ . '/../includes/init.php';
$admin = require_login('admin');
handle_context_switch($pdo);

/* ----------------------------------------------------------------------------
 *  [A] Load the competition being edited (?id=ID)
 * ---------------------------------------------------------------------------- */
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$form = ['name' => '', 'season' => date('Y'), 'start_date' => '', 'end_date' => '', 'organiser' => '', 'contact_name' => '', 'contact_phone' => '', 'format' => 'group_knockout',
    'description' => ''];
$errors = [];

if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM competitions WHERE competition_id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        flash('danger', 'Competition not found.');
        redirect('admin/competitions.php');
    }
    $form = array_merge($form, array_intersect_key($row, $form));
}
// Seasons to choose from: this year and the next three (plus the saved season of an older competition).
$seasons = range((int) date('Y'), (int) date('Y') + 3);
if ($id && !in_array((int) $form['season'], $seasons, true)) {
    array_unshift($seasons, (int) $form['season']);
}

/* ----------------------------------------------------------------------------
 *  [B] Validate and save the competition
 * ---------------------------------------------------------------------------- */
if (is_post()) {
    check_csrf();
    foreach (array_keys($form) as $k) {
        $form[$k] = input($k, (string) $form[$k]);
    }
    if ($form['name'] === '' || mb_strlen($form['name']) > 150) {
        $errors['name'] = 'Competition name is required (up to 150 characters).';
    }
    if (!in_array((int) $form['season'], $seasons, true)) {
        $errors['season'] = 'Choose the season.';
    }
    $start = valid_date($form['start_date']);
    $end = valid_date($form['end_date']);
    if (!$start) {
        $errors['start_date'] = 'Start date is required.';
    }
    if (!$end) {
        $errors['end_date'] = 'End date is required.';
    } elseif ($start && $end < $start) {
        $errors['end_date'] = 'End date cannot be earlier than start date.';
    }
    // Contact for teams that want to join (the public page shows it; the contact itself happens outside the system).
    if ($form['contact_name'] === '' || mb_strlen($form['contact_name']) > 100) {
        $errors['contact_name'] = 'Enter the name of the person teams should contact.';
    }
    if (!preg_match('/^[0-9][0-9\- ]{8,13}$/', $form['contact_phone'])) {
        $errors['contact_phone'] = 'Enter a valid phone number, e.g. 012-345 6789.';
    }
    if (!isset(FORMATS[$form['format']])) {
        $errors['format'] = 'Choose the competition format.';
    }

    if (!$errors) {
        $values = [$form['name'], $form['season'], $form['organiser'] ?: null, $form['contact_name'], $form['contact_phone'], $form['format'], $start, $end, $form['description'] ?: null];
        if ($id) {
            $pdo->prepare('UPDATE competitions SET name = ?, season = ?, organiser = ?, contact_name = ?, contact_phone = ?, format = ?, start_date = ?, end_date = ?, description = ?
                           WHERE competition_id = ?')->execute([...$values, $id]);
            flash('success', 'Competition updated.');
        } else {
            // A new competition is always upcoming (it becomes ongoing at once if its start date is today or earlier).
            $pdo->prepare("INSERT INTO competitions (name, season, organiser, contact_name, contact_phone, format, start_date, end_date, description, status, created_by)
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'upcoming', ?)")->execute([...$values, $admin['user_id']]);
            $id = (int) $pdo->lastInsertId();
            flash('success', 'Competition created. Next, add its categories and age limits.');
        }
        refresh_competition_status($pdo, $id);
        $_SESSION['ctx_comp'] = $id;
        unset($_SESSION['ctx_cat']);
        redirect('admin/competition_form.php?id=' . $id);
    }
}

/* ----------------------------------------------------------------------------
 *  [D] Setup steps of the competition: counted from its categories, rules,
 *      slots, teams, groups and fixtures (nothing stored)
 * ---------------------------------------------------------------------------- */
$steps = [];
if ($id) {
    $q = $pdo->prepare('SELECT
            (SELECT COUNT(*) FROM categories WHERE competition_id = ?) AS n_cat,
            (SELECT COUNT(*) FROM categories k WHERE k.competition_id = ? AND EXISTS (SELECT 1 FROM competition_rules r WHERE r.category_id = k.category_id)) AS n_rules,
            (SELECT COUNT(*) FROM match_slots WHERE competition_id = ?) AS n_slots,
            (SELECT COUNT(DISTINCT venue_id) FROM match_slots WHERE competition_id = ?) AS n_venues,
            (SELECT COUNT(*) FROM teams t JOIN categories k ON k.category_id = t.category_id WHERE k.competition_id = ? AND t.reg_status = \'approved\') AS n_team,
            (SELECT COUNT(*) FROM categories k WHERE k.competition_id = ? AND EXISTS (SELECT 1 FROM `groups` g WHERE g.category_id = k.category_id)) AS n_grouped,
            (SELECT COUNT(*) FROM categories k WHERE k.competition_id = ? AND EXISTS (SELECT 1 FROM matches m WHERE m.category_id = k.category_id)) AS n_fixtured');
    $q->execute(array_fill(0, 7, $id));
    $n = array_map('intval', $q->fetch());
    $ofCats = fn (int $x) => $x . ' of ' . $n['n_cat'] . ' categor' . ($n['n_cat'] === 1 ? 'y' : 'ies');
    $steps[] = ['Competition details', true, 'Saved', null];
    $steps[] = ['Categories and age limits', $n['n_cat'] > 0, $n['n_cat'] ? $n['n_cat'] . ' categor' . ($n['n_cat'] === 1 ? 'y' : 'ies') : 'None yet', 'admin/categories.php'];
    $steps[] = ['Competition rules', $n['n_cat'] && $n['n_rules'] === $n['n_cat'], $n['n_cat'] ? $ofCats($n['n_rules']) . ' set' : 'After the categories', 'admin/rules.php'];
    $steps[] = ['Venues and match slots', $n['n_slots'] > 0, $n['n_slots'] ? $n['n_slots'] . ' slots at ' . $n['n_venues'] . ' venue' . ($n['n_venues'] === 1 ? '' : 's') : 'None yet', 'admin/venues.php'];
    $steps[] = ['Team registration', $n['n_team'] > 0, $n['n_team'] . ' team' . ($n['n_team'] === 1 ? '' : 's') . ' approved', 'admin/registrations.php'];
    if ($form['format'] !== 'knockout') {
        $steps[] = [$form['format'] === 'league' ? 'League order' : 'Groups', $n['n_cat'] && $n['n_grouped'] === $n['n_cat'], $n['n_cat'] ? $ofCats($n['n_grouped']) . ' drawn' : 'After the teams', 'admin/groups.php'];
    }
    $steps[] = ['Fixtures', $n['n_cat'] && $n['n_fixtured'] === $n['n_cat'], $n['n_cat'] ? $ofCats($n['n_fixtured']) . ' published' : 'After the draw', 'admin/fixtures.php'];
} else {
    foreach (['Competition details', 'Categories and age limits', 'Competition rules', 'Venues and match slots', 'Team registration', 'Groups or league order', 'Fixtures'] as $i => $label) {
        $steps[] = [$label, false, $i ? 'After the competition is saved' : 'Fill in this form', null];
    }
}
$nowStep = null;
foreach ($steps as $i => $st) {
    if (!$st[1]) {
        $nowStep = $i;
        break;
    }
}

$status = $id ? $row['status'] : 'upcoming';
$pageTitle = $id ? 'Edit Competition' : 'Create Competition';
$active = 'Competitions';
$crumb = 'Competitions / ' . $pageTitle;
$pageCss = ['assets/css/home.css', 'assets/css/manager.css', 'assets/css/admin.css'];
require __DIR__ . '/../includes/header.php';

$formatInfo = [
    'league' => ['bi-list-ol', 'Round robin: every team plays every other team. The top of the table wins.'],
    'knockout' => ['bi-diagram-3', 'Single elimination: the loser of each match goes out. Byes are added automatically.'],
    'group_knockout' => ['bi-grid-3x2-gap', 'Groups first, then the best teams go into knockout rounds.'],
];
$statusClass = ['upcoming' => 'st-pending', 'ongoing' => 'st-approved', 'completed' => 'st-draft'];
?>
<!-- ===== [B0] Heading band ===== -->
<section class="dash-band reg-band">
    <div class="reg-band-main">
        <span class="crest crest-lg crest-new" aria-hidden="true"><i class="bi <?= $id ? $formatInfo[$row['format']][0] ?? 'bi-trophy' : 'bi-plus-lg' ?>"></i></span>
        <div>
            <p class="dash-kicker">Competition setup · <?= $id ? 'Edit' : 'New competition' ?></p>
            <h1 class="dash-title"><?= $id ? e($row['name']) : 'Create Competition' ?></h1>
            <p class="dash-sub"><?= $id ? e(FORMATS[$row['format']] . ' · ' . format_date($row['start_date']) . ' to ' . format_date($row['end_date']) . ' · Season ' . $row['season'])
                : 'Enter the details and choose the format. Categories, rules and venues come next.' ?></p>
        </div>
    </div>
    <div class="reg-band-side">
        <?php if ($id): ?><span class="reg-status <?= $statusClass[$status] ?>"><?= ucfirst(e($status)) ?></span><?php endif; ?>
        <a class="btn btn-sm btn-outline-light" href="<?= url('admin/competitions.php') ?>"><i class="bi bi-arrow-left"></i> All competitions</a>
    </div>
</section>

<div class="row g-4">
    <div class="col-xl-8">
        <!-- ===== [C] Competition details form ===== -->
        <form method="post" class="card reg-form" novalidate id="competition-form">
            <div class="card-header">Competition Details</div>
            <div class="card-body">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= $id ?>">

                <h3 class="form-sec"><i class="bi bi-trophy"></i>Competition</h3>
                <div class="row g-3 mb-4">
                    <div class="col-md-7">
                        <label class="form-label req" for="name">Competition name</label>
                        <input class="form-control <?= inv($errors, 'name') ?>" id="name" name="name" maxlength="150" value="<?= e($form['name']) ?>" placeholder="e.g. Pontian District Youth Cup 2026">
                        <?= err($errors, 'name') ?>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label" for="organiser">Organiser</label>
                        <input class="form-control" id="organiser" name="organiser" maxlength="150" value="<?= e($form['organiser']) ?>" placeholder="e.g. Pontian District FA">
                    </div>
                </div>

                <h3 class="form-sec"><i class="bi bi-telephone"></i>Contact for new teams</h3>
                <div class="row g-3 mb-2">
                    <div class="col-md-7">
                        <label class="form-label req" for="contact_name">Contact person</label>
                        <input class="form-control <?= inv($errors, 'contact_name') ?>" id="contact_name" name="contact_name" maxlength="100" value="<?= e($form['contact_name']) ?>" placeholder="e.g. En. Razak (tournament secretary)">
                        <?= err($errors, 'contact_name') ?>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label req" for="contact_phone">Phone / WhatsApp</label>
                        <input class="form-control <?= inv($errors, 'contact_phone') ?>" id="contact_phone" name="contact_phone" maxlength="20" value="<?= e($form['contact_phone']) ?>" placeholder="e.g. 012-345 6789">
                        <?= err($errors, 'contact_phone') ?>
                    </div>
                </div>
                <p class="rules-hint mb-4"><i class="bi bi-info-circle me-1"></i>Shown on the public tournament page, so a team that wants to join can call or WhatsApp the organiser. The administrator then creates its team manager account.</p>

                <h3 class="form-sec"><i class="bi bi-calendar3"></i>Season and dates</h3>
                <div class="row g-3 mb-2">
                    <div class="col-md-4">
                        <label class="form-label req" for="season">Season</label>
                        <select class="form-select <?= inv($errors, 'season') ?>" id="season" name="season">
                            <?php foreach ($seasons as $y): ?>
                                <option <?= (string) $y === (string) $form['season'] ? 'selected' : '' ?>><?= $y ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= err($errors, 'season') ?>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label req" for="start_date">Start date</label>
                        <input class="form-control <?= inv($errors, 'start_date') ?>" type="date" id="start_date" name="start_date" value="<?= e($form['start_date']) ?>">
                        <?= err($errors, 'start_date') ?>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label req" for="end_date">End date</label>
                        <input class="form-control <?= inv($errors, 'end_date') ?>" type="date" id="end_date" name="end_date" value="<?= e($form['end_date']) ?>">
                        <?= err($errors, 'end_date') ?>
                    </div>
                </div>
                <p class="comp-note mb-4"><i class="bi bi-info-circle"></i><span><span id="date-span"></span>The status is set by the system: Upcoming before the start date, Ongoing from the start date, Completed after the last final or league match.</span></p>

                <h3 class="form-sec"><i class="bi bi-diagram-3"></i>Format</h3>
                <div class="fmt-grid mb-1" role="radiogroup" aria-label="Competition format">
                    <?php foreach (FORMATS as $value => $label): ?>
                        <label class="fmt-card">
                            <input class="visually-hidden" type="radio" name="format" value="<?= $value ?>" <?= $form['format'] === $value ? 'checked' : '' ?>>
                            <span class="fmt-icon"><i class="bi <?= $formatInfo[$value][0] ?>"></i></span>
                            <strong><?= e($label) ?></strong>
                            <small><?= e($formatInfo[$value][1]) ?></small>
                            <i class="bi bi-check-circle-fill fmt-tick" aria-hidden="true"></i>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?= !empty($errors['format']) ? '<div class="text-danger small">' . e($errors['format']) . '</div>' : '' ?>

                <h3 class="form-sec mt-4"><i class="bi bi-card-text"></i>Notes</h3>
                <label class="form-label visually-hidden" for="description">Description</label>
                <textarea class="form-control" id="description" name="description" rows="3" placeholder="Optional notes about the competition"><?= e($form['description']) ?></textarea>
            </div>
            <div class="card-footer reg-actions">
                <a class="btn btn-outline-secondary" href="<?= url('admin/competitions.php') ?>">Cancel</a>
                <button class="btn btn-gold" type="submit"><?= $id ? 'Save changes' : 'Create competition' ?> <i class="bi bi-arrow-right"></i></button>
            </div>
        </form>
    </div>
    <div class="col-xl-4">
        <!-- ===== [D] Setup steps ===== -->
        <div class="card" id="setup-steps">
            <div class="card-header">Setup steps</div>
            <ol class="steps reg-steps setup-steps card-body mb-0">
                <?php foreach ($steps as $i => [$label, $done, $detail, $link]):
                    $cls = $done ? 'done' : ($i === $nowStep ? 'current' : ''); ?>
                    <li class="<?= $cls ?>">
                        <span class="dot"><?= $done ? '<i class="bi bi-check-lg"></i>' : $i + 1 ?></span>
                        <div>
                            <?php if ($link && $id): ?><a href="<?= url($link) ?>"><?= e($label) ?></a><?php else: ?><strong><?= e($label) ?></strong><?php endif; ?>
                            <small><?= e($detail) ?></small>
                        </div>
                        <?php if ($i === $nowStep && $link && $id): ?><a class="ss-go" href="<?= url($link) ?>" aria-label="Go to <?= e($label) ?>"><i class="bi bi-arrow-right"></i></a><?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        </div>
    </div>
</div>
<script>
// Shows how many days the competition runs for, under the dates.
(() => {
    const s = document.getElementById('start_date'), e = document.getElementById('end_date'), out = document.getElementById('date-span');
    const show = () => {
        const d = s.value && e.value ? Math.round((new Date(e.value) - new Date(s.value)) / 864e5) + 1 : 0;
        out.textContent = d > 0 ? 'Runs for ' + d + ' day' + (d === 1 ? '' : 's') + '. ' : '';
    };
    s.addEventListener('change', show); e.addEventListener('change', show); show();
})();
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
