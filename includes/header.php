<?php
/**
 * ============================================================================
 *  LAYOUT      Top part of every logged-in page
 * ============================================================================
 *  Left menu, top bar and the start of the content area.
 *  Set $pageTitle, $active (menu item) and optionally $crumb and $pageCss
 *  (extra style sheets) before including this file. includes/footer.php
 *  closes the page. Look: assets/css/console.css (dark menu, gold accents,
 *  same font as the public pages from public.css).
 *
 *  Sections in this file (search for the letter, e.g. "[B]"):
 *   [A] Menu items of each role (null link = module not built yet)
 *   [B] Data for the top bar lists (competition, category, team)
 *   [C] Left menu
 *   [D] Top bar: context lists and user menu
 *   [E] Flash messages, then the page content starts
 * ============================================================================
 */
$user = current_user();
$isAdmin = $user['role'] === 'admin';

/* ----------------------------------------------------------------------------
 *  [A] Menu items of each role (null link = module not built yet)
 * ---------------------------------------------------------------------------- */
// Menu items: [label, link or null if the module is not built yet, icon]
$menu = $isAdmin ? [
    'Main' => [['Dashboard', 'admin/index.php', 'speedometer2']],
    'Competition setup' => [
        ['Competitions', 'admin/competitions.php', 'trophy'],
        ['Categories', 'admin/categories.php', 'diagram-3'],
        ['Competition Rules', 'admin/rules.php', 'list-ol'],
        ['Groups', 'admin/groups.php', 'grid-3x2-gap'],
        ['Venues & Match Slots', 'admin/venues.php', 'geo-alt'],
    ],
    'Teams' => [
        ['Registrations', 'admin/registrations.php', 'clipboard-check'],
        ['Team Manager Accounts', 'admin/accounts.php', 'people'],
    ],
    'Matches' => [
        ['Fixtures & Brackets', 'admin/fixtures.php', 'calendar3'],
        ['Match Results', 'admin/results.php', 'pencil-square'],
        ['Knockout Progression', 'admin/knockout.php', 'diagram-2'],
        ['Standings', 'admin/standings.php', 'table'],
    ],
    'Reports' => [['Reports', 'admin/reports.php', 'file-earmark-bar-graph']],
] : [
    'My team' => [
        ['Dashboard', 'manager/index.php', 'speedometer2'],
        ['Team Registration', 'manager/team.php', 'shield'],
        ['Players', 'manager/players.php', 'person-badge'],
        ['Squad Status', 'manager/squad.php', 'person-check'],
        ['Fixtures & Results', 'manager/fixtures.php', 'calendar3'],
    ],
    'Competition' => [
        ['Standings', 'manager/standings.php', 'table'],
        ['Knockout Bracket', 'manager/bracket.php', 'diagram-2'],
    ],
];

/* ----------------------------------------------------------------------------
 *  [B] Data for the top bar lists (competition, category, team)
 * ---------------------------------------------------------------------------- */
