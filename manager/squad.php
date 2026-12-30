<?php
/**
 * ============================================================================
 *  MODULE 4.0  Team and Player Registration
 *  PROGRAM     lk_4004 View squad status                     (DFD 4.4)
 *  SCREEN      Figure 4.21 Squad Status                      USER: Team manager
 * ============================================================================
 *  Shows the team manager which approved players can play in the next
 *  match: Eligible, Suspended, or At risk (one more yellow card means a
 *  ban). The status is worked out by squad_status() in includes/teams.php.
 *
 *  Sections in this file (search for the letter, e.g. "[B]"):
 *   [A] Work out each player's status
 *   [B0] Heading band: team and the next match
 *   [B1] Counts: Eligible, Suspended, At risk (click to filter)
 *   [B] Player list with status filter (HTML)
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
 *  [A] Work out each player's status (Eligible, Suspended, At risk)
 * ---------------------------------------------------------------------------- */
$data = squad_status($pdo, $team);
$players = $data['players'];
$count = array_count_values(array_column($players, 'state')) + ['Eligible' => 0, 'Suspended' => 0, 'At risk' => 0];
$filter = in_array($_GET['status'] ?? '', ['Eligible', 'Suspended', 'At risk'], true) ? $_GET['status'] : '';
$shown = $filter ? array_filter($players, fn ($p) => $p['state'] === $filter) : $players;
$next = $data['next'];

$pageTitle = 'Squad Status';
$active = 'Squad Status';
$pageCss = ['assets/css/home.css', 'assets/css/manager.css'];
require __DIR__ . '/../includes/header.php';
$states = ['Eligible' => ['bi-check-circle-fill', 'Eligible'], 'Suspended' => ['bi-slash-circle-fill', 'Suspended'], 'At risk' => ['bi-exclamation-triangle-fill', 'At risk']];
?>
<!-- ===== [B0] Heading band: team and the next match ===== -->
<section class="dash-band reg-band">
    <div class="reg-band-main">
        <?= team_crest($team['team_name'], $team['logo_path'] ?? null, 'crest-lg') ?>
        <div>
            <p class="dash-kicker">Squad status</p>
            <h1 class="dash-title"><?= e($team['team_name']) ?></h1>
            <p class="dash-sub"><?= e($team['comp_name']) ?> · <?= e($team['cat_name']) ?> · Who can play in the next match</p>
        </div>
    </div>
    <div class="next-mini">
        <span class="nm-kicker">Next match<?= $next ? ' · ' . e(stage_text($next, $team['comp_format'] ?? null)) : '' ?></span>
        <?php if ($next): ?>
            <div class="nm-vs"><span>v</span><?= team_crest($next['opponent'] ?? null) ?><strong><?= e($next['opponent'] ?? 'To be decided') ?></strong></div>
            <div class="nm-meta"><i class="bi bi-calendar3"></i><?= date('D d/m/Y', strtotime($next['slot_date'])) ?> · <?= date('g:i a', strtotime($next['kickoff'])) ?></div>
            <div class="nm-meta"><i class="bi bi-geo-alt"></i><?= e($next['venue']) ?></div>
        <?php else: ?>
            <div class="nm-meta mt-1">No match is scheduled for the team yet.</div>
        <?php endif; ?>
    </div>
</section>
<?php if ($team['reg_status'] !== 'approved'): ?>
    <div class="alert alert-info reg-note"><i class="bi bi-info-circle"></i><div>The squad status is shown once the committee approves the team. Current status: <?= status_badge($team['reg_status']) ?></div></div>
<?php else: ?>
<!-- ===== [B1] Counts: Eligible, Suspended, At risk (click to filter) ===== -->
<div class="row g-3 mb-4">
    <?php foreach ([['Eligible', 'Eligible to play', 'of ' . count($players) . ' approved players'],
                    ['Suspended', 'Suspended', 'Misses the next match'],
                    ['At risk', 'At risk', $data['limit'] > 1 ? 'One more yellow card means a ban' : 'Not used when one yellow card means a ban']] as [$key, $label, $note]): ?>
        <div class="col-4">
            <a class="sq-tile st-<?= strtolower(str_replace(' ', '-', $key)) ?> <?= $filter === $key ? 'active' : '' ?>" href="?status=<?= $filter === $key ? '' : urlencode($key) ?>">
                <span class="sq-icon"><i class="bi <?= $states[$key][0] ?>"></i></span>
                <span class="sq-text"><span class="sq-label"><?= $label ?></span><b><?= $count[$key] ?></b><small><?= e($note) ?></small></span>
            </a>
        </div>
    <?php endforeach; ?>
