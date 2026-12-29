<?php
/**
 * ============================================================================
 *  MODULE 9.0  Reports and Dashboard : PDF file of a report
 *  PROGRAM     lk_9002 Generate and print reports (EXPORT PDF)  (DFD 9.3)
 * ============================================================================
 *  Writes a report built by build_report() (includes/reports.php) to a PDF
 *  file with the FPDF library (free, includes/lib/fpdf, www.fpdf.org).
 *  Loaded only by admin/report_pdf.php, so other pages do not load FPDF.
 *
 *  Sections in this file (search for the letter, e.g. "[B]"):
 *   [A] ReportPdf: FPDF with the LigaKita header, footer, tables and bars
 *   [B] report_pdf(): title, key figures, graph and tables of the report
 * ============================================================================
 */

/* ----------------------------------------------------------------------------
 *  [A] ReportPdf: FPDF with the LigaKita header, footer, tables and bars
 * ---------------------------------------------------------------------------- */

require_once __DIR__ . '/lib/fpdf/fpdf.php';

/** FPDF with the LigaKita page header and footer, and tables whose cells wrap onto more lines. */
class ReportPdf extends FPDF
{
    public string $competition = '';
    public string $footerText = '';

    /** FPDF's built-in fonts use Windows-1252, so the UTF-8 text of the database is converted first. */
    public static function enc(string $s): string
    {
        $s = strtr($s, ['–' => '-', '·' => '-', '’' => "'", '‘' => "'"]);
        $out = @iconv('UTF-8', 'windows-1252//TRANSLIT', $s);
        return $out === false ? $s : $out;
    }

    public function Header(): void
    {
        $this->SetFillColor(21, 115, 71);
        $this->Rect(0, 0, $this->GetPageWidth(), 3, 'F');
        $this->SetY(8);
        $this->SetFont('Helvetica', 'B', 12);
        $this->SetTextColor(21, 115, 71);
        $this->Cell(40, 6, 'LigaKita');
        $this->SetFont('Helvetica', '', 9);
        $this->SetTextColor(100, 100, 100);
        $this->Cell(0, 6, self::enc($this->competition), 0, 1, 'R');
        $this->SetDrawColor(210, 210, 210);
        $this->Line($this->lMargin, $this->GetY() + 1, $this->GetPageWidth() - $this->rMargin, $this->GetY() + 1);
        $this->Ln(5);
        $this->SetTextColor(33, 37, 41);
    }

    public function Footer(): void
    {
        $this->SetY(-12);
        $this->SetFont('Helvetica', '', 8);
        $this->SetTextColor(120, 120, 120);
        $this->Cell(0, 5, self::enc($this->footerText), 0, 0, 'L');
        $this->Cell(0, 5, 'Page ' . $this->PageNo() . ' of {nb}', 0, 0, 'R');
    }

    /** Number of lines a text takes in a cell of width $w (the wrapping of MultiCell). */
    public function lines(float $w, string $txt): int
    {
        $max = $w - 2 * $this->cMargin;
        $n = 1;
        $line = '';
        foreach (explode(' ', $txt) as $word) {
            $try = $line === '' ? $word : "$line $word";
            if ($line !== '' && $this->GetStringWidth($try) > $max) {
                $n++;
                $line = $word;
            } else {
                $line = $try;
            }
        }
        return $n;
    }

    /** One table: grey header row (repeated on a new page), cells that wrap, shaded rows. */
    public function table(array $cols, array $rows, array $shade, string $empty): void
    {
        $scale = ($this->GetPageWidth() - $this->lMargin - $this->rMargin) / array_sum(array_column($cols, 'w'));
        $widths = array_map(fn ($c) => $c['w'] * $scale, $cols);
        $head = function () use ($cols, $widths) {
            $this->SetFont('Helvetica', 'B', 8.5);
            $this->SetFillColor(240, 241, 243);
            foreach ($cols as $i => $c) {
                $this->Cell($widths[$i], 7, self::enc($c['label']), 'TB', 0, $c['align'], true);
            }
            $this->Ln();
            $this->SetFont('Helvetica', '', 8.5);
        };
        if ($this->GetY() + 14 > $this->PageBreakTrigger) {
            $this->AddPage();
        }
        $head();
        if (!$rows) {
            $this->SetTextColor(120, 120, 120);
            $this->Cell(array_sum($widths), 7, self::enc($empty), 'B', 1, 'C');
            $this->SetTextColor(33, 37, 41);
        }
        foreach ($rows as $r => $row) {
            $cells = array_map(fn ($c) => self::enc((string) $c), array_values($row));
            $h = 5 * max(array_map(fn ($i) => $this->lines($widths[$i], $cells[$i]), array_keys($cells))) + 1.5;
            if ($this->GetY() + $h > $this->PageBreakTrigger) {
                $this->AddPage();
                $head();
            }
            $x = $this->lMargin;
            $y = $this->GetY();
            if (in_array($r, $shade, true)) {
                $this->SetFillColor(232, 243, 236);
                $this->Rect($x, $y, array_sum($widths), $h, 'F');
            }
            foreach ($cells as $i => $txt) {
                $this->SetXY($x, $y + 0.75);
                $this->MultiCell($widths[$i], 5, $txt, 0, $cols[$i]['align']);
                $x += $widths[$i];
            }
            $this->SetDrawColor(222, 226, 230);
            $this->Line($this->lMargin, $y + $h, $this->lMargin + array_sum($widths), $y + $h);
            $this->SetXY($this->lMargin, $y + $h);
        }
    }

