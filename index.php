<?php
/**
 * ============================================================================
 *  MODULE 8.0  Standings, Brackets and Public Portal
 *  PROGRAM     lk_8002 Public portal (home page)              (DFD 8.2)
 *  SCREEN      Figure 4.14 Public home page                   USER: Public (no login)
 * ============================================================================
 *  Combines every tournament in the system: the next matches and the latest
 *  results of all tournaments, and a card for each tournament. Choosing a
 *  tournament and a category in the top bar (or View on a card) opens that
 *  tournament's own page (tournament.php).
 *
 *  Sections in this file (search for the letter, e.g. "[B]"):
 *   [A] Load the matches and the tournaments
 *   [B] Upcoming matches (all tournaments)
 *   [C] Latest results (all tournaments)
 *   [D] One card per tournament
 * ============================================================================
 */
require __DIR__ . '/includes/init.php';

/* ----------------------------------------------------------------------------
 *  [A] Load the matches and the tournaments
 * ---------------------------------------------------------------------------- */
$upcoming = upcoming_matches($pdo, null, 8);
$results = latest_results($pdo, null, 8);
$comps = $pdo->query("SELECT c.*, GROUP_CONCAT(k.name ORDER BY k.name SEPARATOR ', ') AS cats FROM competitions c
                      LEFT JOIN categories k ON k.competition_id = c.competition_id
                      GROUP BY c.competition_id ORDER BY FIELD(c.status, 'ongoing', 'upcoming', 'completed'), c.start_date DESC")->fetchAll();
$badge = ['upcoming' => 'text-bg-info', 'ongoing' => 'text-bg-success', 'completed' => 'text-bg-secondary'];

$pageTitle = 'Home';
require __DIR__ . '/includes/public_header.php';
?>
<div class="bg-light border-bottom py-4 mb-4">
    <div class="container">
        <h1 class="h3 fw-bold mb-1">Welcome to LigaKita</h1>
        <p class="text-muted mb-0">Matches and results from every tournament in the system. Choose a tournament and category above to see one tournament.</p>
    </div>
</div>
<div class="container pb-4">
    <div class="row g-4">
        <div class="col-lg-8">
            <!-- ===== [B] Upcoming matches (all tournaments) ===== -->
            <div class="card mb-4">
                <div class="card-header">Upcoming matches (all tournaments)</div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0" id="upcoming-table">
                        <thead><tr><th>Date</th><th>Tournament</th><th>Category</th><th>Match</th></tr></thead>
                        <tbody>
                        <?php if (!$upcoming): ?><tr><td colspan="4" class="text-muted text-center py-4">No upcoming matches.</td></tr><?php endif; ?>
                        <?php foreach ($upcoming as $m): ?>
                            <tr>
                                <td class="text-nowrap"><?= date('D d/m', strtotime($m['slot_date'])) ?>, <?= format_kickoff($m['kickoff']) ?></td>
                                <td><a class="link-body-emphasis" href="<?= url('tournament.php?cat=' . $m['category_id']) ?>"><?= e($m['comp_name']) ?></a></td>
                                <td><?= e($m['cat_name']) ?></td>
                                <td><?= e($m['home_name'] ?? 'To be decided') ?> <span class="text-muted">v</span> <?= e($m['away_name'] ?? 'To be decided') ?>
                                    <span class="small text-muted d-block"><?= e(stage_text($m)) ?> · <?= e($m['venue']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <!-- ===== [C] Latest results (all tournaments) ===== -->
            <div class="card">
                <div class="card-header">Latest results (all tournaments)</div>
                <div class="list-group list-group-flush" id="results-list">
                    <?php if (!$results): ?><div class="list-group-item text-muted text-center py-4">No results yet.</div><?php endif; ?>
                    <?php foreach ($results as $m): ?>
                        <a class="list-group-item list-group-item-action d-flex align-items-center gap-3" href="<?= url('tournament.php?cat=' . $m['category_id'] . '&tab=fixtures&show=results') ?>">
                            <span class="small text-muted" style="width: 3rem"><?= date('d/m', strtotime($m['slot_date'])) ?></span>
                            <span class="small d-none d-md-block" style="width: 12rem"><?= e($m['comp_name']) ?><span class="d-block fw-semibold"><?= e($m['cat_name']) ?> · <?= e(stage_text($m)) ?></span></span>
                            <span class="flex-fill text-end"><?= e($m['home_name']) ?></span>
                            <span class="score-pill"><?= e(score_text($m)) ?></span>
                            <span class="flex-fill"><?= e($m['away_name']) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <!-- ===== [D] One card per tournament ===== -->
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">Tournaments</div>
                <div class="card-body d-grid gap-3" id="tournament-cards">
                    <?php if (!$comps): ?><div class="text-muted">No tournaments yet.</div><?php endif; ?>
                    <?php foreach ($comps as $c): ?>
                        <div class="border rounded p-3">
                            <div class="fw-bold"><?= e($c['name']) ?></div>
                            <div class="small text-muted">Categories: <?= e($c['cats'] ?: '–') ?></div>
                            <div class="small text-muted"><?= format_date($c['start_date']) ?> to <?= format_date($c['end_date']) ?></div>
                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <span class="badge rounded-pill <?= $badge[$c['status']] ?>"><?= ucfirst($c['status']) ?></span>
                                <?php if ($c['cats']): ?><a class="small" href="<?= url('tournament.php?comp=' . $c['competition_id']) ?>">View <i class="bi bi-arrow-right"></i></a><?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/public_footer.php'; ?>
