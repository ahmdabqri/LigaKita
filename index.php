<?php
/**
 * ============================================================================
 *  MODULE 8.0  Standings, Brackets and Public Portal
 *  PROGRAM     lk_8002 Public portal (home page)              (DFD 8.2)
 *  SCREEN      Figure 4.14 Public home page                   USER: Public (no login)
 * ============================================================================
 *  Combines every tournament in the system, laid out like a matchday
 *  programme: a ticker of the latest scores, one featured match (the next
 *  match, or the latest result / final), numbers across all tournaments,
 *  the coming matches and the results grouped by day, and a card for each
 *  tournament with its progress and champion or leader. Choosing a
 *  tournament and a category in the top bar (or a card) opens that
 *  tournament's own page (tournament.php). Styles: assets/css/home.css.
 *
 *  Sections in this file (search for the letter, e.g. "[B]"):
 *   [A] Load the matches, numbers and tournaments; choose the featured match
 *   [B] Latest scores strip, moving (placed under the featured match)
 *   [C] Hero on the pitch: headline, player artwork (assets/img/hero-player.png)
 *   [D] Numbers strip (inside the hero)
 *   [C2] Featured match (scoreboard), revealed on scroll
 *   [E] Coming up, by day
 *   [F] Latest results, by day
 *   [G] Tournament cards
 *   [H] Page script: hero height, count-up numbers, reveal on scroll
 *       (countdown: assets/js/countdown.js; match lines and scoreboard: portal.php [H])
 * ============================================================================
 */
require __DIR__ . '/includes/init.php';

/* ----------------------------------------------------------------------------
 *  [A] Load the matches, numbers and tournaments; choose the featured match
 * ---------------------------------------------------------------------------- */
$upcoming = upcoming_matches($pdo, null, 8);
$results = latest_results($pdo, null, 10);
$numbers = home_numbers($pdo);
$cards = home_tournaments($pdo);

// Featured match: the next match when it is within two weeks, otherwise the latest result.
$next = $upcoming[0] ?? null;
$feature = $next && $next['slot_date'] <= date('Y-m-d', strtotime('+14 days')) ? $next : ($results[0] ?? $next);
$featureDone = $feature && $feature['status'] === 'completed';
$featureWinner = $featureDone ? match_winner($feature) : null;
$kicker = !$feature ? '' : (!$featureDone ? 'Next match' : ($feature['stage'] === 'final' ? 'The final' : 'Latest result'));


$pageTitle = 'Home';
$pageCss = ['assets/css/home.css'];
require __DIR__ . '/includes/public_header.php';
?>

<!-- ===== [C] Hero: fills the screen; headline and numbers left, player artwork right ===== -->
<section class="home-pitch" id="hero">
    <div class="container">
        <div class="row g-4 align-items-center">
            <div class="col-lg-6 hero-copy">
                <p class="pitch-kicker">LigaKita · Football tournaments</p>
                <h1 class="pitch-title">Every match.<br>Every goal.<br><span>One place.</span></h1>
                <div class="hero-actions">
                    <a class="btn btn-hero" href="#tournament-cards"><i class="bi bi-trophy me-1"></i>Browse tournaments</a>
                    <a class="btn btn-hero-line" href="#results-list">Latest results</a>
                </div>
                <!-- ===== [D] Numbers strip ===== -->
                <div class="numbers-strip" id="home-numbers">
                    <?php foreach ($numbers as $label => $n): ?>
                        <div class="number-item"><span class="number-value" data-count="<?= (int) $n ?>"><?= number_format($n) ?></span><span class="number-label"><?= e($label) ?></span></div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="col-lg-6 d-none d-md-block">
                <div class="hero-art" aria-hidden="true">
                    <img src="assets/img/hero-player.png" alt="" width="1018" height="1048">
                </div>
            </div>
        </div>
    </div>
    <a class="scroll-cue" href="#featured" aria-label="Scroll down to the featured match"><span>Scroll</span><i class="bi bi-chevron-down"></i></a>
</section>

