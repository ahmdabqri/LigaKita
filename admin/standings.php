<?php
/**
 * ============================================================================
 *  MODULE 8.0  Standings, Brackets and Public Portal
 *  PROGRAM     lk_8001 Calculate group standings             (DFD 8.1)
 *  SCREEN      Figure 4.18 Group Standings (administrator view) USER: Administrator
 * ============================================================================
 *  Group tables of the category chosen in the top bar, worked out from the
 *  completed matches every time the page opens (group_standings() in
 *  includes/standings.php), with the top scorers. The public sees the same
 *  tables on the tournament page.
 *
 *  Sections in this file (search for the letter, e.g. "[B]"):
 *   [A] Work out the tables and the top scorers
 *   [B] Group tables and the key (league: full-width table, key as a note under it)
 *   [C] Top scorers, with a bar for each player's goals
 * ============================================================================
 */
require __DIR__ . '/../includes/init.php';
require_login('admin');
handle_context_switch($pdo);
$comp = current_competition($pdo);
$cat = current_category($pdo);

/* ----------------------------------------------------------------------------
 *  [A] Work out the tables and the top scorers
 * ---------------------------------------------------------------------------- */
if ($comp && $cat) {
    $rules = category_rules($pdo, (int) $cat['category_id']);
    $standings = $comp['format'] !== 'knockout' ? group_standings($pdo, (int) $cat['category_id'], $rules) : [];
    $scorers = top_scorers($pdo, (int) $cat['category_id'], 10);
}

$pageTitle = 'Standings';
$active = 'Standings';
$crumb = 'Matches / Standings';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <h1>Standings</h1>
        <p>Worked out from the completed matches and the competition rules each time the page opens.</p>
    </div>
    <?php if ($comp && $cat): ?><a class="btn btn-outline-secondary" target="_blank" href="<?= url('tournament.php?cat=' . $cat['category_id'] . '&tab=standings') ?>"><i class="bi bi-box-arrow-up-right me-1"></i>Public page</a><?php endif; ?>
</div>
<?php if (!$comp): need_setup('competition'); elseif (!$cat): need_setup('category'); else: ?>
    <!-- ===== [B] Group tables and the key ===== -->
    <?php if ($comp['format'] === 'knockout'): ?>
        <div class="card mb-4"><div class="card-body text-muted">This competition is knockout only, so it has no group tables. See <a href="<?= url('admin/knockout.php') ?>">Knockout Progression</a>.</div></div>
    <?php elseif (!$standings): ?>
        <div class="card mb-4"><div class="card-body text-muted">The groups of <?= e($cat['name']) ?> have not been drawn yet. <a href="<?= url('admin/groups.php') ?>">Go to Groups</a>.</div></div>
    <?php else: ?>
        <?php render_standings($standings, $comp, $rules); ?>
    <?php endif; ?>

    <!-- ===== [C] Top scorers ===== -->
    <div class="card">
        <div class="card-header">Top scorers · <?= e($cat['name']) ?></div>
        <div class="table-responsive">
            <table class="table align-middle mb-0" id="scorers-table">
                <thead><tr><th class="ps-3">Rank</th><th>Player</th><th>Team</th><th class="text-end">Matches</th><th class="pe-3" style="width: 34%">Goals</th></tr></thead>
                <tbody>
                <?php if (!$scorers): ?><tr><td colspan="5" class="text-muted text-center py-4">No goals recorded yet.</td></tr><?php endif; ?>
                <?php $max = max(array_column($scorers, 'goals') ?: [1]);
                foreach ($scorers as $p): ?>
                    <tr class="<?= $p['rank'] === 1 ? 'scorer-leader' : '' ?>">
                        <td class="ps-3"><?= $p['rank'] === 1 ? '<i class="bi bi-trophy-fill text-warning" title="Top scorer"></i>' : $p['rank'] ?></td>
                        <td><span class="text-muted small">No. <?= $p['jersey_no'] ?></span> <?= e($p['full_name']) ?></td><td><?= e($p['team_name']) ?></td>
                        <td class="text-end"><?= (int) $p['matches'] ?></td>
                        <td class="pe-3">
                            <div class="goal-bar" title="<?= $p['goals'] ?> goal<?= $p['goals'] > 1 ? 's' : '' ?>">
                                <div class="goal-bar-track"><span class="scorer-bar" style="width: <?= round($p['goals'] / $max * 100) ?>%"></span></div>
                                <span class="goal-bar-value"><?= $p['goals'] ?></span>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white small text-muted">Top 10. The bar is each player's goals against the top scorer. Players level on goals share the same rank; own goals are not counted.</div>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