if (!$isAdmin) {
    $myTeams = my_teams($pdo, (int) $user['user_id']);
    // Same team on every page: a choice in the list (?ctx_team=) is kept in the session.
    $ctxTeamId = (int) (current_team($pdo, $user)['team_id'] ?? 0);
}
if ($isAdmin) {
    $ctxComp = current_competition($pdo);
    $ctxCat = current_category($pdo);
    $allComps = $pdo->query('SELECT competition_id, name FROM competitions ORDER BY start_date DESC, competition_id DESC')->fetchAll();
    $ctxCats = [];
    if ($ctxComp) {
        $s = $pdo->prepare('SELECT category_id, name FROM categories WHERE competition_id = ? ORDER BY name');
        $s->execute([$ctxComp['competition_id']]);
        $ctxCats = $s->fetchAll();
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> · LigaKita</title>
    <link href="<?= url('assets/vendor/bootstrap/css/bootstrap.min.css') ?>" rel="stylesheet">
    <link href="<?= url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>" rel="stylesheet">
    <link href="<?= url('assets/css/app.css') ?>" rel="stylesheet">
    <link href="<?= url('assets/css/public.css') ?>" rel="stylesheet">
    <link href="<?= url('assets/css/console.css') ?>" rel="stylesheet">
    <?php foreach ($pageCss ?? [] as $css): ?><link href="<?= url($css) ?>" rel="stylesheet"><?php endforeach; ?>
</head>
<body class="app">
<div class="d-flex">
    <!-- ===== [C] Left menu ===== -->
    <nav id="sidebar" class="sidebar d-flex flex-column">
        <a class="brand d-flex align-items-center gap-2" href="<?= url(home_for($user)) ?>">
            <span class="nav-badge"><i class="bi bi-trophy-fill"></i></span>
            <span><span class="nav-word">Liga<b>Kita</b></span><small><?= $isAdmin ? 'Administrator' : 'Team manager' ?></small></span>
        </a>
        <div class="menu flex-grow-1">
            <?php foreach ($menu as $section => $items): ?>
                <div class="menu-section"><?= e($section) ?></div>
                <?php foreach ($items as [$label, $link, $icon]): ?>
                    <?php if ($link === null): ?>
                        <span class="menu-item disabled" title="Coming in a later module"><i class="bi bi-<?= $icon ?>"></i><?= e($label) ?><span class="soon">soon</span></span>
                    <?php else: ?>
                        <a class="menu-item <?= ($active ?? '') === $label ? 'active' : '' ?>" href="<?= url($link) ?>"><i class="bi bi-<?= $icon ?>"></i><?= e($label) ?></a>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </div>
        <a class="menu-item logout" href="<?= url('logout.php?csrf=' . csrf_token()) ?>"><i class="bi bi-box-arrow-left"></i>Log out</a>
    </nav>

    <div class="main flex-grow-1">
        <!-- ===== [D] Top bar: context lists and user menu ===== -->
        <header class="topbar d-flex align-items-center gap-3">
            <button class="btn btn-sm btn-outline-secondary d-lg-none" type="button" onclick="document.getElementById('sidebar').classList.toggle('open')"><i class="bi bi-list"></i></button>
            <div class="crumb flex-grow-1"><?= e($crumb ?? $pageTitle) ?></div>
            <?php if ($isAdmin && $allComps): ?>
                <form method="get" class="d-none d-md-flex gap-2 ctx">
                    <select name="ctx_comp" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="Competition">
                        <?php foreach ($allComps as $c): ?>
                            <option value="<?= $c['competition_id'] ?>" <?= $c['competition_id'] == ($ctxComp['competition_id'] ?? 0) ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
                <form method="get" class="d-none d-md-flex ctx">
                    <select name="ctx_cat" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="Category" <?= $ctxCats ? '' : 'disabled' ?>>
                        <?php if (!$ctxCats): ?><option>No category</option><?php endif; ?>
                        <?php foreach ($ctxCats as $c): ?>
                            <option value="<?= $c['category_id'] ?>" <?= $c['category_id'] == ($ctxCat['category_id'] ?? 0) ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
            <?php endif; ?>
            <?php if (!$isAdmin && count($myTeams) > 1): ?>
                <form method="get" class="d-none d-md-flex ctx">
                    <select name="ctx_team" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="Team">
                        <?php foreach ($myTeams as $t): ?>
                            <option value="<?= $t['team_id'] ?>" <?= $t['team_id'] == $ctxTeamId ? 'selected' : '' ?>>Team: <?= e($t['team_name'] . ' (' . $t['cat_name'] . ', ' . $t['season'] . ')') ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
            <?php elseif (!$isAdmin && $myTeams): ?>
                <span class="d-none d-md-inline badge text-bg-light border fw-normal fs-6">Team: <?= e($myTeams[0]['team_name'] . ' (' . $myTeams[0]['cat_name'] . ', ' . $myTeams[0]['season'] . ')') ?></span>
            <?php endif; ?>
            <div class="dropdown">
                <button class="user d-flex align-items-center gap-2 btn btn-link text-decoration-none text-reset p-0 dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="avatar"><?= e(strtoupper(substr($user['full_name'], 0, 1))) ?></span>
                    <span class="d-none d-sm-block lh-sm text-start"><strong><?= e($user['full_name']) ?></strong><br><small class="text-muted"><?= $isAdmin ? 'Administrator' : 'Team Manager' ?></small></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="<?= url('change_password.php') ?>"><i class="bi bi-key me-2"></i>Change password</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="<?= url('logout.php?csrf=' . csrf_token()) ?>"><i class="bi bi-box-arrow-left me-2"></i>Log out</a></li>
                </ul>
            </div>
        </header>
        <!-- ===== [E] Flash messages, then the page content starts ===== -->
        <main class="content">
            <?php foreach (take_flashes() as $f): ?>
                <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show" role="alert">
                    <?= $f['message'] /* escaped by flash() */ ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endforeach; ?>
