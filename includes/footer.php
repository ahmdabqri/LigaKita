<?php
/**
 * ============================================================================
 *  LAYOUT      Bottom part of every logged-in page
 * ============================================================================
 *  Closes the content area opened by includes/header.php and loads
 *  Bootstrap's JavaScript and assets/js/app.js. A page that draws graphs
 *  sets $charts = true before including this file: Chart.js and
 *  assets/js/charts.js are then loaded too (Module 9.0).
 * ============================================================================
 */
?>
        </main>
    </div>
</div>
<script src="<?= url('assets/vendor/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= url('assets/js/app.js') ?>"></script>
<?php if (!empty($charts)): ?>
<script src="<?= url('assets/vendor/chartjs/chart.umd.js') ?>"></script>
<script src="<?= url('assets/js/charts.js') ?>"></script>
<?php endif; ?>
</body>
</html>
