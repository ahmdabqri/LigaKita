<?php
/**
 * ============================================================================
 *  MODULE 2.0  Competition, Category and Group Management
 *  PROGRAM     lk_2002 Manage categories and age limits      (DFD 2.2)
 *  SCREEN      Figure 4.4 Categories                         USER: Administrator
 * ============================================================================
 *  Categories (for example U15, U17) of the competition chosen in the top
 *  bar, with the birth date limit, squad size and registration closing date.
 *  The categories are shown as cards (full width) with the form under them.
 *
 *  Sections in this file (search for the letter, e.g. "[B]"):
 *   [A] Load the category being edited (?edit=ID)
 *   [B] Form actions: [B1] delete, otherwise validate and save
 *   [B0] Heading band
 *   [D] Category cards (teams, registration, rules)
 *   [C] Category form (add or edit), under the cards
 * ============================================================================
 */
require __DIR__ . '/../includes/init.php';
require_login('admin');
handle_context_switch($pdo);
$comp = current_competition($pdo);

/* ----------------------------------------------------------------------------
 *  [A] Load the category being edited (?edit=ID)
 * ---------------------------------------------------------------------------- */
$editId = (int) ($_GET['edit'] ?? $_POST['category_id'] ?? 0);
$form = ['name' => '', 'born_on_or_after' => '', 'min_squad' => '11', 'max_squad' => '20', 'half_minutes' => '30', 'reg_closes' => '', 'max_teams' => '16'];
$errors = [];

if ($comp && $editId) {
    $stmt = $pdo->prepare('SELECT * FROM categories WHERE category_id = ? AND competition_id = ?');
    $stmt->execute([$editId, $comp['competition_id']]);
    if ($row = $stmt->fetch()) {
        $form = array_merge($form, $row);
    } else {
        $editId = 0;
    }
}

/* ----------------------------------------------------------------------------
 *  [B] Form actions (POST): delete, or validate and save
 * ---------------------------------------------------------------------------- */
