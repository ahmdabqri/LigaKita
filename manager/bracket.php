<?php
/**
 * ============================================================================
 *  MODULE 8.0  Standings, Brackets and Public Portal
 *  PROGRAM     lk_8002 Knockout bracket (team manager view)   (DFD 8.2)
 *  SCREEN      Figure 4.19 Knockout Bracket                   USER: Team manager
 * ============================================================================
 *  The knockout bracket of the category of the team chosen in the top bar,
 *  drawn by render_bracket() in includes/portal.php.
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
$s = $pdo->prepare('SELECT * FROM categories WHERE category_id = ?');
$s->execute([$team['category_id']]);
$cat = $s->fetch();

$pageTitle = 'Knockout Bracket';
$active = 'Knockout Bracket';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <h1>Knockout Bracket</h1>
    <p><?= e($team['comp_name']) ?> · <?= e($team['cat_name']) ?></p>
</div>
<?php if ($comp['format'] === 'league'): ?>
    <div class="card"><div class="card-body text-muted">This competition is a league, so it has no knockout stage.</div></div>
<?php else: render_bracket($pdo, $comp, $cat, category_rules($pdo, (int) $cat['category_id'])); endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
