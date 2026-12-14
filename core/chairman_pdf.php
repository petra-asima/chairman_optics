<?php
require_once __DIR__ . '/../lib/fpdf/fpdf.php';

/** Turn our UTF-8 text into the Windows-1252 text FPDF expects. */
function pdf_text($text): string
{
    mb_substitute_character(0x3F);
    return mb_convert_encoding((string) $text, 'Windows-1252', 'UTF-8');
}

function pdf_money($amount): string
{
    return 'GHS ' . number_format((float) $amount, 2);
}

class ChairmanPdf extends FPDF
{
    public $docTitle = '';

    const NAVY = [12, 43, 99];
    const BLUE = [11, 90, 151];
    const PALE = [234, 244, 249];
    const GREY = [91, 107, 134];

    public function Header()
    {
        $this->Image(__DIR__ . '/../images/logo-print.jpg', 15, 12, 55);

        $this->SetFont('Helvetica', 'B', 22);
        $this->SetTextColor(...self::NAVY);
        $this->SetXY(110, 12);
        $this->Cell(85, 10, pdf_text($this->docTitle), 0, 2, 'R');

        $this->SetFont('Helvetica', '', 9);
        $this->SetTextColor(...self::GREY);
        $this->Cell(85, 5, pdf_text(SITE_FULL_NAME), 0, 2, 'R');
        $this->Cell(85, 5, pdf_text(SITE_ADDRESS), 0, 2, 'R');
        $this->Cell(85, 5, pdf_text(SITE_PHONE . '  |  ' . SITE_EMAIL), 0, 2, 'R');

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

    public function totalLine(string $label, string $value, bool $strong = false, array $colour = self::NAVY): void
    {
        $this->SetX(115);
        $this->SetFont('Helvetica', $strong ? 'B' : '', $strong ? 11 : 10);
        $this->SetTextColor(...$colour);
        $this->Cell(45, 7, pdf_text($label), 0, 0, 'R');
        $this->Cell(35, 7, pdf_text($value), 0, 1, 'R');
    }
}
