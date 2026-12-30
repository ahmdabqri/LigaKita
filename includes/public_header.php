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
$navComps = $pdo->query("SELECT c.competition_id, c.name, c.status, c.format, c.start_date, c.end_date,
                                k.category_id, k.name AS cat_name,
                                (SELECT COUNT(*) FROM teams t WHERE t.category_id = k.category_id AND t.reg_status = 'approved') AS cat_teams
                         FROM competitions c
                         LEFT JOIN categories k ON k.competition_id = c.competition_id
                         ORDER BY FIELD(c.status, 'ongoing', 'upcoming', 'completed'), c.start_date DESC, k.name")->fetchAll();
// competition_id => name, status, format label, dates, cats [[id, name, teams], ...]
// (also drives the styled Tournament / Category menus in the navbar script)
$navTree = [];
foreach ($navComps as $r) {
    $navTree[$r['competition_id']] ??= [
        'name'   => $r['name'],
        'status' => $r['status'],
        'format' => FORMATS[$r['format']] ?? $r['format'],
        'dates'  => date('j M Y', strtotime($r['start_date'])) . ' – ' . date('j M Y', strtotime($r['end_date'])),
        'cats'   => [],
    ];
    if ($r['category_id']) {
        $navTree[$r['competition_id']]['cats'][] = ['id' => (int) $r['category_id'], 'name' => $r['cat_name'], 'teams' => (int) $r['cat_teams']];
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
            <!-- Each picker = a styled button and menu; the plain <select> under it holds the value -->
            <div class="nav-pick" data-pick="comp">
                <span class="pick-label" id="lbl-comp">Tournament</span>
                <button type="button" class="pick-btn" aria-haspopup="listbox" aria-expanded="false" aria-labelledby="lbl-comp">
                    <span class="pick-value"><?= $selComp ? e($navTree[$selComp['competition_id']]['name']) : 'Choose a tournament' ?></span><i class="bi bi-chevron-down"></i>
                </button>
                <div class="pick-menu pick-menu-comp" role="listbox" aria-labelledby="lbl-comp" hidden></div>
                <select class="nav-native" id="nav-comp" tabindex="-1" aria-hidden="true">
                    <option value="">Choose a tournament</option>
                    <?php foreach ($navTree as $id => $c): ?>
                        <option value="<?= $id ?>" <?= $selComp && (int) $selComp['competition_id'] === $id ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="nav-pick" data-pick="cat">
                <span class="pick-label" id="lbl-cat">Category</span>
                <button type="button" class="pick-btn" aria-haspopup="listbox" aria-expanded="false" aria-labelledby="lbl-cat">
                    <span class="pick-value"><?= $selCat ? e($selCat['name']) : 'Choose category' ?></span><i class="bi bi-chevron-down"></i>
                </button>
                <div class="pick-menu pick-menu-cat" role="listbox" aria-labelledby="lbl-cat" hidden></div>
                <select class="nav-native" id="nav-cat" tabindex="-1" aria-hidden="true">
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
// [N1] Plain lists: Tournament -> fill Category with that tournament's categories only;
//      Category -> open the tournament page of that category (Overview tab).
// [N2] Styled menus: a button opens a menu built from the same data; choosing an
//      item sets the plain list and fires its change event, so [N1] does the rest.
(() => {
    // a list keeps the order (ongoing, upcoming, completed); tree looks a tournament up by id
    const list = <?= json_encode(array_map(fn($id, $c) => ['id' => (string) $id] + $c, array_keys($navTree), $navTree), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const tree = Object.fromEntries(list.map(c => [c.id, c]));
    const comp = document.getElementById('nav-comp'), cat = document.getElementById('nav-cat');
    const go = id => { location.href = <?= json_encode(url('tournament.php')) ?> + '?cat=' + id; };

    /* ---- [N1] plain lists ---- */
    comp.addEventListener('change', () => {
        const cats = comp.value ? tree[comp.value].cats : [];
        cat.innerHTML = '<option value="">Choose category</option>' + cats.map(k => `<option value="${k.id}"></option>`).join('');
        cats.forEach((k, i) => { cat.options[i + 1].textContent = k.name; });
        if (cats.length === 1) go(cats[0].id);   // only one category: open it straight away
    });
    cat.addEventListener('change', () => { if (cat.value) go(cat.value); });

    /* ---- [N2] styled menus ---- */
    const picks = {};
    document.querySelectorAll('.nav-pick[data-pick]').forEach(el => {
        picks[el.dataset.pick] = { el, btn: el.querySelector('.pick-btn'), menu: el.querySelector('.pick-menu'), value: el.querySelector('.pick-value') };
    });
    const STATUS = { ongoing: 'Ongoing', upcoming: 'Upcoming', completed: 'Completed' };
    const node = (tag, cls, text) => { const n = document.createElement(tag); if (cls) n.className = cls; if (text != null) n.textContent = text; return n; };

    function buildComp() {
        const m = picks.comp.menu; m.innerHTML = '';
        let last = null;
        list.forEach(c => { const id = c.id;
            if (c.status !== last) {
                const h = node('div', 'pick-group'); h.append(node('span', 'pick-dot dot-' + c.status), STATUS[c.status] || c.status);
                m.append(h); last = c.status;
            }
            const o = node('button', 'pick-option'); o.type = 'button'; o.setAttribute('role', 'option'); o.dataset.value = id;
            o.setAttribute('aria-selected', comp.value === id ? 'true' : 'false');
            const body = node('span', 'po-body');
            body.append(node('span', 'po-name', c.name), node('span', 'po-meta', `${c.format} · ${c.dates}` + (c.cats.length ? ` · ${c.cats.length} ${c.cats.length === 1 ? 'category' : 'categories'}` : '')));
            o.append(body, node('i', 'bi bi-check2 po-tick'));
            m.append(o);
        });
    }
    function buildCat() {
        const m = picks.cat.menu; m.innerHTML = '';
        const cats = comp.value ? tree[comp.value].cats : [];
        if (!cats.length) { m.append(node('div', 'pick-empty', comp.value ? 'This tournament has no categories yet.' : 'Choose a tournament first.')); return; }
        const grid = node('div', 'pick-tiles');
        cats.forEach(k => {
            const o = node('button', 'pick-tile'); o.type = 'button'; o.setAttribute('role', 'option'); o.dataset.value = k.id;
            o.setAttribute('aria-selected', cat.value === String(k.id) ? 'true' : 'false');
            o.append(node('span', 'pt-name', k.name), node('span', 'pt-meta', k.teams + (k.teams === 1 ? ' team' : ' teams')));
            grid.append(o);
        });
        m.append(node('div', 'pick-group', tree[comp.value].name), grid);
    }
    const items = p => [...p.menu.querySelectorAll('[role=option]')];
    function open(key) {
        close();
        const p = picks[key]; (key === 'comp' ? buildComp : buildCat)();
        p.menu.hidden = false; p.btn.setAttribute('aria-expanded', 'true'); p.el.classList.add('is-open');
        (p.menu.querySelector('[aria-selected=true]') || items(p)[0])?.focus();
    }
    function close() {
        Object.values(picks).forEach(p => { p.menu.hidden = true; p.btn.setAttribute('aria-expanded', 'false'); p.el.classList.remove('is-open'); });
    }
    Object.entries(picks).forEach(([key, p]) => {
        p.btn.addEventListener('click', e => { e.stopPropagation(); p.menu.hidden ? open(key) : close(); });
        p.menu.addEventListener('click', e => {
            const o = e.target.closest('[role=option]'); if (!o) return;
            e.stopPropagation();
            const sel = key === 'comp' ? comp : cat;
            sel.value = o.dataset.value;
            sel.dispatchEvent(new Event('change'));
        });
        p.menu.addEventListener('keydown', e => {   // arrow keys move, Escape closes
            const list = items(p), i = list.indexOf(document.activeElement);
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); list[(i + (e.key === 'ArrowDown' ? 1 : -1) + list.length) % list.length]?.focus(); }
            if (e.key === 'Escape') { close(); p.btn.focus(); }
        });
    });
    document.addEventListener('click', close);
    // keep the button text in step with the plain lists
    comp.addEventListener('change', () => {
        picks.comp.value.textContent = comp.value ? tree[comp.value].name : 'Choose a tournament';
        picks.cat.value.textContent = 'Choose category';
        close();
        if (comp.value && tree[comp.value].cats.length > 1) open('cat');   // go straight on to the category
    });
    cat.addEventListener('change', () => { const o = cat.selectedOptions[0]; picks.cat.value.textContent = o && o.value ? o.textContent : 'Choose category'; close(); });
})();
</script>
