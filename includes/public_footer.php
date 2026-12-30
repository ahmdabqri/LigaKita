<?php
/**
 * ============================================================================
 *  LAYOUT      Bottom part of every public page (Module 8.0)
 * ============================================================================
 *  Footer: brand and a short line on what the site is, links to the
 *  tournaments (first category of each, from $navTree in public_header.php)
 *  and the log-in page. Styles: assets/css/public.css [C].
 * ============================================================================
 */
$footComps = array_slice(array_filter($navTree, fn($c) => $c['cats']), 0, 4, true);
?>
<div class="footer-gap"></div>
<!-- ===== Footer ===== -->
<footer class="site-footer">
    <div class="container footer-main">
        <div class="row g-4">
            <div class="col-lg-5">
                <a class="nav-brand" href="<?= url('index.php') ?>"><span class="nav-badge"><i class="bi bi-trophy-fill"></i></span><span class="nav-word">Liga<b>Kita</b></span></a>
                <p class="footer-text">Fixtures, results, standings and brackets for grassroots football tournaments, kept up to date by each tournament's committee.</p>
            </div>
            <div class="col-sm-7 col-lg-4">
                <h2>Tournaments</h2>
                <ul class="footer-links">
                    <?php foreach ($footComps as $c): ?>
                        <li><a href="<?= url('tournament.php') ?>?cat=<?= $c['cats'][0]['id'] ?>"><?= e($c['name']) ?></a> <small>· <?= e(implode(', ', array_column($c['cats'], 'name'))) ?></small></li>
                    <?php endforeach; ?>
                    <?php if (!$footComps): ?><li><small>No tournaments yet.</small></li><?php endif; ?>
                </ul>
            </div>
            <div class="col-sm-5 col-lg-3">
                <h2>Committee &amp; teams</h2>
                <ul class="footer-links">
                    <li><a href="<?= url('login.php') ?>"><i class="bi bi-box-arrow-in-right me-1"></i>Committee Login</a></li>
                    <li><a href="<?= url('login.php') ?>"><i class="bi bi-person-badge me-1"></i>Team manager login</a></li>
                    <li><a href="<?= url('index.php') ?>#results-list"><i class="bi bi-list-check me-1"></i>Latest results</a></li>
                </ul>
            </div>
        </div>
    </div>
    <div class="container">
        <div class="footer-bottom">
            <span>&copy; <?= date('Y') ?> LigaKita · Football tournament management system</span>
            <span>Results are entered by the tournament committee.</span>
        </div>
    </div>
</footer>
<script src="<?= url('assets/vendor/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>
</body>
</html>
