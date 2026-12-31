<?php
/**
 * ============================================================================
 *  MODULE 2.0  Competition, Category and Group Management
 *  PROGRAM     Competition list (opens lk_2001 Create competition)
 *  SCREEN      Competitions                                  USER: Administrator
 * ============================================================================
 *  Lists all competitions as cards (status, dates, format, matches played,
 *  categories with their teams and champion or stage) with links to select,
 *  edit or delete one, and a filter by status.
 *
 *  Sections in this file (search for the letter, e.g. "[B]"):
 *   [A] Delete a competition (only when it has no categories)
 *   [B] Load all competitions and the status filter
 *   [B0] Heading band
 *   [C] Status filter and competition cards
 * ============================================================================
 */
require __DIR__ . '/../includes/init.php';
require_login('admin');
handle_context_switch($pdo);

/* ----------------------------------------------------------------------------
 *  [A] Delete a competition: only an upcoming competition that no team has
 *      registered in yet (supervisor's rule). Its categories, rules, empty
 *      groups and match slots go with it.
 * ---------------------------------------------------------------------------- */
if (is_post() && ($_POST['action'] ?? '') === 'delete') {
    check_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    if (!competition_deletable($pdo, $id)) {
        flash('danger', 'Only an upcoming competition with no registered teams can be deleted.');
    } else {
        $pdo->beginTransaction();
        $pdo->prepare('DELETE r FROM competition_rules r JOIN categories k ON k.category_id = r.category_id WHERE k.competition_id = ?')->execute([$id]);
        $pdo->prepare('DELETE g FROM `groups` g JOIN categories k ON k.category_id = g.category_id WHERE k.competition_id = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM categories WHERE competition_id = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM match_slots WHERE competition_id = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM competitions WHERE competition_id = ?')->execute([$id]);
        $pdo->commit();
        unset($_SESSION['ctx_comp'], $_SESSION['ctx_cat']);
        flash('success', 'Competition deleted.');
    }
    redirect('admin/competitions.php');
}

/* ----------------------------------------------------------------------------
 *  [B] Load all competitions and the status filter
 *      home_tournaments() (portal.php) gives each competition with its matches
 *      played and its categories (teams, stage, champion or leader).
 * ---------------------------------------------------------------------------- */
$cards = home_tournaments($pdo);
$counts = ['all' => count($cards), 'ongoing' => 0, 'upcoming' => 0, 'completed' => 0];
foreach ($cards as $card) {
    $counts[$card['comp']['status']]++;
}
$show = $_GET['show'] ?? 'all';
if (!isset($counts[$show])) {
    $show = 'all';
}
$shown = array_filter($cards, fn ($card) => $show === 'all' || $card['comp']['status'] === $show);

$selected = (int) (current_competition($pdo)['competition_id'] ?? 0);
$formatIcon = ['league' => 'bi-list-ol', 'knockout' => 'bi-diagram-3', 'group_knockout' => 'bi-grid-3x2-gap'];

$pageTitle = 'Competitions';
$active = 'Competitions';
$crumb = 'Competition Setup / Competitions';
$pageCss = ['assets/css/home.css', 'assets/css/manager.css', 'assets/css/admin.css'];
require __DIR__ . '/../includes/header.php';
?>
<!-- ===== [B0] Heading band ===== -->
<section class="dash-band reg-band">
    <div class="reg-band-main">
        <span class="crest crest-lg crest-new" aria-hidden="true"><i class="bi bi-trophy"></i></span>
        <div>
            <p class="dash-kicker">Competition setup</p>
            <h1 class="dash-title">Competitions</h1>
            <p class="dash-sub">Select a competition to set up its categories, rules, venues and groups.</p>
        </div>
    </div>
    <div class="reg-band-side">
        <a class="btn btn-gold" href="<?= url('admin/competition_form.php') ?>"><i class="bi bi-plus-lg"></i> Create Competition</a>
    </div>
</section>

<!-- ===== [C] Status filter and competition cards ===== -->
<div class="fx-list-head">
    <h2 class="block-title">All competitions</h2>
    <nav class="sq-seg" aria-label="Show competitions">
        <?php foreach (['all' => 'All', 'ongoing' => 'Ongoing', 'upcoming' => 'Upcoming', 'completed' => 'Completed'] as $k => $label): ?>
            <a class="<?= $show === $k ? 'active' : '' ?>" href="?show=<?= $k ?>"><?= $label ?><span><?= $counts[$k] ?></span></a>
        <?php endforeach; ?>
    </nav>
</div>