if ($comp && is_post()) {
    check_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        // ---- [B1] Delete a category ----
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('SELECT (SELECT COUNT(*) FROM teams WHERE category_id = ?) + (SELECT COUNT(*) FROM matches WHERE category_id = ?)');
        $stmt->execute([$id, $id]);
        if ($comp['status'] !== 'upcoming' || $stmt->fetchColumn() > 0) {
            flash('danger', 'Only a category of an upcoming competition with no registered teams can be deleted.');
        } else {
            $pdo->prepare('DELETE FROM competition_rules WHERE category_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM `groups` WHERE category_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM categories WHERE category_id = ? AND competition_id = ?')->execute([$id, $comp['competition_id']]);
            flash('success', 'Category deleted.');
        }
        redirect('admin/categories.php');
    }

    foreach (array_keys($form) as $k) {
        $form[$k] = input($k);
    }
    $form['name'] = strtoupper($form['name']);
    if ($form['name'] === '' || mb_strlen($form['name']) > 20) {
        $errors['name'] = 'Category name is required (up to 20 characters), e.g. U15.';
    } else {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE competition_id = ? AND name = ? AND category_id <> ?');
        $stmt->execute([$comp['competition_id'], $form['name'], $editId]);
        if ($stmt->fetchColumn() > 0) {
            $errors['name'] = 'This competition already has a category with this name.';
        }
    }
    if (!valid_date($form['born_on_or_after'])) {
        $errors['born_on_or_after'] = 'Enter the earliest date of birth allowed.';
    }
    $min = filter_var($form['min_squad'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 30]]);
    $max = filter_var($form['max_squad'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 30]]);
    if ($min === false) {
        $errors['min_squad'] = 'Enter a number from 1 to 30.';
    }
    if ($max === false) {
        $errors['max_squad'] = 'Enter a number from 1 to 30.';
    } elseif ($min !== false && $min > $max) {
        $errors['max_squad'] = 'Maximum cannot be less than minimum.';
    }
    if (!in_array($form['half_minutes'], ['20', '25', '30', '35', '40', '45'], true)) {
        $errors['half_minutes'] = 'Choose the match duration.';
    }
    // Maximum teams: registration is closed to new teams and approval is refused once this many are approved.
    $maxTeams = in_array($form['max_teams'], array_map('strval', MAX_TEAMS), true) ? (int) $form['max_teams'] : false;
    if ($maxTeams === false) {
        $errors['max_teams'] = 'Choose 8, 12, 16 or 32 teams.';
    } elseif ($editId) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM teams WHERE category_id = ? AND reg_status = 'approved'");
        $stmt->execute([$editId]);
        if (($approved = (int) $stmt->fetchColumn()) > $maxTeams) {
            $errors['max_teams'] = "$approved teams are already approved, so the maximum cannot be lower than $approved.";
        }
    }
    $closes = valid_date($form['reg_closes']);
    if (!$closes) {
        $errors['reg_closes'] = 'Enter the last day of registration.';
    } elseif ($closes > $comp['start_date']) {
        $errors['reg_closes'] = 'Registration must close before the competition starts (' . format_date($comp['start_date']) . ').';
    }

    if (!$errors) {
        $values = [$form['name'], $form['born_on_or_after'], $min, $max, (int) $form['half_minutes'], $closes, $maxTeams];
        if ($editId) {
            $pdo->prepare('UPDATE categories SET name = ?, born_on_or_after = ?, min_squad = ?, max_squad = ?, half_minutes = ?, reg_closes = ?, max_teams = ?
                           WHERE category_id = ? AND competition_id = ?')->execute([...$values, $editId, $comp['competition_id']]);
            flash('success', 'Category ' . $form['name'] . ' updated.');
        } else {
            $pdo->prepare('INSERT INTO categories (name, born_on_or_after, min_squad, max_squad, half_minutes, reg_closes, max_teams, competition_id)
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?)')->execute([...$values, $comp['competition_id']]);
            $_SESSION['ctx_cat'] = (int) $pdo->lastInsertId();
            flash('success', 'Category ' . $form['name'] . ' added. Next, set its competition rules.');
        }
        redirect('admin/categories.php');
    }
}

