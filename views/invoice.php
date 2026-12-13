<?php
// View: draws an invoice or a receipt as a PDF with FPDF.
// It is a view like any other page, but its output is a PDF, not HTML.
// The page layout and text helpers are in core/chairman_pdf.php.
// The code that includes it sets:
//   $order     an order from OrderClass::getOrderForStaff() (with items and payments)
//   $document  'invoice' or 'receipt'
//   $payment   (receipt only) the payment row this receipt is for
//   $pdfAsString (optional) true to get the PDF back in $pdfString instead of
//              showing it, e.g. to attach it to the order confirmation email
require_once __DIR__ . '/../core/chairman_pdf.php';
require_once __DIR__ . '/../controllers/CustomiserController.php';

// =====================================================================
// Build the document
// =====================================================================

$pdf = new ChairmanPdf('P', 'mm', 'A4');
$pdf->docTitle = $document === 'receipt' ? 'RECEIPT' : 'INVOICE';
$pdf->AliasNbPages(); // lets the footer say "Page 1 of 2"
$pdf->SetMargins(15, 15, 15);
$pdf->SetAutoPageBreak(true, 25);
$pdf->SetTitle(pdf_text($pdf->docTitle . ' ' . $order['invoice_no']));
$pdf->SetAuthor(SITE_FULL_NAME);
$pdf->AddPage();

$balance = round((float) $order['order_total'] - (float) $order['amount_paid'], 2);
$buyer   = $order['buyer_name'] . ($order['folder_no'] ? '  (' . $order['folder_no'] . ')' : '');

