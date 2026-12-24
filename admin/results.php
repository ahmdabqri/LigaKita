<?php
/**
 * ============================================================================
 *  MODULE 6.0  Match Result and Event Recording
 *  PROGRAM     lk_6001 Record match result (list of matches) (DFD 6.1)
 *  SCREEN      Match Results list                          USER: Administrator
 * ============================================================================
 *  Lists the published matches of the category chosen in the top bar with
 *  their score. "Record result" opens admin/record_result.php (Figure 4.13)
 *  for a match that has been played; "Edit result" corrects a saved one.
 *
 *  Sections in this file (search for the letter, e.g. "[B]"):
 *   [A] Load the matches of the category and count the results to record
 *   [B] Summary cards and filter
 *   [C] Match table with Record / Edit buttons
 * ============================================================================
 */
require __DIR__ . '/../includes/init.php';
require_login('admin');
handle_context_switch($pdo);
$comp = current_competition($pdo);
$cat = current_category($pdo);

/* ----------------------------------------------------------------------------
 *  [A] Load the matches of the category and count the results to record
 * ---------------------------------------------------------------------------- */
$rows = [];
if ($cat) {
    $s = $pdo->prepare("SELECT m.match_id FROM matches m LEFT JOIN match_slots s ON s.slot_id = m.slot_id
                         WHERE m.category_id = ?
                      ORDER BY FIELD(m.stage, 'group', 'r16', 'qf', 'sf', 'final'), s.slot_date IS NULL, s.slot_date, s.kickoff, m.match_no");
    $s->execute([$cat['category_id']]);
    foreach ($s->fetchAll(PDO::FETCH_COLUMN) as $id) {
        $m = result_match($pdo, (int) $id);
        $m['blocked'] = $m['status'] === 'completed' ? null : result_blocked($m);
        $rows[] = $m;
    }
    $all = category_matches($pdo, (int) $cat['category_id']);
    $labels = ko_published_labels($pdo, $comp, $cat, category_rules($pdo, (int) $cat['category_id']), $all);
    $byId = array_column($all, null, 'match_id');
}
$filters = ['todo' => 'To record', 'done' => 'Recorded', 'all' => 'All matches'];
$todo = array_filter($rows, fn ($m) => $m['status'] !== 'completed' && !$m['blocked']);
$done = array_filter($rows, fn ($m) => $m['status'] === 'completed');
$filter = isset($filters[$_GET['show'] ?? '']) ? $_GET['show'] : ($todo ? 'todo' : 'all');
$shown = ['todo' => $todo, 'done' => $done, 'all' => $rows][$filter];

$pageTitle = 'Match Results';
$active = 'Match Results';
$crumb = 'Matches / Match Results';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <h1>Match Results</h1>
    <p>Record the score, goals and cards of each match from the score sheet. Suspensions are updated automatically.</p>
</div>
<?php if (!$comp): need_setup('competition'); elseif (!$cat): need_setup('category'); elseif (!$rows): ?>
    <div class="card"><div class="card-body text-muted">No fixtures have been published for <?= e($cat['name']) ?> yet.
        Generate them in <a href="<?= url('admin/fixtures.php') ?>">Fixtures &amp; Brackets</a> first.</div></div>
<?php else: ?>

<!-- ===== [B] Summary cards and filter ===== -->
<div class="row g-3 mb-4">
    <?php foreach ([['Results to record', count($todo), 'Played, no result yet'], ['Results recorded', count($done), 'Of ' . count($rows) . ' matches'],
                    ['Active suspensions', (function () use ($pdo, $cat) {
                        $s = $pdo->prepare("SELECT COUNT(*) FROM suspensions s JOIN team_players tp ON tp.team_player_id = s.team_player_id
                                             JOIN teams t ON t.team_id = tp.team_id WHERE t.category_id = ? AND s.status = 'active'");
                        $s->execute([$cat['category_id']]);
                        return (int) $s->fetchColumn();
                    })(), 'Players who miss their next match']] as [$label, $value, $note]): ?>
        <div class="col-sm-4">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small"><?= e($label) ?></div>
                <div class="stat"><?= $value ?></div>
                <div class="small text-muted"><?= e($note) ?></div>
            </div></div>
        </div>
    <?php endforeach; ?>
</div>

<!-- ===== [C] Match table with Record / Edit buttons ===== -->
<div class="card">
    <div class="card-header d-flex flex-wrap align-items-center gap-2">
        <span class="me-auto">Matches · <?= e($cat['name']) ?></span>
        <form method="get">
            <select name="show" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="Show">
                <?php foreach ($filters as $k => $label): ?>
                    <option value="<?= $k ?>" <?= $filter === $k ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0" id="results-table">
            <thead><tr><th>No.</th><th>Date</th><th>Stage</th><th class="text-end">Home</th><th class="text-center">Score</th><th>Away</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php if (!$shown): ?>
                <tr><td colspan="8" class="text-center text-muted py-4"><?= $filter === 'todo' ? 'No results waiting to be recorded.' : 'No results recorded yet.' ?></td></tr>
            <?php endif; ?>
            <?php foreach ($shown as $m): $pm = $byId[$m['match_id']]; ?>
                <tr>
                    <td><?= $m['match_no'] ?></td>
                    <td class="text-nowrap"><?= $m['slot_date'] ? format_day($m['slot_date']) . ', ' . format_kickoff($m['kickoff']) : '–' ?></td>
                    <td><?= e($m['stage'] === 'group' ? 'Group ' . $m['group_name'] : STAGE_NAMES[$m['stage']]) ?></td>
                    <td class="text-end"><?= e(side_name($pm, 'home', $all, $labels)) ?></td>
                    <td class="text-center fw-semibold text-nowrap"><?= e(score_text($m)) ?: '<span class="text-muted fw-normal">v</span>' ?></td>
                    <td><?= e(side_name($pm, 'away', $all, $labels)) ?></td>
                    <td><span class="badge <?= ['scheduled' => 'text-bg-light border', 'postponed' => 'text-bg-dark', 'completed' => 'text-bg-success'][$m['status']] ?>"><?= ucfirst($m['status']) ?></span></td>
                    <td class="text-end text-nowrap">
                        <?php if ($m['status'] === 'completed'): ?>
                            <a class="btn btn-sm btn-outline-secondary" href="<?= url('admin/record_result.php?match=' . $m['match_id']) ?>">Edit result</a>
                        <?php elseif (!$m['blocked']): ?>
                            <a class="btn btn-sm btn-primary" href="<?= url('admin/record_result.php?match=' . $m['match_id']) ?>">Record result</a>
                        <?php else: ?>
                            <span class="small text-muted" title="<?= e($m['blocked']) ?>"><?= $m['status'] === 'postponed' ? 'Postponed' : (!$m['home_team_id'] ? 'Teams not known' : 'Not played yet') ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
