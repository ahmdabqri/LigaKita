<?php
/**
 * ============================================================================
 *  MODULE 2.0  Competition, Category and Group Management
 *  PROGRAM     lk_2003 Set competition rules                 (DFD 2.3)
 *  SCREEN      Figure 4.5 Competition Rules                  USER: Administrator
 * ============================================================================
 *  Rules are stored per category because the tie-break order and
 *  qualification rules differ between competitions. max_per_day and
 *  min_rest are used by the fixture generator (Module 5.0).
 *  The form has three tabs. Only the rules that the competition format
 *  uses are shown: a league has no qualification (top of the table is
 *  champion), a knockout competition has no points or tie-breaks.
 *  Group stage + knockout: the admin picks the round the knockout starts at
 *  (ko_teams 16 / 8 / 4) and the qualifiers must fill it exactly, so there
 *  are no byes after the groups (checked again on Fixtures & Brackets).
 *
 *  Sections in this file (search for the letter, e.g. "[B]"):
 *   [A] Default rules, the saved rules and the rules the format uses
 *   [B] Validate and save the rules
 *   [B0] Heading band and category switch
 *   [C] Rules form: tabs Points & tie-breaks / Qualification / Discipline
 *   [D] Page script for the tabs and the tie-break order list
 * ============================================================================
 */
require __DIR__ . '/../includes/init.php';
require_login('admin');
handle_context_switch($pdo);
$comp = current_competition($pdo);
$cat = current_category($pdo);

/* ----------------------------------------------------------------------------
 *  [A] Default rules, the saved rules and the rules the format uses
 * ---------------------------------------------------------------------------- */
$format = $comp['format'] ?? 'group_knockout';
$usesTable = $format !== 'knockout';           // points and tie-breaks (league table or group tables)
$usesGroups = $format === 'group_knockout';    // qualification from groups, clear yellows after group stage
$usesKo = $format !== 'league';                // a drawn knockout match
$defaults = ['pts_win' => 3, 'pts_draw' => 1, 'pts_loss' => 0, 'tiebreak_order' => 'GD,GF,H2H,FP', 'qualify_per_group' => $usesGroups ? 2 : 0, 'best_thirds' => 0, 'ko_teams' => 8,
    'ko_draw_rule' => 'et_pens', 'yellow_limit' => 2, 'red_ban' => 1, 'clear_yellows' => 0, 'max_per_day' => 1, 'min_rest' => 0];
$tabs = ['points' => ['Points & tie-breaks', 'bi-list-ol'], 'qualification' => ['Qualification', 'bi-diagram-3'], 'discipline' => ['Discipline & scheduling', 'bi-shield-exclamation']];
$tabOf = ['pts_win' => 'points', 'pts_draw' => 'points', 'pts_loss' => 'points', 'tiebreak_order' => 'points', 'qualify_per_group' => 'qualification',
    'best_thirds' => 'qualification', 'ko_teams' => 'qualification', 'yellow_limit' => 'discipline', 'red_ban' => 'discipline', 'max_per_day' => 'discipline', 'min_rest' => 'discipline'];
$tab = isset($tabs[$_REQUEST['tab'] ?? '']) ? $_REQUEST['tab'] : 'points';
$form = $defaults;
$errors = [];
$saved = false;

if ($cat) {
    $stmt = $pdo->prepare('SELECT * FROM competition_rules WHERE category_id = ?');
    $stmt->execute([$cat['category_id']]);
    if ($row = $stmt->fetch()) {
        $form = array_merge($form, $row);
        $saved = true;
    }
}

/* ----------------------------------------------------------------------------
 *  [B] Validate and save the rules
 * ---------------------------------------------------------------------------- */
