<?php
/**
 * ============================================================================
 *  MODULE 8.0  Standings, Brackets and Public Portal
 *  PROGRAM     lk_8001 Calculate group standings (team manager view)  (DFD 8.1)
 *  SCREEN      Figure 4.18 Group Standings                    USER: Team manager
 * ============================================================================
 *  The group tables and top scorers of the category of the team chosen in
 *  the top bar. The manager's own team is shown in bold.
 * ============================================================================
 */
require __DIR__ . '/../includes/init.php';
$user = require_login('team_manager');
$team = current_team($pdo, $user);
if (!$team) {
    flash('info', 'Register your team first.');
    redirect('manager/team.php');
}
$s = $pdo->prepare('SELECT * FROM competitions WHERE competition_id = ?');
$s->execute([$team['competition_id']]);
$comp = $s->fetch();
$rules = category_rules($pdo, (int) $team['category_id']);
$standings = $comp['format'] !== 'knockout' ? group_standings($pdo, (int) $team['category_id'], $rules) : [];
$scorers = top_scorers($pdo, (int) $team['category_id'], 5);

$pageTitle = 'Standings';
$active = 'Standings';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <h1>Standings</h1>
    <p><?= e($team['comp_name']) ?> · <?= e($team['cat_name']) ?></p>
</div>
<?php if (!$standings): ?>
    <div class="card mb-4"><div class="card-body text-muted"><?= $comp['format'] === 'knockout' ? 'This competition is knockout only. See Knockout Bracket.' : 'The groups have not been drawn yet.' ?></div></div>
<?php else: ?>
    <div class="row g-4 mb-4">
        <?php render_group_tables($standings, $comp, $rules, (int) $team['team_id']); ?>
        <div class="col-xl-6"><?php render_standings_key($comp, $rules); ?></div>
    </div>
<?php endif; ?>
<div class="card" style="max-width: 640px">
    <div class="card-header">Top 5 scorers</div>
    <div class="card-body"><?php if ($scorers): render_scorer_bars($scorers); else: ?><span class="text-muted">No goals yet.</span><?php endif; ?></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
