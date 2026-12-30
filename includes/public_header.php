<?php
/**
 * ============================================================================
 *  LAYOUT      Top part of every public page (Module 8.0, lk_8002)
 * ============================================================================
 *  Navigation bar of the public portal (Figure 4.14): Home, the Tournament
 *  list and the Category list, and the Committee Login button.
 *  Choosing a tournament fills the Category list with that tournament's
 *  categories only; choosing a category opens its tournament page.
 *  Styles: assets/css/public.css (dark bar, stays at the top; folds under
 *  a menu button on small screens).
 *  Set before including: $pageTitle, and optionally $selComp / $selCat
 *  (the tournament and category shown) and $pageCss (extra style sheets).
 * ============================================================================
 */
$navComps = $pdo->query("SELECT c.competition_id, c.name, k.category_id, k.name AS cat_name FROM competitions c
                         LEFT JOIN categories k ON k.competition_id = c.competition_id
                         ORDER BY FIELD(c.status, 'ongoing', 'upcoming', 'completed'), c.start_date DESC, k.name")->fetchAll();
$navTree = [];   // competition_id => ['name' => ..., 'cats' => [[id, name], ...]]
foreach ($navComps as $r) {
    $navTree[$r['competition_id']] ??= ['name' => $r['name'], 'cats' => []];
    if ($r['category_id']) {
        $navTree[$r['competition_id']]['cats'][] = ['id' => (int) $r['category_id'], 'name' => $r['cat_name']];
    }
}
$selComp ??= null;
$selCat ??= null;
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? 'LigaKita') ?> · LigaKita</title>
    <link href="<?= url('assets/vendor/bootstrap/css/bootstrap.min.css') ?>" rel="stylesheet">
    <link href="<?= url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>" rel="stylesheet">
    <link href="<?= url('assets/css/app.css') ?>" rel="stylesheet">
    <link href="<?= url('assets/css/public.css') ?>" rel="stylesheet">
    <?php foreach ($pageCss ?? [] as $css): ?><link href="<?= url($css) ?>" rel="stylesheet"><?php endforeach; ?>
</head>
<body class="app public">
<!-- ===== Navbar: brand, Home, Tournament and Category pickers, Committee Login ===== -->
<nav class="public-nav">
    <div class="container nav-inner">
        <a class="nav-brand" href="<?= url('index.php') ?>"><span class="nav-badge"><i class="bi bi-trophy-fill"></i></span><span class="nav-word">Liga<b>Kita</b></span></a>
        <button class="nav-toggle d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#nav-menu" aria-controls="nav-menu" aria-expanded="false" aria-label="Open menu"><i class="bi bi-list"></i></button>
        <div class="collapse d-lg-flex nav-menu" id="nav-menu">
            <a class="nav-home <?= $selComp ? '' : 'active' ?>" href="<?= url('index.php') ?>">Home</a>
            <div class="nav-pick">
                <label for="nav-comp">Tournament</label>
                <select class="form-select form-select-sm" id="nav-comp">
                    <option value="">Choose a tournament</option>
                    <?php foreach ($navTree as $id => $c): ?>
                        <option value="<?= $id ?>" <?= $selComp && (int) $selComp['competition_id'] === $id ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="nav-pick">
                <label for="nav-cat">Category</label>
                <select class="form-select form-select-sm" id="nav-cat">
                    <option value="">Choose category</option>
                    <?php if ($selComp): foreach ($navTree[$selComp['competition_id']]['cats'] as $k): ?>
                        <option value="<?= $k['id'] ?>" <?= $selCat && (int) $selCat['category_id'] === $k['id'] ? 'selected' : '' ?>><?= e($k['name']) ?></option>
                    <?php endforeach; endif; ?>
                </select>
            </div>
            <a class="nav-login" href="<?= url('login.php') ?>"><i class="bi bi-box-arrow-in-right"></i>Committee Login</a>
        </div>
    </div>
</nav>
<script>
// Tournament list -> fill the Category list with that tournament's categories only.
// Category list -> open the tournament page of that category (Overview tab).
(() => {
    const tree = <?= json_encode($navTree, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    const comp = document.getElementById('nav-comp'), cat = document.getElementById('nav-cat');
    const go = id => { location.href = <?= json_encode(url('tournament.php')) ?> + '?cat=' + id; };
    comp.addEventListener('change', () => {
        const cats = comp.value ? tree[comp.value].cats : [];
        cat.innerHTML = '<option value="">Choose category</option>' + cats.map(k => `<option value="${k.id}"></option>`).join('');
        cats.forEach((k, i) => { cat.options[i + 1].textContent = k.name; });
        if (cats.length === 1) go(cats[0].id);   // only one category: open it straight away
        else if (cats.length) cat.focus();
    });
    cat.addEventListener('change', () => { if (cat.value) go(cat.value); });
})();
</script>
