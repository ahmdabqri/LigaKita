<?php
/**
 * ============================================================================
 *  MODULE 4.0  Team and Player Registration
 *  PROGRAM     lk_4003 Approve registration                  (DFD 4.3)
 *  SCREEN      Figure 4.8 Approve Registration               USER: Administrator
 * ============================================================================
 *  Lists the submitted teams of the category chosen in the top bar.
 *  Review runs the automatic checks again; the administrator approves
 *  the team or returns it to the manager with a reason.
 *
 *  Sections in this file (search for the letter, e.g. "[B]"):
 *   [A] Tabs and the team being reviewed
 *   [B] Form actions: [B1] approve, [B2] return with a reason
 *   [B0] Heading band, category switch and status tabs (Pending / Approved / Rejected)
 *   [C] Team list of the chosen status (full width)
 *   [D] Review panel under the list: details, automatic checks, decision, players
 * ============================================================================
 */
require __DIR__ . '/../includes/init.php';
require_login('admin');
handle_context_switch($pdo);
$comp = current_competition($pdo);
$cat = current_category($pdo);

/* ----------------------------------------------------------------------------
 *  [A] Tabs and the team being reviewed
 * ---------------------------------------------------------------------------- */
$tabs = ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'];
$tab = isset($tabs[$_GET['tab'] ?? '']) ? $_GET['tab'] : 'pending';
$reviewId = (int) ($_GET['review'] ?? $_POST['team_id'] ?? 0);