if ($document === 'invoice') {
    // ---------- Invoice: who, what, how much, and what has been paid ----------
    $pdf->labelValue(15, 48, 60, 'Invoice no.', $order['invoice_no']);
    $pdf->labelValue(75, 48, 50, 'Date', date('d M Y', strtotime($order['order_date'])));
    $pdf->labelValue(125, 48, 35, 'Status', $order['order_status']);
    $pdf->labelValue(160, 48, 35, 'Placed', $order['order_source']);

    $pdf->labelValue(15, 63, 110, 'Bill to', $buyer);
    $pdf->SetFont('Helvetica', '', 9);
    $pdf->SetTextColor(60, 60, 60);
    $pdf->SetX(15);
    $pdf->Cell(110, 5, pdf_text(trim(($order['buyer_contact'] ?? '') . '   ' . ($order['buyer_email'] ?? ''))), 0, 1);
    if ($order['delivery_method'] === 'Delivery' && $order['delivery_address']) {
        $pdf->SetX(15);
        $pdf->Cell(110, 5, pdf_text('Deliver to: ' . $order['delivery_address']), 0, 1);
    }

    // Items table
    $pdf->SetY(88);
    $pdf->tableHead([['Description', 100, 'L'], ['Qty', 15, 'C'], ['Unit price', 32, 'R'], ['Amount', 33, 'R']]);
    foreach ($order['items'] as $item) {
        // Frame or product + lenses + any custom design extras, as paid
        $each = (float) $item['unit_price'] + (float) $item['lens_price'] + (float) ($item['custom_price'] ?? 0);
        $pdf->Cell(100, 7, $pdf->fit($item['product_title'], 98), 'B');
        $pdf->Cell(15, 7, (string) (int) $item['qty'], 'B', 0, 'C');
        $pdf->Cell(32, 7, pdf_money($each), 'B', 0, 'R');
        $pdf->Cell(33, 7, pdf_money($each * (int) $item['qty']), 'B', 1, 'R');

        // Lens details on a second, smaller line
        if ($item['lens_type']) {
            $lens = 'Lenses: ' . $item['lens_type'] . ($item['lens_coating'] ? ' + ' . $item['lens_coating'] : '')
                  . ' (' . pdf_money($item['lens_price']) . ' per pair)'
                  . ($item['prescription_id'] ? ', prescription #' . (int) $item['prescription_id'] : '');
            $pdf->SetFont('Helvetica', 'I', 8);
            $pdf->SetTextColor(...ChairmanPdf::GREY);
            $pdf->Cell(180, 5, $pdf->fit($lens, 178), 'B', 1);
            $pdf->SetFont('Helvetica', '', 9);
            $pdf->SetTextColor(30, 30, 30);
        }

        // A custom design: every choice, written out (FPDF cannot print "·", so "/" is used)
        $design = CustomiserController::decodeSpec($item['custom_spec'] ?? null);
        if ($design !== null) {
            $line = 'Design: ' . CustomiserController::summary($design, $item['lens_type'], $item['lens_coating'], ' / ')
                  . ((float) $item['custom_price'] > 0 ? ' (design extras ' . pdf_money($item['custom_price']) . ' per pair)' : '');
            $pdf->SetFont('Helvetica', 'I', 8);
            $pdf->SetTextColor(...ChairmanPdf::GREY);
            $pdf->MultiCell(180, 4.5, pdf_text($line), 'B');
            $pdf->SetFont('Helvetica', '', 9);
            $pdf->SetTextColor(30, 30, 30);
        }
    }

    // Totals
    $pdf->Ln(3);
    $pdf->totalLine('Total', pdf_money($order['order_total']), true);
    $pdf->totalLine('Paid', pdf_money($order['amount_paid']));
    if ($order['order_status'] === 'Cancelled') {
        $pdf->totalLine('Order cancelled', '', true, [180, 35, 24]);
    } elseif ($balance > 0) {
        $pdf->totalLine('Balance due', pdf_money($balance), true, [180, 35, 24]);
    } else {
        $pdf->totalLine('Balance due', pdf_money(0), true, [6, 118, 71]);
    }

    // Payments received for this order
    $paid = array_filter($order['payments'], fn($p) => $p['pay_status'] === 'Success');
    if (!empty($paid)) {
        $pdf->Ln(6);
        $pdf->SetFont('Helvetica', 'B', 11);
        $pdf->SetTextColor(...ChairmanPdf::NAVY);
        $pdf->Cell(0, 8, pdf_text('Payments received'), 0, 1);
        $pdf->tableHead([['Date', 45, 'L'], ['Method', 40, 'L'], ['Reference', 62, 'L'], ['Amount', 33, 'R']]);
        foreach ($paid as $p) {
            $pdf->Cell(45, 7, pdf_text(date('d M Y, g:i a', strtotime($p['payment_date']))), 'B');
            $pdf->Cell(40, 7, pdf_text($p['payment_method']), 'B');
            $pdf->Cell(62, 7, $pdf->fit($p['pay_reference'] ?? '-', 60), 'B');
            $pdf->Cell(33, 7, pdf_money($p['amt']), 'B', 1, 'R');
        }
    }

    if ($order['notes']) {
        $pdf->Ln(6);
        $pdf->SetFont('Helvetica', 'I', 9);
        $pdf->SetTextColor(...ChairmanPdf::GREY);
        $pdf->MultiCell(0, 5, pdf_text('Note: ' . $order['notes']));
    }

    $fileName = $order['invoice_no'] . '.pdf';
} else {
    // ---------- Receipt: one payment, and the balance after it ----------
    // Total paid up to and including this payment (payments are in date order)
    $paidSoFar = 0.0;
    foreach ($order['payments'] as $p) {
        if ($p['pay_status'] === 'Success') {
            $paidSoFar += (float) $p['amt'];
        }
        if ((int) $p['pay_id'] === (int) $payment['pay_id']) {
            break;
        }
    }
    $balanceAfter = round((float) $order['order_total'] - $paidSoFar, 2);
    $receiptNo    = sprintf('RCT-%s-%05d', date('Y', strtotime($payment['payment_date'])), $payment['pay_id']);

    $pdf->labelValue(15, 48, 60, 'Receipt no.', $receiptNo);
    $pdf->labelValue(75, 48, 60, 'Date paid', date('d M Y, g:i a', strtotime($payment['payment_date'])));
    $pdf->labelValue(135, 48, 60, 'For invoice', $order['invoice_no']);
    $pdf->labelValue(15, 63, 120, 'Received from', $buyer);

    // The amount, large, in a pale box
    $pdf->SetXY(15, 82);
    $pdf->SetFillColor(...ChairmanPdf::PALE);
    $pdf->SetFont('Helvetica', '', 10);
    $pdf->SetTextColor(...ChairmanPdf::GREY);
    $pdf->Cell(180, 8, pdf_text('AMOUNT RECEIVED'), 0, 2, 'C', true);
    $pdf->SetFont('Helvetica', 'B', 24);
    $pdf->SetTextColor(...ChairmanPdf::NAVY);
    $pdf->Cell(180, 14, pdf_text(pdf_money($payment['amt'])), 0, 1, 'C', true);

    $pdf->Ln(6);
    $rows = [
        'Payment method' => $payment['payment_method'],
        'Reference'      => $payment['pay_reference'] ?? '-',
        'Received by'    => $payment['staff_fname'] ? $payment['staff_fname'] . ' ' . $payment['staff_lname'] : 'Online payment (Paystack)',
        'Order total'    => pdf_money($order['order_total']),
        'Paid to date'   => pdf_money($paidSoFar),
        'Balance after this payment' => pdf_money(max(0, $balanceAfter)),
    ];
    foreach ($rows as $label => $value) {
        $pdf->SetX(15);
        $pdf->SetFont('Helvetica', '', 10);
        $pdf->SetTextColor(...ChairmanPdf::GREY);
        $pdf->Cell(70, 8, pdf_text($label), 'B');
        $pdf->SetFont('Helvetica', 'B', 10);
        $pdf->SetTextColor(...ChairmanPdf::NAVY);
        $pdf->Cell(110, 8, $pdf->fit($value, 108), 'B', 1, 'R');
    }

    $fileName = $receiptNo . '.pdf';
}

if (!empty($pdfAsString)) {
    // "S" returns the PDF as text, e.g. for an email attachment
    $pdfString   = $pdf->Output('S');
    $pdfFileName = $fileName;
} else {
    // "I" shows the PDF in the browser; the person can then print or save it
    $pdf->Output('I', $fileName);
}