if ($cat && is_post()) {
    check_csrf();
    $int = function (string $k, int $min, int $max) use (&$errors, &$form, $defaults): int {
        $v = filter_var($_POST[$k] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
        if ($v === false) {
            $errors[$k] = "Enter a whole number from $min to $max.";
            $form[$k] = $_POST[$k] ?? '';
            return $defaults[$k];
        }
        return $form[$k] = $v;
    };
    // A rule the format does not use is not on the form; it keeps its saved (or default) value.
    if ($usesTable) {
        $win = $int('pts_win', 0, 9);
        $draw = $int('pts_draw', 0, 9);
        $loss = $int('pts_loss', 0, 9);
        if (empty($errors['pts_win']) && empty($errors['pts_draw']) && $win <= $draw) {
            $errors['pts_win'] = 'Points for a win must be more than for a draw.';
        }
        if (empty($errors['pts_draw']) && empty($errors['pts_loss']) && $draw < $loss) {
            $errors['pts_draw'] = 'Points for a draw cannot be less than for a loss.';
        }

        $order = array_values(array_filter(explode(',', input('tiebreak_order')), fn ($c) => isset(TIEBREAKS[$c])));
        if (!$order || count($order) !== count(array_unique($order))) {
            $errors['tiebreak_order'] = 'Choose at least one tie-break criterion, each only once.';
        }
        $form['tiebreak_order'] = implode(',', $order);
    }

    if ($usesGroups) {
        $q = $int('qualify_per_group', 1, 4);
        $b = $int('best_thirds', 0, 8);
        $form['ko_teams'] = isset(KO_START[(int) ($_POST['ko_teams'] ?? 0)]) ? (int) $_POST['ko_teams'] : 0;
        if (!$form['ko_teams']) {
            $errors['ko_teams'] = 'Choose the round the knockout stage starts at.';
        } elseif (!isset($errors['qualify_per_group']) && !isset($errors['best_thirds'])) {
            // The qualifiers must fill the first knockout round exactly (no byes after a group stage).
            [$nG, $minSize] = group_shape($pdo, (int) $cat['category_id']);
            $round = strtolower(KO_START[$form['ko_teams']]);
            if ($nG && $q > $minSize) {
                $errors['qualify_per_group'] = "The smallest group has $minSize teams, so at most $minSize can qualify from each group.";
            } elseif ($nG && $b > $nG) {
                $errors['best_thirds'] = "There are $nG groups, so there are only $nG third-placed teams.";
            } elseif ($nG && $b > 0 && $q + 1 > $minSize) {
                $errors['best_thirds'] = 'Every team of the smallest group already qualifies, so there is no next-placed team to add.';
            } elseif ($nG && $nG * $q + $b !== $form['ko_teams']) {
                $errors['ko_teams'] = "The $round needs {$form['ko_teams']} teams, but $nG groups × $q" . ($b ? " + $b best third" . ($b === 1 ? '' : 's') : '')
                    . ' = ' . ($nG * $q + $b) . '. Change the teams per group or the best third-placed teams so they add up to ' . $form['ko_teams'] . '.';
            } elseif (!$nG && $q + $b > $form['ko_teams']) {
                $errors['ko_teams'] = "The $round has only {$form['ko_teams']} places, fewer than the teams you let through from one group.";
            }
        }
        $form['clear_yellows'] = isset($_POST['clear_yellows']) ? 1 : 0;
    } else {
        // League: nobody qualifies, the top of the table is champion. Knockout: every approved team is in the draw.
        $form['qualify_per_group'] = $form['best_thirds'] = $form['clear_yellows'] = 0;
    }
    if ($usesKo) {
        $form['ko_draw_rule'] = in_array($_POST['ko_draw_rule'] ?? '', ['et_pens', 'pens'], true) ? $_POST['ko_draw_rule'] : 'et_pens';
    }
    $int('yellow_limit', 1, 5);
    $int('red_ban', 1, 5);
    $int('max_per_day', 1, 3);
    $int('min_rest', 0, 240);

    if (!$errors) {
        $cols = ['pts_win', 'pts_draw', 'pts_loss', 'tiebreak_order', 'qualify_per_group', 'best_thirds', 'ko_teams', 'ko_draw_rule', 'yellow_limit', 'red_ban', 'clear_yellows', 'max_per_day', 'min_rest'];
        $values = array_map(fn ($c) => $form[$c], $cols);
        if ($saved) {
            $set = implode(', ', array_map(fn ($c) => "$c = ?", $cols));
            $pdo->prepare("UPDATE competition_rules SET $set WHERE category_id = ?")->execute([...$values, $cat['category_id']]);
        } else {
            $pdo->prepare('INSERT INTO competition_rules (' . implode(', ', $cols) . ', category_id) VALUES (' . str_repeat('?, ', count($cols)) . '?)')
                ->execute([...$values, $cat['category_id']]);
        }
        // When results exist, the standings are recalculated from these rules (program lk_8001, Module 8).
        flash('success', 'Rules for ' . $cat['name'] . ' saved.');
        redirect('admin/rules.php?tab=' . $tab);
    }
    // Open the first tab that has an error.
    $errTabs = array_unique(array_map(fn ($k) => $tabOf[$k], array_keys($errors)));
    $tab = array_values(array_intersect(array_keys($tabs), $errTabs))[0] ?? $tab;
}
$errTabs ??= [];

$order = $form['tiebreak_order'] !== '' ? explode(',', $form['tiebreak_order']) : [];
$unused = array_diff(array_keys(TIEBREAKS), $order);
[$nGroups, $minSize] = $cat ? group_shape($pdo, (int) $cat['category_id']) : [0, 0];

// Categories of the competition with a mark for the ones whose rules are saved (category switch).
$catList = [];
if ($comp) {
    $s = $pdo->prepare('SELECT k.category_id, k.name, EXISTS (SELECT 1 FROM competition_rules r WHERE r.category_id = k.category_id) AS has_rules
                          FROM categories k WHERE k.competition_id = ? ORDER BY k.name');
    $s->execute([$comp['competition_id']]);
    $catList = $s->fetchAll();
}

$pageTitle = 'Competition Rules';
$active = 'Competition Rules';
$crumb = 'Competition Setup / Competition Rules';
$pageCss = ['assets/css/home.css', 'assets/css/manager.css', 'assets/css/admin.css'];
require __DIR__ . '/../includes/header.php';

/** One number rule as a box: label, big number input, optional glyph (yellow or red card, W/D/L badge). */
function num(string $name, string $label, array $form, array $errors, int $min, int $max, string $glyph = ''): void
{ ?>
    <div class="rule-box <?= isset($errors[$name]) ? 'has-error' : '' ?>">
        <label class="rule-label" for="<?= $name ?>"><?= $glyph ?><?= e($label) ?></label>
        <input class="form-control rule-num <?= inv($errors, $name) ?>" type="number" min="<?= $min ?>" max="<?= $max ?>" id="<?= $name ?>" name="<?= $name ?>" value="<?= e((string) $form[$name]) ?>">
        <?= err($errors, $name) ?>
    </div>
<?php }
?>
<!-- ===== [B0] Heading band and category switch ===== -->
<section class="dash-band reg-band">
    <div class="reg-band-main">
        <span class="crest crest-lg crest-new rules-crest" aria-hidden="true"><?= $cat ? e($cat['name']) : '<i class="bi bi-list-check"></i>' ?></span>
        <div>
            <p class="dash-kicker">Competition setup · Competition rules</p>
            <h1 class="dash-title"><?= $comp ? e($comp['name']) : 'Competition Rules' ?></h1>
            <p class="dash-sub"><?= $cat ? 'Category ' . e($cat['name']) . ' · ' . e(FORMATS[$format]) . ' · Standings, qualifiers and suspensions use these rules.' : 'Rules for each category.' ?></p>
        </div>
    </div>
    <?php if ($cat): ?>
        <div class="reg-band-side"><span class="reg-status <?= $saved ? 'st-approved' : 'st-pending' ?>"><?= $saved ? 'Rules saved' : 'Not saved yet' ?></span></div>
    <?php endif; ?>
</section>
<?php if (!$comp): need_setup('competition'); elseif (!$cat): need_setup('category'); else: ?>
<div class="fx-list-head">
    <h2 class="block-title">Rules for <?= e($cat['name']) ?></h2>
    <?php if (count($catList) > 1): ?>
        <nav class="sq-seg" aria-label="Category">
            <?php foreach ($catList as $k): ?>
                <a class="<?= (int) $k['category_id'] === (int) $cat['category_id'] ? 'active' : '' ?>" href="?ctx_cat=<?= $k['category_id'] ?>&tab=<?= e($tab) ?>"
                   title="<?= $k['has_rules'] ? 'Rules saved' : 'Rules not saved yet' ?>"><?= e($k['name']) ?><span><i class="bi <?= $k['has_rules'] ? 'bi-check-circle-fill rs-set' : 'bi-circle rs-unset' ?>"></i></span></a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>
</div>
<?php if (!$saved): ?><div class="alert alert-warning reg-note"><i class="bi bi-exclamation-triangle"></i><div>No rules saved for <?= e($cat['name']) ?> yet. The default values are shown. Press Save rules to keep them.</div></div><?php endif; ?>
<!-- ===== [C] Rules form: tabs Points & tie-breaks / Qualification / Discipline ===== -->
<form method="post" novalidate id="rules-form">
    <?= csrf_field() ?>
    <input type="hidden" name="tab" id="tab" value="<?= e($tab) ?>">
    <div class="card rules-card">
        <div class="rules-tabbar">
            <ul class="nav rules-tabs" role="tablist">
                <?php foreach ($tabs as $k => [$label, $icon]): ?>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link <?= $tab === $k ? 'active' : '' ?>" type="button" role="tab" data-bs-toggle="tab" data-bs-target="#tab-<?= $k ?>" data-tab="<?= $k ?>" aria-controls="tab-<?= $k ?>" aria-selected="<?= $tab === $k ? 'true' : 'false' ?>">
                            <i class="bi <?= $icon ?>"></i><?= e($label) ?>
                            <?php if (in_array($k, $errTabs, true)): ?><i class="bi bi-exclamation-circle-fill tab-err" title="Check this tab"></i><?php endif; ?>
                        </button>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <div class="card-body tab-content">

            <!-- [C1] Points & tie-breaks -->
            <div class="tab-pane fade <?= $tab === 'points' ? 'show active' : '' ?>" id="tab-points" role="tabpanel">
                <?php if (!$usesTable): ?>
                    <p class="rules-info"><i class="bi bi-info-circle"></i><span><strong>Not used in a knockout competition.</strong> Teams play single matches and the winner goes through, so there is no table, no points and no tie-break. A drawn match is settled as set in the Qualification tab.</span></p>
                <?php else: ?>
                    <div class="row g-4">
                        <div class="col-xl-5">
                            <h3 class="form-sec"><i class="bi bi-123"></i>Points</h3>
                            <div class="rule-grid rule-grid-3">
                                <?php num('pts_win', 'For a win', $form, $errors, 0, 9, '<span class="form-badge bg-success">W</span>'); ?>
                                <?php num('pts_draw', 'For a draw', $form, $errors, 0, 9, '<span class="form-badge bg-secondary">D</span>'); ?>
                                <?php num('pts_loss', 'For a loss', $form, $errors, 0, 9, '<span class="form-badge bg-danger">L</span>'); ?>
                            </div>
                        </div>
                        <div class="col-xl-7">
                            <h3 class="form-sec"><i class="bi bi-sort-down"></i>Tie-break order</h3>
                            <p class="rules-hint">When teams are level on points, the first criterion is checked first. Use the arrows to change the order.</p>
                            <input type="hidden" name="tiebreak_order" id="tiebreak_order" value="<?= e($form['tiebreak_order']) ?>">
                            <ol id="tiebreak-list" class="tb-list"></ol>
                            <div class="input-group tb-add" id="tiebreak-add">
                                <select class="form-select" id="tiebreak-new" aria-label="Criterion to add"></select>
                                <button class="btn btn-outline-secondary" type="button" onclick="tbAdd()"><i class="bi bi-plus-lg"></i> Add criterion</button>
                            </div>
                            <?= err($errors, 'tiebreak_order') ?>
                            <p class="rules-hint mt-2 mb-0"><i class="bi bi-info-circle me-1"></i><?= $format === 'league'
                                ? 'Teams still level after all of them are listed in alphabetical order.'
                                : 'Teams still level after all of them are separated by a penalty shoot-out, entered in Knockout Progression.' ?></p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- [C2] Qualification: what it holds depends on the format -->
            <div class="tab-pane fade <?= $tab === 'qualification' ? 'show active' : '' ?>" id="tab-qualification" role="tabpanel">
                <?php if ($format === 'league'): ?>
                    <p class="rules-info"><i class="bi bi-info-circle"></i><span><strong>This competition is a league.</strong> Every team plays every other team once and the team at the top of the league table is the champion.
                        There is no knockout stage, so no team qualifies and there is nothing to set here.</span></p>
                <?php else: ?>
                    <?php if ($usesGroups): ?>
                        <h3 class="form-sec"><i class="bi bi-flag"></i>Knockout starts at</h3>
                        <div class="rule-grid rule-grid-3 ko-start <?= isset($errors['ko_teams']) ? 'has-error' : '' ?>" role="radiogroup" aria-label="Knockout starts at">
                            <?php foreach (KO_START as $n => $label): ?>
                                <label class="fmt-card">
                                    <input class="visually-hidden" type="radio" name="ko_teams" value="<?= $n ?>" <?= (int) $form['ko_teams'] === $n ? 'checked' : '' ?>>
                                    <span class="fmt-icon ko-n"><?= $n ?></span>
                                    <strong><?= e($label) ?></strong>
                                    <small><?= $n ?> teams go through from the groups.</small>
                                    <i class="bi bi-check-circle-fill fmt-tick" aria-hidden="true"></i>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <?= isset($errors['ko_teams']) ? '<div class="invalid-feedback d-block">' . e($errors['ko_teams']) . '</div>' : '' ?>
                    <?php endif; ?>
                    <div class="row g-4 <?= $usesGroups ? 'mt-1' : '' ?>">
                        <div class="col-xl-6">
                            <?php if ($usesGroups): ?>
                                <h3 class="form-sec"><i class="bi bi-grid-3x2-gap"></i>From the groups</h3>
                                <div class="rule-grid">
                                    <?php num('qualify_per_group', 'Teams qualifying per group', $form, $errors, 1, 4); ?>
                                    <?php num('best_thirds', 'Best third-placed teams', $form, $errors, 0, 8); ?>
                                </div>
                                <p class="qual-total" id="qual-summary"></p>
                            <?php else: ?>
                                <h3 class="form-sec"><i class="bi bi-diagram-3"></i>Who plays</h3>
                                <p class="rules-info"><i class="bi bi-info-circle"></i><span><strong>This competition is a knockout.</strong> Every approved team goes into the draw, so there is no qualification to set. Only the way a drawn match is settled is needed.</span></p>
                            <?php endif; ?>
                        </div>
                        <div class="col-xl-6">
                            <h3 class="form-sec"><i class="bi bi-trophy"></i>Drawn knockout match</h3>
                            <div class="rule-grid" role="radiogroup" aria-label="Drawn knockout match decided by">
                                <?php foreach (['et_pens' => ['bi-stopwatch', 'Extra time, then penalties', 'Two halves of extra time. Still level: a penalty shoot-out.'],
                                                'pens' => ['bi-bullseye', 'Penalties directly', 'No extra time. The shoot-out starts after full time.']] as $v => [$icon, $label, $help]): ?>
                                    <label class="fmt-card">
                                        <input class="visually-hidden" type="radio" name="ko_draw_rule" value="<?= $v ?>" <?= $form['ko_draw_rule'] === $v ? 'checked' : '' ?>>
                                        <span class="fmt-icon"><i class="bi <?= $icon ?>"></i></span>
                                        <strong><?= e($label) ?></strong>
                                        <small><?= e($help) ?></small>
                                        <i class="bi bi-check-circle-fill fmt-tick" aria-hidden="true"></i>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- [C3] Discipline and scheduling -->
            <div class="tab-pane fade <?= $tab === 'discipline' ? 'show active' : '' ?>" id="tab-discipline" role="tabpanel">
                <div class="row g-4">
                    <div class="col-xl-6">
                        <h3 class="form-sec"><i class="bi bi-shield-exclamation"></i>Discipline</h3>
                        <div class="rule-grid">
                            <?php num('yellow_limit', 'Yellow cards before a ban', $form, $errors, 1, 5, '<span class="ref-card is-yellow"></span>'); ?>
                            <?php num('red_ban', 'Matches banned for a red card', $form, $errors, 1, 5, '<span class="ref-card is-red"></span>'); ?>
                        </div>
                        <?php if ($usesGroups): ?>
                            <div class="form-check form-switch rule-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="clear_yellows" name="clear_yellows" value="1" <?= $form['clear_yellows'] ? 'checked' : '' ?>>
                                <label class="form-check-label" for="clear_yellows"><strong>Clear yellow cards after the group stage</strong><small>Players start the knockout stage with no yellow cards.</small></label>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="col-xl-6">
                        <h3 class="form-sec"><i class="bi bi-calendar-week"></i>Scheduling</h3>
                        <div class="rule-grid">
                            <?php num('max_per_day', 'Max matches per team per day', $form, $errors, 1, 3); ?>
                            <?php num('min_rest', 'Min rest between matches (minutes)', $form, $errors, 0, 240); ?>
                        </div>
                        <p class="rules-hint mt-2 mb-0"><i class="bi bi-info-circle me-1"></i>Rest is the time from the end of a team's match to the kick-off of its next match. 0 means no rest is needed.</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="card-footer reg-actions rules-foot">
            <span class="rules-hint me-auto">Save rules saves all three tabs. Changing the rules after matches are played recalculates the standings.</span>
            <a class="btn btn-outline-secondary" href="<?= url('admin/rules.php?tab=' . $tab) ?>">Cancel</a>
            <button class="btn btn-gold" type="submit">Save rules <i class="bi bi-arrow-right"></i></button>
        </div>
    </div>
</form>
<!-- ===== [D] Page script for the tabs and the tie-break order list ===== -->
<script>
    // Remember the open tab, so Save and Cancel come back to it.
    document.querySelectorAll('.rules-tabs [data-tab]').forEach(b => b.addEventListener('shown.bs.tab', () => {
        document.getElementById('tab').value = b.dataset.tab;
        history.replaceState(null, '', '?tab=' + b.dataset.tab);
    }));

    const TB_LABELS = <?= json_encode(TIEBREAKS) ?>;
    const N_GROUPS = <?= $nGroups ?>;
    const tbInput = document.getElementById('tiebreak_order');   // not on the page for a knockout competition
    let tbOrder = tbInput ? tbInput.value.split(',').filter(c => TB_LABELS[c]) : [];

    function tbRender() {
        const list = document.getElementById('tiebreak-list');
        list.innerHTML = '';
        tbOrder.forEach((code, i) => {
            const row = document.createElement('li');
            row.className = 'tb-row';
            row.innerHTML = `<span class="tb-rank">${i + 1}</span><span class="tb-name">${TB_LABELS[code]}</span>
                <button type="button" class="btn btn-sm btn-light" ${i === 0 ? 'disabled' : ''} onclick="tbMove(${i}, -1)" aria-label="Move up"><i class="bi bi-arrow-up"></i></button>
                <button type="button" class="btn btn-sm btn-light" ${i === tbOrder.length - 1 ? 'disabled' : ''} onclick="tbMove(${i}, 1)" aria-label="Move down"><i class="bi bi-arrow-down"></i></button>
                <button type="button" class="btn btn-sm btn-light text-danger" onclick="tbRemove(${i})" aria-label="Remove"><i class="bi bi-x-lg"></i></button>`;
            list.appendChild(row);
        });
        const unused = Object.keys(TB_LABELS).filter(c => !tbOrder.includes(c));
        document.getElementById('tiebreak-new').innerHTML = unused.map(c => `<option value="${c}">${TB_LABELS[c]}</option>`).join('');
        document.getElementById('tiebreak-add').style.display = unused.length ? '' : 'none';
        document.getElementById('tiebreak_order').value = tbOrder.join(',');
    }
    function tbMove(i, d) { [tbOrder[i], tbOrder[i + d]] = [tbOrder[i + d], tbOrder[i]]; tbRender(); }
    function tbRemove(i) { tbOrder.splice(i, 1); tbRender(); }
    function tbAdd() { const v = document.getElementById('tiebreak-new').value; if (v) { tbOrder.push(v); tbRender(); } }
    if (tbInput) tbRender();

    function qualSummary() {
        const el = document.getElementById('qual-summary');
        if (!el) return;
        const q = +document.getElementById('qualify_per_group').value || 0;
        const b = +document.getElementById('best_thirds').value || 0;
        const need = +(document.querySelector('[name=ko_teams]:checked')?.value || 0);
        const thirds = b ? ' + ' + b + ' best third' + (b === 1 ? '' : 's') : '';
        if (!N_GROUPS) {
            // Groups not drawn yet: say what the draw must give.
            el.className = 'qual-total';
            el.innerHTML = `<b>${need || '?'}</b><span>teams needed. The groups are not drawn yet: draw them so that groups × ${q}${thirds} = ${need || 'the teams needed'}.</span>`;
            return;
        }
        const total = N_GROUPS * q + b, ok = total === need;
        el.className = 'qual-total ' + (ok ? 'is-ok' : 'is-off');
        el.innerHTML = `<b>${total}${need ? '<small>/' + need + '</small>' : ''}</b><span>teams in the knockout stage: ${N_GROUPS} groups × ${q}${thirds}`
            + (need ? (ok ? ' <i class="bi bi-check-circle-fill"></i>' : ` · the ${KO_NAMES[need].toLowerCase()} needs ${need}, ${total < need ? 'add ' + (need - total) : 'remove ' + (total - need)}`) : '') + '</span>';
    }
    const KO_NAMES = <?= json_encode(KO_START) ?>;
    ['qualify_per_group', 'best_thirds'].forEach(id => document.getElementById(id)?.addEventListener('input', qualSummary));
    document.querySelectorAll('[name=ko_teams]').forEach(r => r.addEventListener('change', qualSummary));
    qualSummary();
</script>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