/** A team of the selected category with the fields that the checks need. */
function load_team(PDO $pdo, int $id, int $catId): ?array
{
    $s = $pdo->prepare('SELECT t.*, k.name AS cat_name, k.min_squad, k.max_squad, k.born_on_or_after, k.competition_id, k.reg_closes,
                               u.full_name AS manager_name, u.phone AS manager_phone,
                               (SELECT COUNT(*) FROM team_players tp WHERE tp.team_id = t.team_id) AS n_player,
                               (SELECT COUNT(*) FROM group_teams gt WHERE gt.team_id = t.team_id) AS in_group
                          FROM teams t JOIN categories k ON k.category_id = t.category_id JOIN users u ON u.user_id = t.manager_id
                         WHERE t.team_id = ? AND t.category_id = ?');
    $s->execute([$id, $catId]);
    return $s->fetch() ?: null;
}

$errors = [];
$reason = '';

/* ----------------------------------------------------------------------------
 *  [B] Form actions (POST)
 * ---------------------------------------------------------------------------- */
if ($cat && is_post()) {
    check_csrf();
    $action = $_POST['action'] ?? '';
    $team = load_team($pdo, $reviewId, (int) $cat['category_id']);
    if (!$team) {
        redirect('admin/registrations.php');
    }

    if ($action === 'approve') {
        // ---- [B1] Approve the team (every check must pass) ----
        if ($team['reg_status'] !== 'pending') {
            flash('warning', 'Only a pending registration can be approved.');
        } elseif (!checks_pass(registration_checks($pdo, $team))) {
            flash('danger', $team['team_name'] . ' cannot be approved because some checks failed. Return it to the manager with a reason.');
        } else {
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE teams SET reg_status = 'approved', reject_reason = NULL WHERE team_id = ?")->execute([$team['team_id']]);
            $pdo->prepare("UPDATE team_players SET status = 'approved' WHERE team_id = ?")->execute([$team['team_id']]);
            $pdo->commit();
            flash('success', $team['team_name'] . ' approved with ' . $team['n_player'] . ' players.');
        }
        redirect('admin/registrations.php?tab=approved&review=' . $team['team_id']);
    }

    if ($action === 'reject') {
        // ---- [B2] Return the team to the manager with a reason ----
        $reason = input('reason');
        if ($team['in_group']) {
            flash('danger', $team['team_name'] . ' is already placed in a group. Remove it from the group first.');
            redirect('admin/registrations.php?tab=' . $team['reg_status'] . '&review=' . $team['team_id']);
        }
        if ($reason === '' || mb_strlen($reason) > 255) {
            $errors['reason'] = 'Enter the reason (up to 255 characters) so the manager knows what to fix.';
            $tab = $team['reg_status'];
        } else {
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE teams SET reg_status = 'rejected', reject_reason = ? WHERE team_id = ?")->execute([$reason, $team['team_id']]);
            $pdo->prepare("UPDATE team_players SET status = 'pending' WHERE team_id = ?")->execute([$team['team_id']]);
            $pdo->commit();
            flash('success', $team['team_name'] . ' returned to the team manager.');
            redirect('admin/registrations.php?tab=rejected&review=' . $team['team_id']);
        }
    }
}

$counts = array_fill_keys(array_keys($tabs), 0) + ['draft' => 0];
$list = [];
$review = null;
if ($cat) {
    $s = $pdo->prepare('SELECT reg_status, COUNT(*) FROM teams WHERE category_id = ? GROUP BY reg_status');
    $s->execute([$cat['category_id']]);
    $counts = array_merge($counts, $s->fetchAll(PDO::FETCH_KEY_PAIR));

    $s = $pdo->prepare('SELECT t.team_id, t.team_name, t.logo_path, t.organisation, t.submitted_at, t.reg_status, u.full_name AS manager_name,
                               (SELECT COUNT(*) FROM team_players tp WHERE tp.team_id = t.team_id) AS n_player
                          FROM teams t JOIN users u ON u.user_id = t.manager_id
                         WHERE t.category_id = ? AND t.reg_status = ? ORDER BY t.submitted_at, t.team_name');
    $s->execute([$cat['category_id'], $tab]);
    $list = $s->fetchAll();

    if ($reviewId) {
        $review = load_team($pdo, $reviewId, (int) $cat['category_id']);
        if ($review && $review['reg_status'] === 'draft') {
            $review = null;
        }
    }
    if ($review) {
        $checks = registration_checks($pdo, $review);
        $players = team_players($pdo, (int) $review['team_id']);
    }
}

// Categories of the competition with the number of teams waiting (category switch), and the places taken.
$catList = [];
$places = [0, 0];
if ($comp) {
    $s = $pdo->prepare("SELECT k.category_id, k.name, (SELECT COUNT(*) FROM teams t WHERE t.category_id = k.category_id AND t.reg_status = 'pending') AS n_wait
                          FROM categories k WHERE k.competition_id = ? ORDER BY k.name");
    $s->execute([$comp['competition_id']]);
    $catList = $s->fetchAll();
}
if ($cat) {
    $places = [(int) $counts['approved'], (int) $cat['max_teams']];
    $daysLeft = (int) floor((strtotime($cat['reg_closes']) - strtotime(date('Y-m-d'))) / 86400);
}
$tiles = ['pending' => ['Pending', 'bi-hourglass-split', 'Submitted, not checked yet'], 'approved' => ['Approved', 'bi-check2-circle', 'In the category'],
    'rejected' => ['Rejected', 'bi-arrow-return-left', 'Returned to the manager']];

$pageTitle = 'Team Registrations';
$active = 'Registrations';
$crumb = 'Teams / Registrations';
$pageCss = ['assets/css/home.css', 'assets/css/manager.css', 'assets/css/admin.css'];
require __DIR__ . '/../includes/header.php';
?>
<!-- ===== [B0] Heading band, category switch and status tiles ===== -->
<section class="dash-band reg-band">
    <div class="reg-band-main">
        <span class="crest crest-lg crest-new rules-crest" aria-hidden="true"><?= $cat ? e($cat['name']) : '<i class="bi bi-clipboard-check"></i>' ?></span>
        <div>
            <p class="dash-kicker">Teams · Registrations</p>
            <h1 class="dash-title"><?= $comp ? e($comp['name']) : 'Team Registrations' ?></h1>
            <p class="dash-sub"><?= $cat ? 'Category ' . e($cat['name']) . ' · Check each team and its players, then approve it or return it to the manager.' : 'Check each team and its players, then approve or reject the registration.' ?></p>
        </div>
    </div>
    <?php if ($cat): ?>
        <div class="adm-progress" id="places-box">
            <span class="nm-kicker">Places taken</span>
            <div class="adm-progress-num"><b><?= $places[0] ?></b><span>of <?= $places[1] ?> teams approved</span></div>
            <div class="sm-bar"><i style="width: <?= $places[1] ? min(100, round($places[0] / $places[1] * 100)) : 0 ?>%"></i></div>
            <small><?= $places[0] >= $places[1] ? 'Category full' : ($daysLeft > 0 ? 'Registration closes in ' . $daysLeft . ' day' . ($daysLeft === 1 ? '' : 's') : ($daysLeft === 0 ? 'Registration closes today' : 'Registration closed on ' . format_date($cat['reg_closes']))) ?></small>
        </div>
    <?php endif; ?>
</section>
<?php if (!$comp): need_setup('competition'); elseif (!$cat): need_setup('category'); else: ?>
<div class="fx-list-head">
    <h2 class="block-title">Registrations for <?= e($cat['name']) ?></h2>
    <?php if (count($catList) > 1): ?>
        <nav class="sq-seg" aria-label="Category">
            <?php foreach ($catList as $k): ?>
                <a class="<?= (int) $k['category_id'] === (int) $cat['category_id'] ? 'active' : '' ?>" href="?ctx_cat=<?= $k['category_id'] ?>&tab=<?= e($tab) ?>"
                   title="<?= $k['n_wait'] ?> pending"><?= e($k['name']) ?><?php if ($k['n_wait']): ?><span class="seg-wait"><?= $k['n_wait'] ?></span><?php endif; ?></a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>
</div>
<div class="rules-tabbar page-bar mb-4" id="status-tabs">
    <ul class="nav rules-tabs" role="tablist">
        <?php foreach ($tiles as $k => [$label, $icon, $note]): ?>
            <li class="nav-item" role="presentation">
                <a class="nav-link <?= $tab === $k ? 'active' : '' ?>" href="?tab=<?= $k ?>" role="tab" aria-selected="<?= $tab === $k ? 'true' : 'false' ?>" title="<?= $note ?>"><i class="bi <?= $icon ?>"></i><?= $label ?> <span class="tab-count <?= $k === 'pending' && $counts[$k] ? 'is-wait' : '' ?>"><?= (int) $counts[$k] ?></span></a>
            </li>
        <?php endforeach; ?>
    </ul>
</div>

<!-- ===== [C] Team list of the chosen status ===== -->
<?php if (!$list): ?>
    <p class="block-empty">No <?= strtolower($tiles[$tab][0]) ?> teams in <?= e($cat['name']) ?>.</p>
<?php else: ?>
    <ul class="reg-list" id="team-list">
        <?php foreach ($list as $t):
            $short = $t['n_player'] < $cat['min_squad'];
            $pct = min(100, round($t['n_player'] / max(1, $cat['max_squad']) * 100)); ?>
            <li class="reg-row <?= $review && $review['team_id'] == $t['team_id'] ? 'is-open' : '' ?>">
                <?= team_crest($t['team_name'], $t['logo_path']) ?>
                <div class="rr-name"><strong><?= e($t['team_name']) ?></strong><span><?= e($t['manager_name']) ?><?= $t['organisation'] ? ' · ' . e($t['organisation']) : '' ?></span></div>
                <div class="rr-squad <?= $short ? 'is-short' : '' ?>" title="Squad: minimum <?= $cat['min_squad'] ?>, maximum <?= $cat['max_squad'] ?>">
                    <span><b><?= $t['n_player'] ?></b> players</span>
                    <div class="sm-bar"><i style="width: <?= $pct ?>%"></i></div>
                </div>
                <div class="rr-date"><span>Submitted</span><b><?= $t['submitted_at'] ? date('j M Y', strtotime($t['submitted_at'])) : '–' ?></b></div>
                <span class="rr-state st-<?= $tab === 'pending' && $short ? 'short' : e($t['reg_status']) ?>"><?= $tab === 'pending' && $short ? 'Incomplete' : $tiles[$t['reg_status']][0] ?></span>
                <a class="btn btn-sm <?= $review && $review['team_id'] == $t['team_id'] ? 'btn-ink' : 'btn-outline-secondary' ?>" href="?tab=<?= $tab ?>&review=<?= $t['team_id'] ?>#review">Review</a>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
<p class="comp-note mt-2"><i class="bi bi-info-circle"></i><span>Incomplete means the squad is below the minimum of <?= $cat['min_squad'] ?> players.<?= $counts['draft'] ? ' ' . $counts['draft'] . ' team' . ($counts['draft'] == 1 ? ' is' : 's are') . ' still a draft and not submitted yet.' : '' ?></span></p>

<?php if ($review):
    $ok = checks_pass($checks);
    $nBad = count(array_filter($checks, fn ($c) => !$c[0])); ?>
<!-- ===== [D] Review panel under the list ===== -->
<section class="review-card mt-4" id="review">
    <div class="review-head">
        <?= team_crest($review['team_name'], $review['logo_path'] ?? null, 'crest-lg') ?>
        <div class="rh-name">
            <span class="nm-kicker">Review</span>
            <strong><?= e($review['team_name']) ?></strong>
            <span><?= e($review['cat_name']) ?> · <?= $review['n_player'] ?> players (min <?= $review['min_squad'] ?>, max <?= $review['max_squad'] ?>)</span>
        </div>
        <span class="reg-status <?= ['pending' => 'st-pending', 'approved' => 'st-approved', 'rejected' => 'st-rejected'][$review['reg_status']] ?? 'st-draft' ?>"><?= $tiles[$review['reg_status']][0] ?? ucfirst($review['reg_status']) ?></span>
        <a class="btn btn-sm btn-outline-light" href="?tab=<?= $tab ?>" aria-label="Close the review"><i class="bi bi-x-lg"></i></a>
    </div>
    <div class="review-body">
        <div class="row g-4">
            <div class="col-xl-4">
                <h3 class="form-sec"><i class="bi bi-person-lines-fill"></i>Team details</h3>
                <dl class="rv-facts">
                    <div><dt>Manager</dt><dd><?= e($review['manager_name']) ?><?= $review['manager_phone'] ? '<small>' . e($review['manager_phone']) . '</small>' : '' ?></dd></div>
                    <div><dt>Organisation</dt><dd><?= e($review['organisation'] ?: '–') ?></dd></div>
                    <div><dt>Head coach</dt><dd><?= e($review['coach_name'] ?: '–') ?><?= $review['coach_phone'] ? '<small>' . e($review['coach_phone']) . '</small>' : '' ?></dd></div>
                    <div><dt>Kit</dt><dd><?= e(trim(($review['home_kit'] ?? '') . ($review['away_kit'] ? ' / ' . $review['away_kit'] : ''), ' /') ?: '–') ?></dd></div>
                    <?php if ($review['reject_reason']): ?><div class="is-reason"><dt>Reason returned</dt><dd><?= e($review['reject_reason']) ?></dd></div><?php endif; ?>
                </dl>
            </div>
            <div class="col-xl-4">
                <h3 class="form-sec"><i class="bi bi-list-check"></i>Automatic checks</h3>
                <ul class="check-list submit-checks list-unstyled mb-0">
                    <?php foreach ($checks as [$pass, $text]): ?>
                        <li class="<?= $pass ? 'is-ok' : 'is-bad' ?>"><i class="bi <?= $pass ? 'bi-check-lg' : 'bi-exclamation-circle-fill' ?>"></i><?= e($text) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="col-xl-4">
                <h3 class="form-sec"><i class="bi bi-hand-thumbs-up"></i>Decision</h3>
                <?php if ($review['reg_status'] !== 'rejected' && !$review['in_group']): ?>
                    <form method="post" novalidate class="rv-decide">
                        <?= csrf_field() ?>
                        <input type="hidden" name="team_id" value="<?= $review['team_id'] ?>">
                        <?php if ($review['reg_status'] === 'pending'): ?>
                            <p class="rv-verdict <?= $ok ? 'is-ok' : 'is-bad' ?>"><i class="bi <?= $ok ? 'bi-check-circle-fill' : 'bi-x-octagon-fill' ?>"></i><?= $ok ? 'All checks passed. The team can be approved.' : $nBad . ' check' . ($nBad === 1 ? '' : 's') . ' failed. Return the team with a reason.' ?></p>
                            <button class="btn btn-gold w-100 mb-3" name="action" value="approve" <?= $ok ? '' : 'disabled title="Some checks failed"' ?>><i class="bi bi-check2-circle"></i> Approve <?= e($review['team_name']) ?></button>
                        <?php endif; ?>
                        <label class="form-label" for="reason">Reason <?= $review['reg_status'] === 'pending' ? '(required to reject)' : '(required to return the team)' ?></label>
                        <textarea class="form-control mb-2 <?= inv($errors, 'reason') ?>" id="reason" name="reason" rows="3" maxlength="255" placeholder="Explain what the team must fix"><?= e($reason) ?></textarea>
                        <?= err($errors, 'reason') ?>
                        <button class="btn btn-outline-danger w-100" name="action" value="reject"><i class="bi bi-arrow-return-left"></i> <?= $review['reg_status'] === 'pending' ? 'Reject and return to manager' : 'Return to manager' ?></button>
                    </form>
                <?php elseif ($review['in_group']): ?>
                    <p class="rules-info"><i class="bi bi-lock"></i><span>This team is placed in a group, so its registration can no longer be changed here.</span></p>
                <?php else: ?>
                    <p class="rules-info"><i class="bi bi-info-circle"></i><span>Returned to the manager. It comes back to Pending when the manager fixes it and submits again.</span></p>
                <?php endif; ?>
            </div>
        </div>

        <h3 class="form-sec mt-4"><i class="bi bi-people"></i>Players (<?= count($players) ?>)</h3>
        <div class="table-responsive">
            <table class="table align-middle mb-0 squad-table rv-players">
                <thead><tr><th>No.</th><th>Name</th><th>MyKad / birth cert.</th><th>Date of birth</th><th>Position</th></tr></thead>
                <tbody>
                <?php if (!$players): ?><tr><td colspan="5" class="text-center text-muted py-3">No players added yet.</td></tr><?php endif; ?>
                <?php foreach ($players as $p): $old = $p['date_of_birth'] < $review['born_on_or_after']; ?>
                    <tr class="<?= $old ? 'is-over' : '' ?>">
                        <td><span class="jersey-no"><?= $p['jersey_no'] ?></span></td>
                        <td class="fw-semibold"><?= e($p['full_name']) ?><?= $old ? ' <span class="over-tag">Over age</span>' : '' ?></td>
                        <td class="text-muted"><?= e($p['id_number']) ?></td>
                        <td><?= format_date($p['date_of_birth']) ?></td>
                        <td><?= $p['position'] ? '<span class="pos-chip pos-' . e($p['position']) . '">' . e(POSITIONS[$p['position']] ?? $p['position']) . '</span>' : '–' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
