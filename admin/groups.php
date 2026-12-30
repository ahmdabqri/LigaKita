<?php
/**
 * ============================================================================
 *  MODULE 2.0  Competition, Category and Group Management
 *  PROGRAM     lk_2004 Create groups and assign teams        (DFD 2.4)
 *  SCREEN      Figure 4.9 Groups                             USER: Administrator
 * ============================================================================
 *  The administrator enters the result of the draw, or lets the system
 *  draw the groups at random. Groups are locked once group fixtures
 *  are published (Module 5.0).
 *  League format: one group (A) holds every approved team, so there is no
 *  number of groups or teams per group. The page shows the league table and
 *  the draw gives each team its number (No. 1 to N), which decides the
 *  pairings of each round in the fixture generator (round 1: No. 1 v No. N).
 *
 *  Sections in this file (search for the letter, e.g. "[B]"):
 *   [A] Load the approved teams and the saved groups
 *   [B] Form layout (number of groups, teams per group; league: 1 x all)
 *   [C] Form actions: [C1] random draw, [C2] save or resize
 *   [B0] Heading band, category switch and notes
 *   [D] Groups screen (draw settings, one card per group, team list under them)
 *   [L] League screen (league table in draw order, or the live table once locked)
 *   [E] Page script: duplicate check and resize
 * ============================================================================
 */
require __DIR__ . '/../includes/init.php';
require_login('admin');
handle_context_switch($pdo);
$comp = current_competition($pdo);
$cat = current_category($pdo);

/* ----------------------------------------------------------------------------
 *  [A] Load the approved teams and the saved groups
 * ---------------------------------------------------------------------------- */
