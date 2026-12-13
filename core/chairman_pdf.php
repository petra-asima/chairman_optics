<?php
// The building blocks of our PDF documents (invoices and receipts), drawn
// with FPDF: two text helpers and the page layout (logo, shop details,
// footer). Kept in their own file so views/invoice.php can be used more
// than once in a request (e.g. shown in the browser, or attached to an
// email) without declaring these twice.
//
// FPDF's built-in fonts only know Western European characters, so:
//   - money is written "GHS 250.00" (the cedi sign cannot be printed)
//   - letters FPDF cannot print (e.g. Ɔ, Ɛ) appear as "?"
require_once __DIR__ . '/../lib/fpdf/fpdf.php';

/** Turn our UTF-8 text into the Windows-1252 text FPDF expects. */
function pdf_text($text): string
{
    mb_substitute_character(0x3F); // a character FPDF cannot print becomes "?"
    return mb_convert_encoding((string) $text, 'Windows-1252', 'UTF-8');
}

/** Money for PDFs: GHS 1,250.50 */
function pdf_money($amount): string
{
    return 'GHS ' . number_format((float) $amount, 2);
}

/**
 * Our page layout: the logo and shop details at the top of every page,
 * and a thank-you line and page number at the bottom.
 */
class ChairmanPdf extends FPDF
{
    public $docTitle = '';

    // Brand colours (RGB) from the logo
    const NAVY = [12, 43, 99];
    const BLUE = [11, 90, 151];
    const PALE = [234, 244, 249];
    const GREY = [91, 107, 134];

    public function Header()
    {
        $this->Image(__DIR__ . '/../images/logo-print.jpg', 15, 12, 55);

        // Document title on the right, e.g. INVOICE
        $this->SetFont('Helvetica', 'B', 22);
        $this->SetTextColor(...self::NAVY);
        $this->SetXY(110, 12);
        $this->Cell(85, 10, pdf_text($this->docTitle), 0, 2, 'R');

        // Shop details under the title
        $this->SetFont('Helvetica', '', 9);
        $this->SetTextColor(...self::GREY);
        $this->Cell(85, 5, pdf_text(SITE_FULL_NAME), 0, 2, 'R');
        $this->Cell(85, 5, pdf_text(SITE_ADDRESS), 0, 2, 'R');
        $this->Cell(85, 5, pdf_text(SITE_PHONE . '  |  ' . SITE_EMAIL), 0, 2, 'R');

        // A blue line under the header
        $this->SetDrawColor(...self::BLUE);
        $this->SetLineWidth(0.6);
        $this->Line(15, 42, 195, 42);
        $this->SetY(48);
    }

    public function Footer()
    {
        $this->SetY(-18);
        $this->SetFont('Helvetica', 'I', 8);
        $this->SetTextColor(...self::GREY);
        $this->Cell(0, 5, pdf_text('Thank you for choosing ' . SITE_FULL_NAME . '.'), 0, 1, 'C');
        $this->Cell(0, 5, pdf_text('Printed ' . date('d M Y, g:i a') . '  |  Page ' . $this->PageNo() . ' of {nb}'), 0, 0, 'C');
    }

    /** A small grey label with a value under it, e.g. "Invoice no." / "INV-2026-00001". */
    public function labelValue(float $x, float $y, float $w, string $label, string $value): void
    {
        $this->SetXY($x, $y);
        $this->SetFont('Helvetica', '', 8);
        $this->SetTextColor(...self::GREY);
        $this->Cell($w, 4, pdf_text(strtoupper($label)), 0, 2);
        $this->SetFont('Helvetica', 'B', 10);
        $this->SetTextColor(...self::NAVY);
        $this->Cell($w, 6, pdf_text($value), 0, 2);
    }

    /** Shorten text with "..." so it fits in a table cell. */
    public function fit(string $text, float $width): string
    {
        $text = pdf_text($text);
        if ($this->GetStringWidth($text) <= $width) {
            return $text;
        }
        while ($text !== '' && $this->GetStringWidth($text . '...') > $width) {
            $text = substr($text, 0, -1);
        }
        return $text . '...';
    }

    /** The coloured header row of a table. */
    public function tableHead(array $columns): void
    {
        $this->SetFont('Helvetica', 'B', 9);
        $this->SetFillColor(...self::PALE);
        $this->SetTextColor(...self::NAVY);
        foreach ($columns as [$title, $width, $align]) {
            $this->Cell($width, 8, pdf_text($title), 0, 0, $align, true);
        }
        $this->Ln();
        $this->SetFont('Helvetica', '', 9);
        $this->SetTextColor(30, 30, 30);
    }

    /** One total line on the right, e.g. "Balance due   GHS 350.00". */
    public function totalLine(string $label, string $value, bool $strong = false, array $colour = self::NAVY): void
    {
        $this->SetX(115);
        $this->SetFont('Helvetica', $strong ? 'B' : '', $strong ? 11 : 10);
        $this->SetTextColor(...$colour);
        $this->Cell(45, 7, pdf_text($label), 0, 0, 'R');
        $this->Cell(35, 7, pdf_text($value), 0, 1, 'R');
    }
}
