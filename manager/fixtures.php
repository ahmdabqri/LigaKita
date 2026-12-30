<?php
/**
 * ============================================================================
 *  MODULE 8.0  Standings, Brackets and Public Portal
 *  PROGRAM     lk_8003 Team fixtures and results            (DFD 8.3)
 *  SCREEN      Figure 4.22 Team Fixtures and Results         USER: Team manager
 * ============================================================================
 *  For the team chosen in the top bar: the next scheduled match, every
 *  completed match with W, D or L, the group table (lk_8001) and the team's
 *  totals. The work is done by team_record() in includes/portal.php.
 *
 *  Sections in this file (search for the letter, e.g. "[B]"):
 *   [A] Find the team and work out its record
 *   [B] Next match
 *   [C] Results with W / D / L
 *   [D] Group table and team record
 * ============================================================================
 */
require __DIR__ . '/../includes/init.php';
$user = require_login('team_manager');
$team = current_team($pdo, $user);
if (!$team) {
    flash('info', 'Register your team first.');
    redirect('manager/team.php');
}

/* ----------------------------------------------------------------------------
 *  [A] Find the team and work out its record
 * ---------------------------------------------------------------------------- */
$teamId = (int) $team['team_id'];
$s = $pdo->prepare('SELECT * FROM competitions WHERE competition_id = ?');
$s->execute([$team['competition_id']]);
$comp = $s->fetch();
$rules = category_rules($pdo, (int) $team['category_id']);
$rec = team_record($pdo, $teamId);
$myGroup = null;
foreach ($comp['format'] !== 'knockout' ? group_standings($pdo, (int) $team['category_id'], $rules) : [] as $gid => $g) {
    if (in_array($teamId, array_column($g['rows'], 'team_id'), true)) {
        $myGroup = [$gid => $g];
    }
}
$next = $rec['next'];

$pageTitle = 'Fixtures & Results';
$active = 'Fixtures & Results';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <h1><?= e($team['team_name']) ?>: Fixtures and Results</h1>
    <p><?= e($team['comp_name']) ?> · <?= e($team['cat_name']) ?><?= $myGroup ? ' · ' . ($comp['format'] === 'league' ? 'League' : 'Group ' . e(reset($myGroup)['name'])) : '' ?></p>
</div>
<?php if ($team['reg_status'] !== 'approved'): ?>
    <div class="alert alert-info">Fixtures and results are shown once the committee approves the team. Current status: <?= status_badge($team['reg_status']) ?></div>
<?php else: ?>
<div class="row g-4">
    <div class="col-xl-8">
        <!-- ===== [B] Next match ===== -->
        <div class="card mb-4" id="next-match">
            <div class="card-header">Next match</div>
            <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
                <?php if ($next): ?>
                    <div>
                        <div class="small text-muted"><?= e(stage_text($next, $comp['format'])) ?> · Match <?= $next['match_no'] ?> · <?= format_day($next['slot_date']) ?>, <?= format_kickoff($next['kickoff']) ?></div>
                        <div class="fs-4 fw-bold"><?= e($next['home_name'] ?? 'To be decided') ?> v <?= e($next['away_name'] ?? 'To be decided') ?></div>
                        <div class="small text-muted"><?= e($next['venue']) ?></div>
                    </div>
                    <a class="btn btn-outline-secondary" href="<?= url('manager/squad.php') ?>">View Squad Status</a>
                <?php else: ?>
                    <span class="text-muted">No match is scheduled for the team.</span>
                <?php endif; ?>
            </div>
        </div>
        <!-- ===== [C] Results with W / D / L ===== -->
        <div class="card">
            <div class="card-header">Results</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0" id="team-results">
                    <thead><tr><th class="ps-3">Date</th><th>Stage</th><th>Opponent</th><th>Score</th><th class="text-center pe-3">Result</th></tr></thead>
                    <tbody>
                    <?php if (!$rec['matches']): ?><tr><td colspan="5" class="text-muted text-center py-4">No results yet.</td></tr><?php endif; ?>
                    <?php foreach ($rec['matches'] as $m): $other = $m['side'] === 'home' ? 'away' : 'home'; ?>
                        <tr>
                            <td class="ps-3"><?= format_date($m['slot_date']) ?></td>
                            <td><?= e(stage_text($m, $comp['format'])) ?></td>
                            <td><?= e($m['opponent']) ?> <span class="small text-muted">(<?= $m['side'] === 'home' ? 'home' : 'away' ?>)</span></td>
                            <td class="text-nowrap"><?= $m['for'] ?> – <?= $m['against'] ?><?= $m['home_score_et'] !== null ? ' aet' : '' ?><?= $m['home_pens'] !== null ? ' (' . $m[$m['side'] . '_pens'] . ' – ' . $m[$other . '_pens'] . ' p)' : '' ?></td>
                            <td class="text-center pe-3"><span class="outcome outcome-<?= $m['outcome'] ?>"><?= $m['outcome'] ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white small text-muted">W = win, D = draw, L = loss. Scores are from your team's side; a knockout draw was decided by the penalties shown (p).</div>
        </div>
    </div>
    <!-- ===== [D] Group table and team record ===== -->
    <div class="col-xl-4">
        <?php if ($myGroup): ?><div class="mb-4"><?php render_group_tables($myGroup, $comp, $rules, $teamId, true); ?></div><?php endif; ?>
        <div class="card" id="team-record">
            <div class="card-header">Team record</div>
            <div class="card-body row g-3">
                <?php foreach (['p' => 'Played', 'w' => 'Won', 'd' => 'Drawn', 'l' => 'Lost', 'gf' => 'Goals for', 'ga' => 'Goals against'] as $k => $label): ?>
                    <div class="col-6"><div class="small text-muted"><?= $label ?></div><div class="stat" data-key="<?= $k ?>"><?= $rec['record'][$k] ?></div></div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
