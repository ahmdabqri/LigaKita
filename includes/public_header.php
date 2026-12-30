<?php
/**
 * ============================================================================
 *  LAYOUT      Top part of every public page (Module 8.0, lk_8002)
 * ============================================================================
 *  Navigation bar of the public portal (Figure 4.14): Home, the Tournament
 *  list and the Category list, and the Committee Login button.
 *  Choosing a tournament fills the Category list with that tournament's
 *  categories only; choosing a category opens its tournament page.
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
    <?php foreach ($pageCss ?? [] as $css): ?><link href="<?= url($css) ?>" rel="stylesheet"><?php endforeach; ?>
</head>
<body class="app">
<nav class="bg-white border-bottom public-nav">
    <div class="container d-flex flex-wrap align-items-center gap-3 py-2">
        <a class="d-flex align-items-center gap-2 fw-bold text-decoration-none text-body fs-5" href="<?= url('index.php') ?>"><span class="brand-logo"><i class="bi bi-trophy-fill"></i></span>LigaKita</a>
        <a class="nav-link px-2 <?= $selComp ? '' : 'fw-semibold' ?>" href="<?= url('index.php') ?>">Home</a>
        <div class="d-flex flex-wrap flex-lg-nowrap align-items-center gap-2">
            <label class="small text-muted text-nowrap" for="nav-comp">Tournament</label>
            <select class="form-select form-select-sm w-auto" id="nav-comp">
                <option value="">Choose a tournament</option>
                <?php foreach ($navTree as $id => $c): ?>
                    <option value="<?= $id ?>" <?= $selComp && (int) $selComp['competition_id'] === $id ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <label class="small text-muted text-nowrap ms-lg-2" for="nav-cat">Category</label>
            <select class="form-select form-select-sm w-auto" id="nav-cat" style="min-width: 150px">
                <option value="">Choose category</option>
                <?php if ($selComp): foreach ($navTree[$selComp['competition_id']]['cats'] as $k): ?>
                    <option value="<?= $k['id'] ?>" <?= $selCat && (int) $selCat['category_id'] === $k['id'] ? 'selected' : '' ?>><?= e($k['name']) ?></option>
                <?php endforeach; endif; ?>
            </select>
        </div>
        <a class="btn btn-outline-secondary btn-sm ms-auto" href="<?= url('login.php') ?>">Committee Login</a>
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
