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
 *   [B] Group tables and the key
 *   [C] Top scorers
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
        <div class="row g-4 mb-4">
            <?php render_group_tables($standings, $comp, $rules); ?>
            <div class="col-xl-6"><?php render_standings_key($comp, $rules); ?></div>
        </div>
    <?php endif; ?>

    <!-- ===== [C] Top scorers ===== -->
    <div class="card">
        <div class="card-header">Top scorers · <?= e($cat['name']) ?></div>
        <div class="table-responsive">
            <table class="table align-middle mb-0" id="scorers-table">
                <thead><tr><th class="ps-3">Rank</th><th>Player</th><th>Team</th><th class="text-end">Matches</th><th class="text-end pe-3">Goals</th></tr></thead>
                <tbody>
                <?php if (!$scorers): ?><tr><td colspan="5" class="text-muted text-center py-4">No goals recorded yet.</td></tr><?php endif; ?>
                <?php foreach ($scorers as $p): ?>
                    <tr><td class="ps-3"><?= $p['rank'] ?></td><td>No. <?= $p['jersey_no'] ?> <?= e($p['full_name']) ?></td><td><?= e($p['team_name']) ?></td>
                        <td class="text-end"><?= (int) $p['matches'] ?></td><td class="text-end pe-3 fw-semibold"><?= $p['goals'] ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white small text-muted">Top 10. Players level on goals share the same rank; own goals are not counted.</div>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