    /** Bar graph drawn with rectangles: one row per bar, the label on the left and the value after the bar. */
    public function bars(array $labels, array $values): void
    {
        $max = max($values ?: [1]) ?: 1;
        $labelW = 60;
        $trackW = $this->GetPageWidth() - $this->lMargin - $this->rMargin - $labelW - 14;
        $this->SetFont('Helvetica', '', 8.5);
        foreach ($labels as $i => $label) {
            if ($this->GetY() + 7 > $this->PageBreakTrigger) {
                $this->AddPage();
            }
            $y = $this->GetY();
            $this->Cell($labelW, 6, self::enc(mb_strimwidth((string) $label, 0, 40, '...')), 0, 0, 'R');
            $w = max(0.5, $values[$i] / $max * $trackW);
            $this->SetFillColor(21, 115, 71);
            $this->Rect($this->lMargin + $labelW + 2, $y + 1.2, $w, 3.6, 'F');
            $this->SetXY($this->lMargin + $labelW + 4 + $w, $y);
            $this->Cell(12, 6, (string) $values[$i]);
            $this->SetXY($this->lMargin, $y + 6.5);
        }
    }
}

/* ----------------------------------------------------------------------------
 *  [B] report_pdf(): title, key figures, graph and tables of the report
 * ---------------------------------------------------------------------------- */

/** lk_9002 EXPORT PDF: writes the report to a PDF file and sends it to the browser as a download. */
function report_pdf(array $rep, string $competition, string $generatedBy, string $fileName): void
{
    $pdf = new ReportPdf($rep['landscape'] ? 'L' : 'P', 'mm', 'A4');
    $pdf->competition = $competition;
    $pdf->footerText = 'Generated ' . date('d/m/Y, g:i a') . ' by ' . $generatedBy . '. LigaKita football tournament management system.';
    $pdf->SetTitle(ReportPdf::enc($rep['title']));
    $pdf->SetAuthor('LigaKita');
    $pdf->AliasNbPages();
    $pdf->SetMargins(15, 15, 15);
    $pdf->SetAutoPageBreak(true, 16);
    $pdf->AddPage();
    $width = $pdf->GetPageWidth() - 30;

    // Title and filters.
    $pdf->SetFont('Helvetica', 'B', 16);
    $pdf->Cell(0, 8, ReportPdf::enc($rep['title']), 0, 1);
    $pdf->SetFont('Helvetica', '', 9.5);
    $pdf->SetTextColor(100, 100, 100);
    $pdf->Cell(0, 6, ReportPdf::enc($rep['filters']), 0, 1);
    $pdf->SetTextColor(33, 37, 41);
    $pdf->Ln(3);

    if ($rep['notice']) {
        $pdf->SetFillColor(232, 244, 250);
        $pdf->SetFont('Helvetica', '', 9);
        $pdf->MultiCell(0, 5.5, ReportPdf::enc($rep['notice']), 0, 'L', true);
        $pdf->Ln(3);
    }

    // Key figures as boxes in one row.
    if ($rep['summary']) {
        $n = count($rep['summary']);
        $boxW = ($width - 3 * ($n - 1)) / $n;
        $y = $pdf->GetY();
        foreach ($rep['summary'] as $i => [$label, $value]) {
            $x = 15 + $i * ($boxW + 3);
            $pdf->SetDrawColor(210, 210, 210);
            $pdf->Rect($x, $y, $boxW, 16);
            $pdf->SetXY($x + 2, $y + 1.5);
            $pdf->SetFont('Helvetica', '', 7.5);
            $pdf->SetTextColor(110, 110, 110);
            $pdf->Cell($boxW - 4, 4, ReportPdf::enc($label));
            $pdf->SetXY($x + 2, $y + 6.5);
            $pdf->SetTextColor(33, 37, 41);
            $text = ReportPdf::enc((string) $value);
            $pdf->SetFont('Helvetica', 'B', $pdf->GetStringWidth($text) > $boxW * 0.55 ? 9 : 13);
            $pdf->Cell($boxW - 4, 7, $text);
        }
        $pdf->SetXY(15, $y + 21);
    }

    if ($rep['chart']) {
        $pdf->SetFont('Helvetica', 'B', 11);
        $pdf->Cell(0, 7, ReportPdf::enc($rep['chart']['title']), 0, 1);
        $pdf->bars($rep['chart']['labels'], $rep['chart']['values']);
        $pdf->Ln(4);
    }

    foreach ($rep['sections'] as $sec) {
        if ($pdf->GetY() + 24 > $pdf->GetPageHeight() - 16) {
            $pdf->AddPage();
        }
        $pdf->SetFont('Helvetica', 'B', 11);
        $pdf->Cell(0, 8, ReportPdf::enc($sec['heading']), 0, 1);
        $pdf->table($sec['cols'], $sec['rows'], $sec['shade'] ?? [], $sec['empty'] ?? '');
        if (!empty($sec['note'])) {
            $pdf->Ln(1);
            $pdf->SetFont('Helvetica', 'I', 8);
            $pdf->SetTextColor(110, 110, 110);
            $pdf->MultiCell(0, 4.5, ReportPdf::enc($sec['note']));
            $pdf->SetTextColor(33, 37, 41);
        }
        $pdf->Ln(4);
    }
    $pdf->Output('D', $fileName);
}