<div class="container pb-4">
    <!-- ===== [C2] Featured match (scoreboard): slides in when the page is scrolled to it ===== -->
    <div class="featured-wrap reveal" id="featured">
        <?php render_scoreboard($feature, $kicker, $feature ? $feature['comp_name'] . ' · ' . $feature['cat_name'] . ' · ' . stage_text($feature) : ''); ?>
    </div>

    <?php if ($results): ?>
    <!-- ===== [B] Latest scores strip (under the featured match) ===== -->
    <div class="ticker ticker-inline" aria-label="Latest scores">
        <span class="ticker-label">Latest scores</span>
        <div class="ticker-window">
            <div class="ticker-track" style="--ticker-time: <?= max(30, count($results) * 6) ?>s">
                <?php for ($copy = 0; $copy < 2; $copy++): ?>
                    <div class="ticker-set" <?= $copy ? 'aria-hidden="true"' : '' ?>>
                        <?php foreach ($results as $m): [$h, $a] = final_score($m); ?>
                            <span class="ticker-item"><span class="ticker-cat"><?= e($m['cat_name']) ?></span><?= e($m['home_name']) ?> <b><?= $h ?>–<?= $a ?></b> <?= e($m['away_name']) ?><?= $m['home_pens'] !== null ? ' <small>(' . $m['home_pens'] . '–' . $m['away_pens'] . ' pens)</small>' : '' ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endfor; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-8">
            <!-- ===== [E] Coming up, by day ===== -->
            <section class="home-block" id="upcoming">
                <h2 class="block-title">Coming up</h2>
                <?php if (!$upcoming): ?>
                    <p class="block-empty">No matches are scheduled from today on. New fixtures appear here once the committee publishes them.</p>
                <?php endif; ?>
                <?php foreach (by_day($upcoming) as $day => $ms): ?>
                    <div class="day-group">
                        <div class="day-head"><?= date('l, j F Y', strtotime($day)) ?><?= $day === date('Y-m-d') ? ' <span class="day-today">Today</span>' : '' ?></div>
                        <?php foreach ($ms as $m) { match_line($m); } ?>
                    </div>
                <?php endforeach; ?>
            </section>

            <!-- ===== [F] Latest results, by day ===== -->
            <section class="home-block" id="results-list">
                <h2 class="block-title">Latest results</h2>
                <?php if (!$results): ?><p class="block-empty">No results yet.</p><?php endif; ?>
                <?php foreach (by_day($results) as $day => $ms): ?>
                    <div class="day-group">
                        <div class="day-head"><?= date('l, j F Y', strtotime($day)) ?></div>
                        <?php foreach ($ms as $m) { match_line($m); } ?>
                    </div>
                <?php endforeach; ?>
            </section>
        </div>

        <!-- ===== [G] Tournament cards ===== -->
        <div class="col-lg-4">
            <section class="home-block" id="tournament-cards">
                <h2 class="block-title">Tournaments</h2>
                <?php if (!$cards): ?><p class="block-empty">No tournaments yet.</p><?php endif; ?>
                <?php foreach ($cards as $card): $c = $card['comp']; $pct = $card['total'] ? round($card['played'] / $card['total'] * 100) : 0; ?>
                    <a class="t-card t-<?= e($c['status']) ?>" href="<?= url('tournament.php?comp=' . $c['competition_id']) ?>">
                        <div class="t-top">
                            <span class="t-status"><?= ucfirst(e($c['status'])) ?></span>
                            <span class="t-format"><?= e(FORMATS[$c['format']] ?? $c['format']) ?></span>
                        </div>
                        <div class="t-name"><?= e($c['name']) ?></div>
                        <div class="t-dates"><?= date('j M Y', strtotime($c['start_date'])) ?> – <?= date('j M Y', strtotime($c['end_date'])) ?> · <?= $card['teams'] ?> team<?= $card['teams'] === 1 ? '' : 's' ?></div>
                        <div class="t-progress" title="<?= $card['played'] ?> of <?= $card['total'] ?> matches played"><span style="width: <?= $pct ?>%"></span></div>
                        <div class="t-progress-text"><?= $card['total'] ? $card['played'] . ' of ' . $card['total'] . ' matches played' : 'Fixtures not published yet' ?></div>
                        <ul class="t-cats <?= $card['total'] ? '' : 't-cats-inline' ?>">
                            <?php foreach ($card['cats'] as $k): ?>
                                <li><span class="t-cat"><?= e($k['name']) ?></span>
                                    <?php if ($k['who']): ?><span class="<?= $k['label'] === 'Champion' ? 't-champion' : 't-leader' ?>"><?= $k['label'] === 'Champion' ? '<i class="bi bi-trophy-fill"></i>' : '<i class="bi bi-arrow-up-circle"></i>' ?> <?= e($k['who']) ?></span>
                                    <?php elseif ($card['total']): ?><span class="t-stage"><?= e($k['stage']) ?></span><?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </a>
                <?php endforeach; ?>
            </section>
        </div>
    </div>
</div>
<!-- ===== [H] Page script: hero height, reveal on scroll, countdown ===== -->
<script>
(() => {
    // [H1] The hero fills the screen below the menu and ticker
    const hero = document.getElementById('hero');
    const fit = () => document.documentElement.style.setProperty('--hero-top', hero.getBoundingClientRect().top + window.scrollY + 'px');
    fit();
    window.addEventListener('resize', fit);

    // [H1b] Numbers in the hero count up from 0 when the page opens
    if (!matchMedia('(prefers-reduced-motion: reduce)').matches) {
        document.querySelectorAll('[data-count]').forEach((el, i) => {
            const end = +el.dataset.count, time = 1400 + i * 150, t0 = performance.now();
            const step = now => {
                const k = Math.min(1, (now - t0) / time), eased = 1 - Math.pow(1 - k, 3);
                el.textContent = Math.round(end * eased).toLocaleString('en-MY');
                if (k < 1) requestAnimationFrame(step);
            };
            el.textContent = '0';
            requestAnimationFrame(step);
        });
    }

    // [H2] Blocks marked .reveal slide in the first time they come into view
    const items = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
        document.documentElement.classList.add('js-reveal');
        const io = new IntersectionObserver(entries => entries.forEach(en => {
            if (en.isIntersecting) { en.target.classList.add('is-visible'); io.unobserve(en.target); }
        }), { threshold: 0.25 });
        items.forEach(el => io.observe(el));
    }
})();
</script>
<script src="<?= url('assets/js/countdown.js') ?>"></script>
<?php require __DIR__ . '/includes/public_footer.php'; ?>
