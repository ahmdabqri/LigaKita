<?php
/**
 * ============================================================================
 *  MODULE 9.0  Reports and Dashboard
 *  PROGRAM     lk_9002 Generate and print reports: EXPORT PDF (DFD 9.3)
 *  SCREEN      Figure 4.25 Reports (Export PDF button)       USER: Administrator
 * ============================================================================
 *  Builds the same report as admin/reports.php for the category in the top
 *  bar and the filters in the link, writes it to a PDF file and sends it to
 *  the browser as a download, e.g. LigaKita_Discipline_report_U15_2026-12-29.pdf
 *
 *  Sections in this file (search for the letter, e.g. "[B]"):
 *   [A] Read the report and filters
 *   [B] Build the report and send the PDF file
 * ============================================================================
 */
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/report_pdf.php';
$admin = require_login('admin');
$comp = current_competition($pdo);
$cat = current_category($pdo);

/* ----------------------------------------------------------------------------
 *  [A] Read the report and filters
 * ---------------------------------------------------------------------------- */
$type = $_GET['type'] ?? '';
if (!$comp || !$cat || !isset(REPORT_TYPES[$type])) {
    flash('warning', 'Choose a report and press Generate first.');
    redirect('admin/reports.php');
}
$stage = $_GET['stage'] ?? 'all';
if (!isset(report_stages($pdo, $comp, (int) $cat['category_id'])[$stage])) {
    $stage = 'all';
}
$upTo = valid_date($_GET['upto'] ?? '') ?? date('Y-m-d');

/* ----------------------------------------------------------------------------
 *  [B] Build the report and send the PDF file
 * ---------------------------------------------------------------------------- */
$report = build_report($pdo, $comp, $cat, $type, $stage, $upTo);
$file = 'LigaKita_' . preg_replace('/[^A-Za-z0-9]+/', '_', $report['title'] . '_' . $cat['name']) . '_' . date('Y-m-d') . '.pdf';
report_pdf($report, $comp['name'] . ' · ' . $cat['name'], $admin['full_name'], $file);