$cats = [];
if ($comp) {
    $stmt = $pdo->prepare("SELECT k.*, (SELECT COUNT(*) FROM teams t WHERE t.category_id = k.category_id) AS n_team,
                                  (SELECT COUNT(*) FROM teams t WHERE t.category_id = k.category_id AND t.reg_status = 'approved') AS n_approved,
                                  (SELECT COUNT(*) FROM competition_rules r WHERE r.category_id = k.category_id) AS has_rules
                             FROM categories k WHERE k.competition_id = ? ORDER BY k.name");
    $stmt->execute([$comp['competition_id']]);
    $cats = $stmt->fetchAll();
}

$pageTitle = 'Categories and Age Limits';
$active = 'Categories';
$crumb = 'Competition Setup / Categories';
$pageCss = ['assets/css/home.css', 'assets/css/manager.css', 'assets/css/admin.css'];
require __DIR__ . '/../includes/header.php';
$today = date('Y-m-d');
?>
<!-- ===== [B0] Heading band ===== -->
<section class="dash-band reg-band">
    <div class="reg-band-main">
        <span class="crest crest-lg crest-new" aria-hidden="true"><i class="bi bi-diagram-2"></i></span>
        <div>
            <p class="dash-kicker">Competition setup · Categories and age limits</p>
            <h1 class="dash-title"><?= $comp ? e($comp['name']) : 'Categories' ?></h1>
            <p class="dash-sub"><?= $comp ? e(FORMATS[$comp['format']] . ' · Starts ' . format_date($comp['start_date'])) . ' · Each category has its own age limit, squad size and teams.' : 'Each category has its own age limit, squad size and teams.' ?></p>
        </div>
    </div>
    <?php if ($comp): ?>
        <div class="reg-band-side">
            <a class="btn btn-gold" href="<?= url('admin/categories.php') ?>#cat-form" id="add-cat"><i class="bi bi-plus-lg"></i> Add Category</a>
        </div>
    <?php endif; ?>
</section>
<?php if (!$comp): need_setup('competition'); else: ?>

<!-- ===== [D] Category cards ===== -->
<h2 class="block-title">Categories in this competition</h2>
<?php if (!$cats): ?>
    <p class="block-empty">No categories yet. Add the first one with the form below, for example U15.</p>
<?php else: ?>
    <div class="cat-grid" id="category-cards">
        <?php foreach ($cats as $c):
            $full = $c['n_approved'] >= $c['max_teams'];
            $open = !$full && $c['reg_closes'] >= $today;
            [$regText, $regCls] = $full ? ['Full', 'is-full'] : ($open ? ['Registration open', 'is-open'] : ['Registration closed', 'is-closed']);
            $pct = min(100, round($c['n_approved'] / max(1, $c['max_teams']) * 100)); ?>
            <article class="cat-card <?= (int) $c['category_id'] === $editId ? 'is-editing' : '' ?>">
                <div class="cat-head">
                    <span class="adm-cat"><?= e($c['name']) ?></span>
                    <div class="cat-name">
                        <strong><?= e($c['name']) ?> category</strong>
                        <span>Players born on or after <?= format_date($c['born_on_or_after']) ?></span>
                    </div>
                    <span class="cat-reg <?= $regCls ?>"><?= $regText ?></span>
                </div>
                <div class="cat-facts">
                    <div><i class="bi bi-people"></i><span>Squad</span><b><?= $c['min_squad'] ?>–<?= $c['max_squad'] ?></b></div>
                    <div><i class="bi bi-stopwatch"></i><span>Match</span><b>2 × <?= $c['half_minutes'] ?>'</b></div>
                    <div><i class="bi bi-calendar-x"></i><span>Closes</span><b><?= date('j M Y', strtotime($c['reg_closes'])) ?></b></div>
                </div>
                <div class="cat-teams">
                    <div class="cat-teams-top"><span>Teams approved</span><b><?= $c['n_approved'] ?><small>/<?= $c['max_teams'] ?></small></b></div>
                    <div class="sm-bar"><i style="width: <?= $pct ?>%"></i></div>
                    <a class="cat-reglink" href="<?= url('admin/registrations.php?ctx_cat=' . $c['category_id']) ?>">View registrations <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="cat-foot">
                    <?php if ($c['has_rules']): ?>
                        <a class="cat-rules is-set" href="<?= url('admin/rules.php?ctx_cat=' . $c['category_id']) ?>"><i class="bi bi-check-circle-fill"></i> Rules set</a>
                    <?php else: ?>
                        <a class="cat-rules" href="<?= url('admin/rules.php?ctx_cat=' . $c['category_id']) ?>"><i class="bi bi-exclamation-circle-fill"></i> Set the rules <i class="bi bi-arrow-right"></i></a>
                    <?php endif; ?>
                    <a class="btn btn-sm btn-outline-secondary ms-auto" href="?edit=<?= $c['category_id'] ?>#cat-form"><i class="bi bi-pencil"></i> Edit</a>
                    <?php if ($comp['status'] === 'upcoming' && !$c['n_team']): ?>
                    <form method="post" class="d-inline" onsubmit="return confirm('Delete this category?')">
                        <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $c['category_id'] ?>">
                        <button class="btn btn-sm btn-outline-danger" title="Delete this category" aria-label="Delete"><i class="bi bi-trash"></i></button>
                    </form>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <p class="comp-note mt-2"><i class="bi bi-info-circle"></i><span>Only a category of an upcoming competition with no registered teams can be deleted.</span></p>
<?php endif; ?>

<!-- ===== [C] Category form (add or edit) ===== -->
<form method="post" class="card reg-form mt-4" novalidate id="cat-form">
    <div class="card-header"><?= $editId ? 'Edit Category ' . e($form['name']) : 'Add Category' ?></div>
    <div class="card-body">
        <?= csrf_field() ?>
        <input type="hidden" name="category_id" value="<?= $editId ?>">
        <div class="row g-4">
            <div class="col-xl-4">
                <h3 class="form-sec"><i class="bi bi-person-vcard"></i>Category and age</h3>
                <div class="mb-3">
                    <label class="form-label req" for="name">Category name</label>
                    <input class="form-control <?= inv($errors, 'name') ?>" id="name" name="name" maxlength="20" value="<?= e($form['name']) ?>" placeholder="e.g. U15">
                    <?= err($errors, 'name') ?>
                </div>
                <div>
                    <label class="form-label req" for="born_on_or_after">Players born on or after</label>
                    <input class="form-control <?= inv($errors, 'born_on_or_after') ?>" type="date" id="born_on_or_after" name="born_on_or_after" value="<?= e($form['born_on_or_after']) ?>">
                    <?= err($errors, 'born_on_or_after') ?: '<div class="form-text">Used to check each player\'s age at registration.</div>' ?>
                </div>
            </div>
            <div class="col-xl-4">
                <h3 class="form-sec"><i class="bi bi-people"></i>Squad and teams</h3>
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label req" for="min_squad">Minimum squad</label>
                        <input class="form-control <?= inv($errors, 'min_squad') ?>" type="number" min="1" max="30" id="min_squad" name="min_squad" value="<?= e((string) $form['min_squad']) ?>">
                        <?= err($errors, 'min_squad') ?>
                    </div>
                    <div class="col-6">
                        <label class="form-label req" for="max_squad">Maximum squad</label>
                        <input class="form-control <?= inv($errors, 'max_squad') ?>" type="number" min="1" max="30" id="max_squad" name="max_squad" value="<?= e((string) $form['max_squad']) ?>">
                        <?= err($errors, 'max_squad') ?>
                    </div>
                </div>
                <div>
                    <label class="form-label req" for="max_teams">Maximum teams</label>
                    <select class="form-select <?= inv($errors, 'max_teams') ?>" id="max_teams" name="max_teams">
                        <?php foreach (MAX_TEAMS as $n): ?><option value="<?= $n ?>" <?= (string) $n === (string) $form['max_teams'] ? 'selected' : '' ?>><?= $n ?> teams</option><?php endforeach; ?>
                    </select>
                    <?= err($errors, 'max_teams') ?: '<div class="form-text">Registration closes to new teams when this many are approved.</div>' ?>
                </div>
            </div>
            <div class="col-xl-4">
                <h3 class="form-sec"><i class="bi bi-stopwatch"></i>Match and registration</h3>
                <div class="mb-3">
                    <label class="form-label req" for="half_minutes">Match duration</label>
                    <select class="form-select <?= inv($errors, 'half_minutes') ?>" id="half_minutes" name="half_minutes">
                        <?php foreach ([20, 25, 30, 35, 40, 45] as $m): ?>
                            <option value="<?= $m ?>" <?= (string) $m === (string) $form['half_minutes'] ? 'selected' : '' ?>>2 × <?= $m ?> minutes</option>
                        <?php endforeach; ?>
                    </select>
                    <?= err($errors, 'half_minutes') ?>
                </div>
                <div>
                    <label class="form-label req" for="reg_closes">Registration closes</label>
                    <input class="form-control <?= inv($errors, 'reg_closes') ?>" type="date" id="reg_closes" name="reg_closes" max="<?= e($comp['start_date']) ?>" value="<?= e($form['reg_closes']) ?>">
                    <?= err($errors, 'reg_closes') ?: '<div class="form-text">Must be before the competition starts on ' . format_date($comp['start_date']) . '.</div>' ?>
                </div>
            </div>
        </div>
    </div>
    <div class="card-footer reg-actions">
        <?php if ($editId || $errors): ?><a class="btn btn-outline-secondary" href="<?= url('admin/categories.php') ?>">Cancel</a><?php endif; ?>
        <button class="btn btn-gold" type="submit"><?= $editId ? 'Save changes' : 'Add category' ?> <i class="bi bi-arrow-right"></i></button>
    </div>
</form>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