</div>
<!-- ===== [B] Player list with status filter ===== -->
<div class="card">
    <div class="card-header d-flex flex-wrap align-items-center gap-2">
        <span class="me-auto">Players</span>
        <nav class="sq-seg" aria-label="Status">
            <a href="?" class="<?= $filter === '' ? 'active' : '' ?>">All <span><?= count($players) ?></span></a>
            <?php foreach (['Eligible', 'Suspended', 'At risk'] as $st): ?>
                <a href="?status=<?= urlencode($st) ?>" class="<?= $filter === $st ? 'active' : '' ?>"><?= $st ?> <span><?= $count[$st] ?></span></a>
            <?php endforeach; ?>
        </nav>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0 squad-table">
            <thead><tr><th>No.</th><th>Player</th><th>Position</th><th class="text-center">Goals</th><th>Yellow</th><th class="text-center">Red</th><th>Next match</th><th>Note</th></tr></thead>
            <tbody>
            <?php if (!$shown): ?><tr><td colspan="8" class="text-center text-muted py-5"><i class="bi bi-people d-block fs-2 mb-2"></i>No players to show.</td></tr><?php endif; ?>
            <?php foreach ($shown as $p): ?>
                <tr class="<?= $p['state'] === 'Suspended' ? 'is-banned' : '' ?>">
                    <td><span class="jersey-no"><?= $p['jersey_no'] ?></span></td>
                    <td class="text-nowrap fw-semibold"><?= $p['photo_path'] ? '<img class="player-thumb me-2" src="' . e(url($p['photo_path'])) . '" alt="">' : '<span class="player-thumb me-2"><i class="bi bi-person"></i></span>' ?><?= e($p['full_name']) ?></td>
                    <td><?= $p['position'] ? '<span class="pos-chip pos-' . e($p['position']) . '">' . e(POSITIONS[$p['position']]) . '</span>' : '<span class="text-secondary">–</span>' ?></td>
                    <td class="text-center"><?= (int) $p['goals'] ? '<span class="sq-goals"><i class="ev-ball"></i>' . (int) $p['goals'] . '</span>' : '<span class="text-secondary">0</span>' ?></td>
                    <td>
                        <span class="sq-cards" title="<?= (int) $p['yellows'] ?> yellow card(s) in all; <?= (int) $p['current_yellows'] ?> of <?= $data['limit'] ?> towards the next ban">
                            <?php for ($i = 0; $i < $data['limit']; $i++): ?><i class="yc <?= $i < $p['current_yellows'] ? 'on' : '' ?>"></i><?php endfor; ?>
                            <small><?= (int) $p['yellows'] ?></small>
                        </span>
                    </td>
                    <td class="text-center"><?= (int) $p['reds'] ? '<span class="sq-cards"><i class="rc"></i><small>' . (int) $p['reds'] . '</small></span>' : '<span class="text-secondary">0</span>' ?></td>
                    <td><span class="sq-state st-<?= strtolower(str_replace(' ', '-', $p['state'])) ?>"><i class="bi <?= $states[$p['state']][0] ?>"></i><?= $p['state'] ?></span></td>
                    <td class="small text-secondary"><?= e($p['note']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white small text-muted sq-foot">
        <span><i class="yc on"></i> Yellow cards towards the next ban (the number is the total)</span>
        <span>Showing <?= count($shown) ?> of <?= count($players) ?> players. The team has played <?= $data['played'] ?> match(es).
        A ban follows <?= $data['limit'] ?> yellow cards or a red card. The status updates as soon as a match result is saved.</span>
    </div>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