<?php if (!$cards): ?>
    <p class="block-empty">No competitions yet. Press Create Competition to add the first one.</p>
<?php elseif (!$shown): ?>
    <p class="block-empty">No <?= e($show) ?> competitions.</p>
<?php endif; ?>

<div class="comp-grid" id="competition-cards">
    <?php foreach ($shown as $card):
        $c = $card['comp'];
        $cid = (int) $c['competition_id'];
        $pct = $card['total'] ? round($card['played'] / $card['total'] * 100) : 0;
        $isSel = $cid === $selected; ?>
        <article class="comp-card cs-<?= e($c['status']) ?> <?= $isSel ? 'is-selected' : '' ?>">
            <div class="cc-head">
                <span class="cc-icon" title="<?= e(FORMATS[$c['format']]) ?>"><i class="bi <?= $formatIcon[$c['format']] ?? 'bi-trophy' ?>"></i></span>
                <div class="cc-name">
                    <strong><?= e($c['name']) ?></strong>
                    <span><?= e($c['organiser'] ?: 'Organiser not given') ?></span>
                </div>
                <span class="cc-status"><?= ucfirst(e($c['status'])) ?></span>
            </div>
            <div class="cc-meta">
                <span><i class="bi bi-calendar3"></i><?= date('j M Y', strtotime($c['start_date'])) ?> – <?= date('j M Y', strtotime($c['end_date'])) ?></span>
                <span><i class="bi bi-diagram-2"></i><?= e(FORMATS[$c['format']]) ?></span>
                <span><i class="bi bi-flag"></i>Season <?= e((string) $c['season']) ?></span>
            </div>
            <div class="cc-progress">
                <div class="sm-bar"><i style="width: <?= $pct ?>%"></i></div>
                <small><?= $card['total'] ? '<b>' . $card['played'] . '</b> of ' . $card['total'] . ' matches played' : 'Fixtures not published yet' ?> · <?= $card['teams'] ?> team<?= $card['teams'] === 1 ? '' : 's' ?></small>
            </div>
            <?php if ($card['cats']): ?>
                <ul class="cc-cats">
                    <?php foreach ($card['cats'] as $k): ?>
                        <li>
                            <span class="adm-cat"><?= e($k['name']) ?></span>
                            <span class="cc-teams"><b><?= $k['teams'] ?></b>/<?= $k['max'] ?> teams</span>
                            <?php if ($k['who']): ?>
                                <span class="cc-who <?= $k['label'] === 'Champion' ? 'is-champion' : '' ?>"><i class="bi <?= $k['label'] === 'Champion' ? 'bi-trophy-fill' : 'bi-arrow-up-circle' ?>"></i><?= e($k['who']) ?></span>
                            <?php elseif ($k['stage'] === 'Fixtures not published yet' && $k['reg_closes'] >= date('Y-m-d')): ?>
                                <span class="cc-stage">Registration open until <?= date('j M', strtotime($k['reg_closes'])) ?></span>
                            <?php else: ?>
                                <span class="cc-stage"><?= e($k['stage']) ?></span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="cc-none"><i class="bi bi-info-circle"></i> No categories yet. Select it, then add its categories and age limits.</p>
            <?php endif; ?>
            <div class="cc-actions">
                <?php if ($isSel): ?>
                    <span class="cc-selected"><i class="bi bi-check-circle-fill"></i> Selected in the top bar</span>
                <?php else: ?>
                    <a class="btn btn-sm btn-gold" href="?ctx_comp=<?= $cid ?><?= $show !== 'all' ? '&show=' . e($show) : '' ?>" title="Make this the selected competition">Select</a>
                <?php endif; ?>
                <a class="btn btn-sm btn-outline-secondary ms-auto" href="<?= url('admin/competition_form.php?id=' . $cid) ?>"><i class="bi bi-pencil"></i> Edit</a>
                <?php if (competition_deletable($pdo, $cid)): ?>
                <form method="post" class="d-inline" onsubmit="return confirm('Delete this competition with its categories, rules and match slots?')">
                    <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $cid ?>">
                    <button class="btn btn-sm btn-outline-danger" title="Delete this competition" aria-label="Delete"><i class="bi bi-trash"></i></button>
                </form>
                <?php endif; ?>
            </div>
        </article>
    <?php endforeach; ?>
</div>
<p class="comp-note mt-2"><i class="bi bi-info-circle"></i><span>Only an upcoming competition that no team has registered in yet can be deleted.</span></p>
<?php require __DIR__ . '/../includes/footer.php'; ?>