$teams = [];      // team_id => team_name (approved teams of the category)
$existing = [];   // group letter => [team_id, ...]
$locked = false;  // true when group fixtures already exist
if ($cat) {
    $s = $pdo->prepare("SELECT team_id, team_name, logo_path FROM teams WHERE category_id = ? AND reg_status = 'approved' ORDER BY team_name");
    $s->execute([$cat['category_id']]);
    $rows = $s->fetchAll();
    $teams = array_column($rows, 'team_name', 'team_id');
    $logos = array_column($rows, 'logo_path', 'team_id');   // for the team crests

    $s = $pdo->prepare('SELECT g.group_name, gt.team_id FROM `groups` g LEFT JOIN group_teams gt ON gt.group_id = g.group_id
                         WHERE g.category_id = ? ORDER BY g.group_name, gt.group_team_id');
    $s->execute([$cat['category_id']]);
    foreach ($s->fetchAll() as $r) {
        $existing[$r['group_name']] ??= [];
        if ($r['team_id']) {
            $existing[$r['group_name']][] = (int) $r['team_id'];
        }
    }
    $s = $pdo->prepare('SELECT COUNT(*) FROM matches WHERE category_id = ? AND group_id IS NOT NULL');
    $s->execute([$cat['category_id']]);
    $locked = $s->fetchColumn() > 0;
}

/* ----------------------------------------------------------------------------
 *  [B] Form layout (number of groups, teams per group)
 * ---------------------------------------------------------------------------- */
// Layout of the form: number of groups and teams per group
$nTeams = count($teams);
$isLeague = ($comp['format'] ?? '') === 'league';
if ($isLeague) {
    // A league is one group holding every approved team (and every team already placed).
    $nGroups = 1;
    $perGroup = max(2, $nTeams, count($existing['A'] ?? []));
} else {
    $nGroups = (int) ($_POST['n_groups'] ?? $_GET['n_groups'] ?? (count($existing) ?: min(4, max(1, (int) ceil($nTeams / 4)))));
    $perGroup = (int) ($_POST['per_group'] ?? $_GET['per_group'] ?? ($existing ? max(array_map('count', $existing)) : ($nGroups ? (int) ceil($nTeams / $nGroups) : 4)));
    $nGroups = max(1, min(8, $nGroups));
    $perGroup = max(2, min(8, $perGroup));
}
$letters = array_slice(range('A', 'H'), 0, $nGroups);

// Current placement shown in the form: saved groups, or what was just submitted / drawn
$placement = [];
foreach ($letters as $L) {
    $placement[$L] = array_pad(array_slice($existing[$L] ?? [], 0, $perGroup), $perGroup, 0);
}
$method = $_POST['method'] ?? 'manual';
$errors = [];

/* ----------------------------------------------------------------------------
 *  [C] Form actions (POST)
 * ---------------------------------------------------------------------------- */
if ($cat && is_post()) {
    check_csrf();
    $action = $_POST['action'] ?? '';
    if ($locked) {
        flash('danger', 'Group fixtures have already been generated for ' . $cat['name'] . ', so the groups can no longer be changed.');
        redirect('admin/groups.php');
    }
    if ($action === 'draw') {
        // ---- [C1] Random draw ----
        // Random draw: shuffle the approved teams and deal them into the groups in turn.
        $ids = array_keys($teams);
        shuffle($ids);
        foreach ($letters as $L) {
            $placement[$L] = array_fill(0, $perGroup, 0);
        }
        foreach ($ids as $i => $tid) {
            $g = $letters[$i % $nGroups];
            $slot = intdiv($i, $nGroups);
            if ($slot < $perGroup) {
                $placement[$g][$slot] = $tid;
            }
        }
        $method = 'random';
        if ($nTeams > $nGroups * $perGroup) {
            $errors[] = 'There are more teams (' . $nTeams . ') than places (' . ($nGroups * $perGroup) . '). Add groups or teams per group.';
        } else {
            flash('info', $isLeague ? 'Random draw done. Check the team numbers, then press Save League Draw to keep them.'
                                    : 'Random draw done. Check the groups, then press Save Groups to keep them.');
        }
    } elseif ($action === 'save' || $action === 'resize') {
        // ---- [C2] Save the groups, or redraw the form with a new size ----
        $sent = $_POST['slot'] ?? [];
        foreach ($letters as $L) {
            for ($i = 0; $i < $perGroup; $i++) {
                $tid = (int) ($sent[$L][$i] ?? 0);
                $placement[$L][$i] = isset($teams[$tid]) ? $tid : 0;
            }
        }
        if ($action === 'save') {
            $placed = array_filter(array_merge(...array_values($placement)));
            $counts = array_count_values($placed);
            $dups = array_keys(array_filter($counts, fn ($n) => $n > 1));
            $missing = array_diff(array_keys($teams), $placed);
            foreach ($dups as $tid) {
                $errors[] = e($teams[$tid]) . ($isLeague ? ' is given more than one number.' : ' is placed in more than one place.');
            }
            if ($missing) {
                $errors[] = 'Not placed yet: ' . implode(', ', array_map(fn ($t) => e($teams[$t]), $missing)) . '.';
            }
            foreach ($letters as $L) {
                if (count(array_filter($placement[$L])) < 2) {
                    $errors[] = $isLeague ? 'A league needs at least 2 teams.' : "Group $L needs at least 2 teams.";
                }
            }
            if (!$errors) {
                $pdo->beginTransaction();
                $pdo->prepare('DELETE FROM `groups` WHERE category_id = ?')->execute([$cat['category_id']]); // placements are removed with them
                $insG = $pdo->prepare('INSERT INTO `groups` (category_id, group_name) VALUES (?, ?)');
                $insT = $pdo->prepare('INSERT INTO group_teams (group_id, team_id) VALUES (?, ?)');
                foreach ($letters as $L) {
                    $insG->execute([$cat['category_id'], $L]);
                    $gid = (int) $pdo->lastInsertId();
                    foreach (array_filter($placement[$L]) as $tid) {
                        $insT->execute([$gid, $tid]);
                    }
                }
                $pdo->commit();
                flash('success', $isLeague ? 'League draw saved for ' . $cat['name'] . '.' : $nGroups . ' groups saved for ' . $cat['name'] . '.');
                redirect('admin/groups.php');
            }
        }
    }
}

// League locked: the live league table, with each team's draw number.
$table = [];
$drawNo = [];
if ($isLeague && $locked) {
    $st = array_values(group_standings($pdo, (int) $cat['category_id'], category_rules($pdo, (int) $cat['category_id'])));
    $table = $st[0]['rows'] ?? [];
    $drawNo = array_flip($existing['A'] ?? []);
}

// Categories of the competition with a mark for the ones whose groups (league order) are saved.
$catList = [];
if ($comp) {
    $s = $pdo->prepare('SELECT k.category_id, k.name, EXISTS (SELECT 1 FROM `groups` g WHERE g.category_id = k.category_id) AS drawn
                          FROM categories k WHERE k.competition_id = ? ORDER BY k.name');
    $s->execute([$comp['competition_id']]);
    $catList = $s->fetchAll();
}
$logos ??= [];
$crest = fn (int $tid) => team_crest($teams[$tid] ?? null, $logos[$tid] ?? null);
[$stText, $stCls] = $locked ? ['Locked: fixtures published', 'st-draft'] : ($existing ? ['Draw saved', 'st-approved'] : ['Not drawn yet', 'st-pending']);
$word = $isLeague ? 'league order' : 'groups';

$pageTitle = $isLeague ? 'League Teams' : 'Groups';
$active = 'Groups';
$crumb = 'Competition Setup / Groups';
$pageCss = ['assets/css/home.css', 'assets/css/manager.css', 'assets/css/admin.css'];
require __DIR__ . '/../includes/header.php';
?>
<!-- ===== [B0] Heading band, category switch and notes ===== -->
<section class="dash-band reg-band">
    <div class="reg-band-main">
        <span class="crest crest-lg crest-new rules-crest" aria-hidden="true"><?= $cat ? e($cat['name']) : '<i class="bi bi-grid-3x2-gap"></i>' ?></span>
        <div>
            <p class="dash-kicker">Competition setup · <?= $isLeague ? 'League teams' : 'Groups' ?></p>
            <h1 class="dash-title"><?= $comp ? e($comp['name']) : 'Groups' ?></h1>
            <p class="dash-sub"><?= $cat ? 'Category ' . e($cat['name']) . ' · ' . e(FORMATS[$comp['format']]) . ' · ' . $nTeams . ' approved team' . ($nTeams === 1 ? '' : 's')
                : 'Create the groups and place the approved teams into them.' ?></p>
        </div>
    </div>
    <?php if ($cat && $teams && $comp['format'] !== 'knockout'): ?>
        <div class="reg-band-side"><span class="reg-status <?= $stCls ?>"><?= $stText ?></span></div>
    <?php endif; ?>
</section>
<?php if (!$comp): need_setup('competition'); elseif (!$cat): need_setup('category'); else: ?>
<div class="fx-list-head">
    <h2 class="block-title"><?= $isLeague ? 'League order for ' : 'Groups for ' ?><?= e($cat['name']) ?></h2>
    <?php if (count($catList) > 1): ?>
        <nav class="sq-seg" aria-label="Category">
            <?php foreach ($catList as $k): ?>
                <a class="<?= (int) $k['category_id'] === (int) $cat['category_id'] ? 'active' : '' ?>" href="?ctx_cat=<?= $k['category_id'] ?>"
                   title="<?= $k['drawn'] ? 'Draw saved' : 'Not drawn yet' ?>"><?= e($k['name']) ?><span><i class="bi <?= $k['drawn'] ? 'bi-check-circle-fill rs-set' : 'bi-circle rs-unset' ?>"></i></span></a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>
</div>
<?php if ($comp['format'] === 'knockout'): ?>
    <div class="alert alert-info reg-note"><i class="bi bi-info-circle"></i><div>This competition uses the Knockout format, so it has no group stage. Groups are used only by the League and Group stage + Knockout formats.</div></div>
<?php endif; ?>
<?php if ($locked): ?>
    <div class="alert alert-secondary reg-note"><i class="bi bi-lock"></i><div><?= $isLeague ? 'League' : 'Group' ?> fixtures have already been generated for <?= e($cat['name']) ?>.
        <?= $isLeague ? 'The team numbers can no longer be changed. The table below is the league table as it stands now.' : 'The groups are shown below but can no longer be changed.' ?></div></div>
<?php endif; ?>
<?php if ($errors): ?>
    <div class="alert alert-danger reg-note"><i class="bi bi-exclamation-octagon"></i><div><strong>The <?= $word ?> were not saved.</strong><ul class="mb-0 ps-3"><?php foreach ($errors as $m): ?><li><?= $m ?></li><?php endforeach; ?></ul></div></div>
<?php endif; ?>
<?php if (!$teams): ?>
    <p class="block-empty">There are no approved teams in <?= e($cat['name']) ?> yet. Teams appear here after their registration is approved.</p>
<?php else: ?>
<!-- ===== [D] Groups screen (draw settings, one card per group, team list under them) ===== -->
<form method="post" id="groups-form">
    <?= csrf_field() ?>
    <?php if (!$locked): ?>
    <div class="draw-bar mb-4">
        <?php if (!$isLeague): ?>
            <div class="draw-field">
                <label class="form-label" for="n_groups">Groups</label>
                <select class="form-select" id="n_groups" name="n_groups" onchange="resize()">
                    <?php for ($i = 1; $i <= 8; $i++): ?><option <?= $i === $nGroups ? 'selected' : '' ?>><?= $i ?></option><?php endfor; ?>
                </select>
            </div>
            <div class="draw-field">
                <label class="form-label" for="per_group">Teams per group</label>
                <select class="form-select" id="per_group" name="per_group" onchange="resize()">
                    <?php for ($i = 2; $i <= 8; $i++): ?><option <?= $i === $perGroup ? 'selected' : '' ?>><?= $i ?></option><?php endfor; ?>
                </select>
            </div>
            <div class="draw-places <?= $nGroups * $perGroup < $nTeams ? 'is-short' : '' ?>"><b><?= $nGroups * $perGroup ?></b><span>places for <?= $nTeams ?> teams</span></div>
        <?php endif; ?>
        <div class="draw-field">
            <span class="form-label d-block">How the teams are placed</span>
            <div class="draw-method" role="radiogroup" aria-label="Assignment method">
                <input class="btn-check" type="radio" name="method" id="m1" value="manual" <?= $method === 'manual' ? 'checked' : '' ?>>
                <label for="m1"><i class="bi bi-pencil-square"></i> Enter the draw result</label>
                <input class="btn-check" type="radio" name="method" id="m2" value="random" <?= $method === 'random' ? 'checked' : '' ?>>
                <label for="m2"><i class="bi bi-shuffle"></i> Random draw</label>
            </div>
        </div>
        <button class="btn btn-ink ms-auto" name="action" value="draw" onclick="return confirmDraw()"><i class="bi bi-shuffle"></i> Run Random Draw</button>
    </div>
    <?php endif; ?>

    <?php if ($isLeague): ?>
    <!-- ===== [L] League screen (league table in draw order, or the live table once locked) ===== -->
    <div class="card league-card">
        <div class="table-responsive">
            <table class="table align-middle mb-0 league-draw">
                <thead><tr>
                    <th class="ps-3" style="width: 4.5rem"><?= $locked ? 'Pos' : 'No.' ?></th><th>Team</th><?php if ($locked): ?><th class="text-center">No.</th><?php endif; ?>
                    <th class="text-center">P</th><th class="text-center">W</th><th class="text-center">D</th><th class="text-center">L</th>
                    <th class="text-center">GF</th><th class="text-center">GA</th><th class="text-center">GD</th><th class="text-center pe-3">Pts</th>
                </tr></thead>
                <tbody>
                <?php if ($locked): foreach ($table as $r): ?>
                    <tr>
                        <td class="ps-3"><span class="slot-no"><?= (int) $r['pos'] ?></span></td>
                        <td><span class="team-cell"><?= $crest((int) $r['team_id']) ?><?= e($r['team_name']) ?></span></td>
                        <td class="text-center text-muted"><?= isset($drawNo[$r['team_id']]) ? $drawNo[$r['team_id']] + 1 : '–' ?></td>
                        <?php foreach (['p', 'w', 'd', 'l', 'gf', 'ga'] as $k): ?><td class="text-center"><?= (int) $r[$k] ?></td><?php endforeach; ?>
                        <td class="text-center"><?= $r['gd'] > 0 ? '+' . $r['gd'] : (int) $r['gd'] ?></td><td class="text-center pe-3 fw-bold"><?= (int) $r['pts'] ?></td>
                    </tr>
                <?php endforeach; else: foreach ($placement['A'] as $i => $tid): ?>
                    <tr>
                        <td class="ps-3"><span class="slot-no"><?= $i + 1 ?></span></td>
                        <td style="min-width: 220px">
                            <select class="form-select team-slot" name="slot[A][<?= $i ?>]" data-label="No. <?= $i + 1 ?>" aria-label="Team number <?= $i + 1 ?>">
                                <option value="0">– Choose team –</option>
                                <?php foreach ($teams as $id => $name): ?>
                                    <option value="<?= $id ?>" <?= $id === $tid ? 'selected' : '' ?>><?= e($name) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <?php for ($k = 0; $k < 7; $k++): ?><td class="text-center text-muted">0</td><?php endfor; ?><td class="text-center pe-3 text-muted">0</td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <p class="comp-note mt-2"><i class="bi bi-info-circle"></i><span><?= $locked
        ? 'Pos is the position in the table now. No. is the team number from the draw, which was used to make the fixtures. <a href="' . url('admin/standings.php') . '">Full standings</a>'
        : 'The number decides the fixtures: in round 1, No. 1 plays No. ' . count($placement['A']) . ', No. 2 plays No. ' . (count($placement['A']) - 1) . ', and so on. The table fills in as results are recorded.' ?></span></p>
    <?php else: ?>
    <div class="group-grid" id="group-cards">
        <?php foreach ($letters as $L):
            $filled = count(array_filter($placement[$L])); ?>
            <div class="grp-card">
                <div class="grp-head">
                    <span class="grp-letter"><?= $L ?></span>
                    <strong>Group <?= $L ?></strong>
                    <span class="grp-count"><?= $filled ?>/<?= $perGroup ?> teams</span>
                </div>
                <ol class="grp-slots">
                    <?php foreach ($placement[$L] as $i => $tid): ?>
                        <li>
                            <span class="slot-no"><?= $L . ($i + 1) ?></span>
                            <?php if ($locked): ?>
                                <span class="team-cell"><?= $tid ? $crest($tid) . e($teams[$tid]) : '<span class="text-muted">Empty</span>' ?></span><input type="hidden" class="team-slot" value="<?= (int) $tid ?>" data-label="<?= $L ?>">
                            <?php else: ?>
                                <select class="form-select team-slot" name="slot[<?= $L ?>][<?= $i ?>]" data-label="<?= $L ?>" aria-label="Group <?= $L ?> place <?= $i + 1 ?>">
                                    <option value="0">– Choose team –</option>
                                    <?php foreach ($teams as $id => $name): ?>
                                        <option value="<?= $id ?>" <?= $id === $tid ? 'selected' : '' ?>><?= e($name) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if (!$locked): ?>
    <div class="draw-foot mt-4">
        <span class="rules-hint me-auto"><?= $isLeague ? 'Each team gets one number only.' : 'Each team can be placed in one group only.' ?> Changing the <?= $word ?> is possible until the fixtures are published.</span>
        <a class="btn btn-outline-secondary" href="<?= url('admin/groups.php') ?>">Cancel</a>
        <button class="btn btn-gold" name="action" value="save"><?= $isLeague ? 'Save league draw' : 'Save groups' ?> <i class="bi bi-arrow-right"></i></button>
    </div>
    <?php endif; ?>

    <!-- Approved teams with the group (league: number) each one is placed in -->
    <section class="mt-4">
        <div class="fx-list-head">
            <h2 class="block-title">Approved teams</h2>
            <span class="team-left" id="unplaced-count"></span>
        </div>
        <ul class="team-chips" id="team-list">
            <?php foreach ($teams as $tid => $name): ?>
                <li data-team="<?= $tid ?>"><?= $crest($tid) ?><span class="tc-label"><?= e($name) ?></span><span class="badge">–</span></li>
            <?php endforeach; ?>
        </ul>
    </section>
    <input type="hidden" name="action" value="" id="resize-action" disabled>
</form>
<!-- ===== [E] Page script: duplicate check and resize ===== -->
<script>
    const DRAW_NO = <?= json_encode(array_map(fn ($i) => $i + 1, $drawNo), JSON_FORCE_OBJECT) ?>;
    // Show which group (league: which number) each team is in, and mark a team chosen twice in red.
    function refresh() {
        const where = {}, count = {};
        document.querySelectorAll('.team-slot').forEach(s => {
            s.classList.remove('dup');
            if (s.value !== '0') { count[s.value] = (count[s.value] || 0) + 1; where[s.value] = (where[s.value] || []).concat(s.dataset.label); }
        });
        document.querySelectorAll('.team-slot').forEach(s => { if (count[s.value] > 1) s.classList.add('dup'); });
        document.querySelectorAll('.grp-card').forEach(c => {   // "n/size teams" in each group heading
            const slots = c.querySelectorAll('.team-slot');
            c.querySelector('.grp-count').textContent = [...slots].filter(s => s.value !== '0').length + '/' + slots.length + ' teams';
        });
        let unplaced = 0;
        document.querySelectorAll('#team-list li').forEach(li => {
            const g = where[li.dataset.team], badge = li.querySelector('.badge');
            badge.textContent = g ? g.join(', ') : '–';
            badge.className = 'badge ' + (!g ? 'is-none' : g.length > 1 ? 'is-dup' : 'is-placed');
            li.classList.toggle('is-placed', !!g);
            if (!g) unplaced++;
        });
        const left = document.getElementById('unplaced-count');
        left.textContent = unplaced ? unplaced + ' not placed yet' : 'All teams are placed';
        left.classList.toggle('is-done', !unplaced);
        // League locked: the team list shows the saved numbers (there are no selects on the page).
        <?php if ($isLeague && $locked): ?>document.querySelectorAll('#team-list li').forEach(li => { const n = DRAW_NO[li.dataset.team]; const b = li.querySelector('.badge'); b.textContent = n ? 'No. ' + n : '–'; b.className = 'badge is-placed'; li.classList.add('is-placed'); });
        document.getElementById('unplaced-count').textContent = 'All teams are placed'; document.getElementById('unplaced-count').classList.add('is-done');<?php endif; ?>
    }
    document.querySelectorAll('.team-slot').forEach(s => s.addEventListener('change', refresh));
    refresh();

    // Changing the number of groups or teams per group redraws the form, keeping the current choices.
    function resize() {
        const a = document.getElementById('resize-action');
        a.disabled = false; a.value = 'resize';
        document.getElementById('groups-form').submit();
    }
    function confirmDraw() {   // asks only when teams are already placed
        const any = [...document.querySelectorAll('.team-slot')].some(s => s.value !== '0');
        return !any || confirm('Replace the current placement with a random draw?');
    }
</script>
<?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
