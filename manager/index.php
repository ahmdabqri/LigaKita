<?php
/**
 * ============================================================================
 *  MODULE 4.0  Team and Player Registration
 *  PROGRAM     Team manager dashboard (part of lk_9001)
 *  SCREEN      Team manager dashboard                        USER: Team manager
 * ============================================================================
 *  The manager's teams with their registration steps and next step, the
 *  next match of one team, and the competitions open for registration.
 *
 *  Sections in this file (search for the letter, e.g. "[B]"):
 *   [A] Load the club, teams and open competitions; pick the spotlight team
 *   [B] Greeting band with the manager's numbers
 *   [C] Team spotlight: next match (or latest result), record and form
 *   [D] My teams with registration steps and the next step
 *   [E] Competitions open for registration, with the days left
 *  Styles: assets/css/console.css, home.css (scoreboard, crests), manager.css
 * ============================================================================
 */
require __DIR__ . '/../includes/init.php';
$user = require_login('team_manager');

/* ----------------------------------------------------------------------------
 *  [A] Load the manager's club, teams and open competitions; the team in the
 *      spotlight is the one chosen in the top bar list (first visit: the first
 *      approved team with a match coming, else the first approved team)
 * ---------------------------------------------------------------------------- */
$s = $pdo->prepare('SELECT club_name FROM users WHERE user_id = ?');
$s->execute([$user['user_id']]);
$club = $s->fetchColumn();
$teams = my_teams($pdo, (int) $user['user_id']);
$open = $pdo->query("SELECT k.category_id, c.name AS comp, k.name AS cat, k.reg_closes, k.max_teams,
                            (SELECT COUNT(*) FROM teams t WHERE t.category_id = k.category_id AND t.reg_status = 'approved') AS taken
                       FROM categories k JOIN competitions c ON c.competition_id = k.competition_id
                      WHERE k.reg_closes >= CURDATE() ORDER BY k.reg_closes, c.name, k.name")->fetchAll();

$approved = array_values(array_filter($teams, fn ($t) => $t['reg_status'] === 'approved'));
if (isset($_GET['ctx_team']) || !empty($_SESSION['ctx_team'])) {
    // The team chosen in the top bar list (kept in the session for every page).
    $spot = current_team($pdo, $user);
} else {
    // First visit: the first approved team with a match coming, else the first approved team.
    $spot = null;
    foreach ($approved as $t) {
        if (team_record($pdo, (int) $t['team_id'])['next']) { $spot = $t; break; }
    }
    $spot ??= $approved[0] ?? $teams[0] ?? null;
    $_SESSION['ctx_team'] = $spot['team_id'] ?? 0;
}
$rec = $spot ? team_record($pdo, (int) $spot['team_id']) : null;
$players = array_sum(array_column($teams, 'n_player'));

/** Registration steps of a team: [label, state] with state done / now / todo / fail. */
function reg_steps(array $t): array
{
    $enough = $t['n_player'] >= $t['min_squad'];
    $st = $t['reg_status'];
    return [
        ['Team details', 'done'],
        ['Players ' . $t['n_player'] . '/' . $t['min_squad'], $enough ? 'done' : 'now'],
        ['Submitted', $st === 'pending' || $st === 'approved' ? 'done' : ($st === 'rejected' ? 'fail' : ($enough ? 'now' : 'todo'))],
        ['Approved', $st === 'approved' ? 'done' : ($st === 'pending' ? 'now' : 'todo')],
    ];
}

$pageTitle = 'Dashboard';
$active = 'Dashboard';
$pageCss = ['assets/css/home.css', 'assets/css/manager.css'];
require __DIR__ . '/../includes/header.php';
?>
<!-- ===== [B] Greeting band with the manager's numbers ===== -->
<section class="dash-band">
    <div>
        <p class="dash-kicker"><?= $club ? e($club) . ' · ' : '' ?>Team manager</p>
        <h1 class="dash-title">Welcome back, <?= e(explode(' ', $user['full_name'])[0]) ?></h1>
        <p class="dash-sub"><?= $spot && $rec['next'] ? 'Your next match is on ' . date('l, j F', strtotime($rec['next']['slot_date'])) . '.' : ($open ? 'Registration is open for ' . count($open) . ' ' . (count($open) === 1 ? 'category' : 'categories') . '.' : 'Here is how your teams are doing.') ?></p>
    </div>
    <div class="dash-numbers">
        <div class="dash-number"><b><?= count($teams) ?></b><span>Teams</span></div>
        <div class="dash-number"><b><?= count($approved) ?></b><span>Approved</span></div>
        <div class="dash-number"><b><?= $players ?></b><span>Players</span></div>
    </div>
</section>

<div class="row g-4">
    <div class="col-xl-8">
        <!-- ===== [C] Team spotlight: next match (or latest result) and the record ===== -->
        <?php if ($spot): $r = $rec['record']; $last = end($rec['matches']) ?: null; ?>
            <section class="mb-4" id="spotlight">
                <h2 class="block-title">Team spotlight</h2>
                <div class="spot-head">
                    <?= team_crest($spot['team_name'], $spot['logo_path'], 'crest-lg') ?>
                    <div class="spot-name"><strong><?= e($spot['team_name']) ?></strong><span><?= e($spot['comp_name']) ?> · <?= e($spot['cat_name']) ?></span></div>
                    <?php if ($spot['reg_status'] === 'approved'): ?><div class="spot-record" aria-label="Record">
                        <?php foreach (['p' => 'P', 'w' => 'W', 'd' => 'D', 'l' => 'L', 'gf' => 'GF', 'ga' => 'GA'] as $k => $lab): ?>
                            <span class="sr-<?= $k ?>"><b><?= $r[$k] ?></b><?= $lab ?></span>
                        <?php endforeach; ?>
                    </div><?php endif; ?>
                </div>
                <?php if ($spot['reg_status'] !== 'approved'): ?>
                    <div class="block-empty spot-pending"><?= status_badge($spot['reg_status']) ?>
                        <?= ['draft' => 'This team has not been submitted yet. Add the players and submit it for approval.', 'pending' => 'Waiting for the committee to approve this team. Fixtures appear here once it is approved and the fixtures are published.', 'rejected' => 'The committee sent this registration back. Fix it and submit again.'][$spot['reg_status']] ?? '' ?>
                        <a href="<?= url('manager/players.php?ctx_team=' . $spot['team_id']) ?>">Open registration <i class="bi bi-arrow-right"></i></a></div>
                <?php elseif ($rec['next']):
                    render_scoreboard($rec['next'], 'Next match', stage_text($rec['next']) . ' · Match ' . $rec['next']['match_no'], null, null, '', 'spot-match');
                elseif ($last):
                    render_scoreboard($last, $last['stage'] === 'final' ? 'The final' : 'Latest result', stage_text($last) . ' · Match ' . $last['match_no'], null, null, '', 'spot-match');
                else: ?>
                    <div class="block-empty">No fixtures for this team yet. They appear here once the committee publishes them.</div>
                <?php endif; ?>
                <?php if ($rec['matches']): ?>
                    <div class="spot-form">Recent form <?= form_badges(array_map(fn ($m) => ['r' => $m['outcome'], 'score' => $m['for'] . '–' . $m['against'], 'opp' => $m['opponent'], 'date' => $m['slot_date']], array_slice($rec['matches'], -5))) ?></div>
                <?php endif; ?>
                <div class="spot-links">
                    <a href="<?= url('manager/fixtures.php?ctx_team=' . $spot['team_id']) ?>"><i class="bi bi-calendar3"></i>Fixtures &amp; results</a>
                    <a href="<?= url('manager/squad.php?ctx_team=' . $spot['team_id']) ?>"><i class="bi bi-person-check"></i>Squad status</a>
                    <a href="<?= url('manager/standings.php?ctx_team=' . $spot['team_id']) ?>"><i class="bi bi-table"></i>Standings</a>
                </div>
            </section>
        <?php endif; ?>

        <!-- ===== [D] My teams with registration steps and the next step ===== -->
        <section id="my-teams">
            <h2 class="block-title">My teams</h2>
            <?php if (!$teams): ?><div class="block-empty">You have not registered a team yet.<?= $open ? ' Use <strong>Register a team</strong> to start.' : '' ?></div><?php endif; ?>
            <div class="team-grid">
                <?php foreach ($teams as $t):
                    [$next, $link] = match ($t['reg_status']) {
                        'draft' => $t['n_player'] < $t['min_squad'] ? ['Add players', 'manager/players.php'] : ['Submit for approval', 'manager/players.php'],
                        'rejected' => ['Fix and submit again', 'manager/players.php'],
                        'pending' => ['View registration', 'manager/players.php'],
                        default => ['View squad status', 'manager/squad.php'],
                    }; ?>
                    <article class="team-card st-<?= e($t['reg_status']) ?>">
                        <div class="tc-head">
                            <?= team_crest($t['team_name'], $t['logo_path']) ?>
                            <div class="tc-name"><strong><?= e($t['team_name']) ?></strong><span><?= e($t['comp_name']) ?></span><small><span class="tour-cat-chip"><?= e($t['cat_name']) ?></span>Season <?= e((string) $t['season']) ?></small></div>
                            <?= status_badge($t['reg_status']) ?>
                        </div>
                        <ol class="tc-steps">
                            <?php foreach (reg_steps($t) as [$label, $state]): ?>
                                <li class="is-<?= $state ?>"><span></span><?= e($label) ?></li>
                            <?php endforeach; ?>
                        </ol>
                        <?php if ($t['reg_status'] === 'rejected' && $t['reject_reason']): ?><p class="tc-reason"><i class="bi bi-exclamation-circle me-1"></i><?= e($t['reject_reason']) ?></p><?php endif; ?>
                        <a class="tc-next" href="<?= url($link . '?ctx_team=' . $t['team_id']) ?>"><?= e($next) ?> <i class="bi bi-arrow-right"></i></a>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    </div>

    <div class="col-xl-4">
        <!-- ===== [E] Competitions open for registration, with the days left ===== -->
        <section id="open-registration">
            <h2 class="block-title">Open for registration</h2>
            <?php if (!$open): ?><div class="block-empty">No competition is open for registration now.</div><?php endif; ?>
            <?php foreach ($open as $o): $days = (int) floor((strtotime($o['reg_closes']) - strtotime(date('Y-m-d'))) / 86400); ?>
                <div class="open-card">
                    <div class="oc-days <?= $days <= 7 ? 'is-soon' : '' ?>"><b><?= $days ?></b><span><?= $days === 1 ? 'day' : 'days' ?> left</span></div>
                    <div class="oc-body">
                        <strong><?= e($o['comp']) ?></strong>
                        <span><span class="tour-cat-chip"><?= e($o['cat']) ?></span> Closes <?= format_date($o['reg_closes']) ?></span>
                        <span class="oc-places"><?= (int) $o['taken'] ?> of <?= (int) $o['max_teams'] ?> places taken</span>
                        <?php $mine = array_values(array_filter($teams, fn ($t) => $t['category_id'] == $o['category_id'] && $t['reg_status'] !== 'rejected')); ?>
                        <?php if ($mine): ?>
                            <a class="btn btn-sm btn-outline-secondary oc-btn" href="<?= url('manager/team.php?ctx_team=' . $mine[0]['team_id']) ?>"><i class="bi bi-check2 me-1"></i>Registered: view team</a>
                        <?php elseif ($o['taken'] >= $o['max_teams']): ?>
                            <span class="btn btn-sm btn-outline-secondary oc-btn disabled" aria-disabled="true">Full</span>
                        <?php else: ?>
                            <a class="btn btn-sm btn-gold oc-btn" href="<?= url('manager/team.php?new=1&cat=' . $o['category_id']) ?>"><i class="bi bi-plus-lg me-1"></i>Register a team</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </section>
    </div>
</div>
<script src="<?= url('assets/js/countdown.js') ?>"></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
