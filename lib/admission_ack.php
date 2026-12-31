<?php
/**
 * Admission acknowledgement helpers — application number + PDF generation.
 */

require_once __DIR__ . '/fpdf/fpdf.php';

function admission_application_no(int $id, ?string $createdAt = null): string
{
    $year = $createdAt ? date('Y', strtotime($createdAt)) : date('Y');
    return 'IEMS-' . $year . '-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
}

function admission_ack_pdf_text(string $value): string
{
    $value = trim($value);
    if ($value === '') {
        return '—';
    }

    $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $value);
    if ($converted === false) {
        $converted = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $value);
    }

    return $converted !== false ? $converted : preg_replace('/[^\x20-\x7E]/', '?', $value);
}

function admission_ack_nb_lines(FPDF $pdf, float $width, string $text): int
{
    $text = str_replace("\r", '', $text);
    if ($text === '') {
        return 1;
    }

    $lines = 0;
    foreach (explode("\n", $text) as $paragraph) {
        $words = preg_split('/\s+/', $paragraph) ?: [''];
        $current = '';
        $paraLines = 1;
        foreach ($words as $word) {
            $trial = $current === '' ? $word : $current . ' ' . $word;
            if ($pdf->GetStringWidth($trial) <= $width) {
                $current = $trial;
                continue;
            }
            if ($current !== '') {
                $paraLines++;
                $current = $word;
            }
            while ($pdf->GetStringWidth($current) > $width && strlen($current) > 1) {
                $paraLines++;
                $cut = strlen($current) - 1;
                while ($cut > 1 && $pdf->GetStringWidth(substr($current, 0, $cut)) > $width) {
                    $cut--;
                }
                $current = substr($current, $cut);
            }
        }
        $lines += $paraLines;
    }

    return max(1, $lines);
}

function build_admission_ack_pdf(array $row, array $school): FPDF
{
    $appNo      = admission_application_no((int) $row['id'], $row['created_at'] ?? null);
    $schoolName = admission_ack_pdf_text($school['name'] ?? 'Ideal English Medium School');
    $location   = admission_ack_pdf_text($school['location'] ?? '');
    $submitted  = !empty($row['created_at'])
        ? date('d M Y, h:i A', strtotime($row['created_at']))
        : date('d M Y, h:i A');

    $contact = $school['contact'] ?? [];
    $officePhones = isset($contact['office_phones']) && is_array($contact['office_phones'])
        ? $contact['office_phones']
        : (isset($contact['phones']) && is_array($contact['phones']) ? $contact['phones'] : []);
    $principalPhones = isset($contact['principal_phones']) && is_array($contact['principal_phones'])
        ? $contact['principal_phones']
        : [];
    $phones  = implode(', ', $officePhones);
    $principal = implode(', ', $principalPhones);
    $email   = $contact['email'] ?? '';

    $pdf = new FPDF('P', 'mm', 'A4');
    $pdf->SetMargins(14, 12, 14);
    $pdf->SetAutoPageBreak(false);
    $pdf->AddPage();
    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetDrawColor(0, 0, 0);
    $pdf->SetLineWidth(0.35);
    $pdf->Rect(8, 8, 194, 281);

    $logoPath = dirname(__DIR__) . '/media/logo/ideal_school_logo.png';
    $headerTop = 12;
    if (is_file($logoPath)) {
        $pdf->Image($logoPath, 14, $headerTop, 52);
    }

    $pdf->SetXY(70, 13.5);
    $pdf->SetFont('Arial', 'B', 13);
    $pdf->Cell(126, 6, strtoupper($schoolName), 0, 1, 'R');
    $pdf->SetX(70);
    $pdf->SetFont('Arial', '', 8.5);
    $pdf->Cell(126, 4.4, $location, 0, 1, 'R');
    $officeLine = [];
    if ($phones !== '') {
        $officeLine[] = 'Office: ' . $phones;
    }
    if ($principal !== '') {
        $officeLine[] = 'Principal: ' . $principal;
    }
    if ($email !== '') {
        $officeLine[] = 'Email: ' . $email;
    }
    if ($officeLine !== []) {
        $pdf->SetX(70);
        $pdf->Cell(126, 4.4, admission_ack_pdf_text(implode('   |   ', $officeLine)), 0, 1, 'R');
    }

    $pdf->SetY(29.5);
    $pdf->SetLineWidth(0.6);
    $pdf->Line(14, 29.5, 196, 29.5);
    $pdf->SetLineWidth(0.2);
    $pdf->Line(14, 30.5, 196, 30.5);

    $pdf->SetY(33);
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(0, 6.5, 'ADMISSION APPLICATION ACKNOWLEDGEMENT', 0, 1, 'C');

    $pdf->SetFont('Arial', '', 8.4);
    $pdf->MultiCell(0, 4.1, admission_ack_pdf_text(
        'This acknowledges that an online admission application has been received by the school. This is not a confirmation of admission. Final admission depends on seat availability, document verification, and meeting with the Principal.'
    ), 0, 'L');
    $pdf->Ln(2.2);

    admission_ack_meta_row($pdf, 'Application No.', $appNo, 'Submitted on', $submitted);

    $studentStart = $pdf->GetY() + 3.2;
    $pdf->SetY($studentStart);
    admission_ack_section($pdf, 'Student Details');

    $photoW = 35;
    $photoH = 45;
    $photoX = 161;
    $photoY = $pdf->GetY();
    $pdf->SetLineWidth(0.35);
    $pdf->Rect($photoX, $photoY, $photoW, $photoH);
    $pdf->SetFont('Arial', '', 7);
    $pdf->SetXY($photoX + 1.5, $photoY + 16);
    $pdf->MultiCell($photoW - 3, 3.4, "Affix passport\nsize photograph", 0, 'C');
    $pdf->SetXY(14, $photoY);

    $leftW = 143;
    admission_ack_full_row($pdf, 'Student Name', $row['student_name'] ?? '', $leftW, 8.8);
    admission_ack_pair_row(
        $pdf,
        'Date of Birth',
        !empty($row['date_of_birth']) ? date('d M Y', strtotime($row['date_of_birth'])) : '',
        'Gender',
        $row['gender'] ?? '',
        $leftW,
        8.8
    );
    admission_ack_pair_row($pdf, 'Class Applied', $row['student_class'] ?? '', 'Religion', $row['religion'] ?? '', $leftW, 8.8);
    admission_ack_pair_row($pdf, 'Caste', $row['caste'] ?? '', 'Place of Birth', $row['place_of_birth'] ?? '', $leftW, 8.8);
    admission_ack_pair_row($pdf, 'Identification Mark', $row['identification_mark'] ?? '', 'Aadhaar No.', $row['aadhar_no'] ?? '', $leftW, 8.8);

    $pdf->SetY(max($pdf->GetY(), $photoY + $photoH) + 3.4);
    admission_ack_section($pdf, 'Parent / Guardian Details');
    admission_ack_pair_row($pdf, "Father's Name", $row['father_name'] ?? '', "Father's Occupation", $row['father_occupation'] ?? '');
    admission_ack_pair_row($pdf, "Mother's Name", $row['mother_name'] ?? '', "Mother's Occupation", $row['mother_occupation'] ?? '');

    $pdf->Ln(3.4);
    admission_ack_section($pdf, 'Contact Details');
    admission_ack_pair_row($pdf, 'Contact No.', $row['contact_no'] ?? '', 'WhatsApp', $row['whatsapp'] ?? '');
    admission_ack_pair_row($pdf, 'Mobile', $row['mobile'] ?? '', 'Email', $row['email'] ?? '');
    admission_ack_full_row($pdf, 'Address', $row['address'] ?? '');

    $pdf->Ln(3.2);
    $pdf->SetFont('Arial', 'I', 8);
    $pdf->MultiCell(0, 3.9, admission_ack_pdf_text(
        'Please keep this acknowledgement for your records. Bring a printed copy, with a passport size photograph affixed, when you meet the Principal. For queries, contact the school office.'
    ), 0, 'L');

    $signY = 268;
    if ($pdf->GetY() + 16 > $signY) {
        $signY = min(276, $pdf->GetY() + 10);
    }
    $pdf->SetY($signY);
    $pdf->SetFont('Arial', '', 8.5);
    $pdf->Cell(88, 4.5, '______________________________', 0, 0, 'L');
    $pdf->Cell(0, 4.5, '______________________________', 0, 1, 'R');
    $pdf->Cell(88, 4.5, 'Parent / Guardian', 0, 0, 'L');
    $pdf->Cell(0, 4.5, 'For School Office', 0, 1, 'R');

    return $pdf;
}

function admission_ack_section(FPDF $pdf, string $title, float $width = 182): void
{
    $pdf->SetFont('Arial', 'B', 9.2);
    $pdf->SetTextColor(0, 0, 0);
    $pdf->Cell($width, 5.6, strtoupper(admission_ack_pdf_text($title)), 0, 1, 'L');
    $pdf->SetLineWidth(0.3);
    $y = $pdf->GetY();
    $pdf->Line(14, $y, 14 + $width, $y);
    $pdf->Ln(1.6);
}

function admission_ack_meta_row(FPDF $pdf, string $label1, string $value1, string $label2, string $value2): void
{
    $h = 8;
    $pdf->SetLineWidth(0.3);
    $pdf->SetFont('Arial', 'B', 8.5);
    $pdf->Cell(30, $h, '  ' . admission_ack_pdf_text($label1), 1, 0, 'L');
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->Cell(62, $h, '  ' . admission_ack_pdf_text($value1), 1, 0, 'L');
    $pdf->SetFont('Arial', 'B', 8.5);
    $pdf->Cell(28, $h, '  ' . admission_ack_pdf_text($label2), 1, 0, 'L');
    $pdf->SetFont('Arial', '', 9);
    $pdf->Cell(62, $h, '  ' . admission_ack_pdf_text($value2), 1, 1, 'L');
}

function admission_ack_full_row(FPDF $pdf, string $label, string $value, float $width = 182, float $minH = 6.4): void
{
    $labelW = 34;
    $valueW = $width - $labelW;
    $lineH = 5.1;
    $text = admission_ack_pdf_text($value);
    $pdf->SetFont('Arial', '', 8.3);
    $lines = admission_ack_nb_lines($pdf, $valueW - 2, $text);
    $rowH = max($minH, ($lines * $lineH) + 1.2);
    $x = 14;
    $y = $pdf->GetY();

    $pdf->SetLineWidth(0.25);
    $pdf->Rect($x, $y, $labelW, $rowH);
    $pdf->Rect($x + $labelW, $y, $valueW, $rowH);
    $pdf->SetXY($x + 1.2, $y + 0.7);
    $pdf->SetFont('Arial', 'B', 8);
    $pdf->Cell($labelW - 2, 5, admission_ack_pdf_text($label), 0, 0, 'L');
    $pdf->SetXY($x + $labelW + 1.2, $y + 0.7);
    $pdf->SetFont('Arial', '', 8.3);
    $pdf->MultiCell($valueW - 2.2, $lineH, $text, 0, 'L');
    $pdf->SetY($y + $rowH);
}

function admission_ack_pair_row(
    FPDF $pdf,
    string $label1,
    string $value1,
    string $label2,
    string $value2,
    float $width = 182,
    float $minH = 6.4
): void {
    $half = $width / 2;
    $labelW = $width < 160 ? 32 : 36;
    $valueW = $half - $labelW;
    $lineH = 5.1;
    $text1 = admission_ack_pdf_text($value1);
    $text2 = admission_ack_pdf_text($value2);

    $pdf->SetFont('Arial', '', 8.3);
    $valueLines = max(
        admission_ack_nb_lines($pdf, $valueW - 2, $text1),
        admission_ack_nb_lines($pdf, $valueW - 2, $text2)
    );
    $pdf->SetFont('Arial', 'B', 7.7);
    $labelLines = max(
        admission_ack_nb_lines($pdf, $labelW - 1.8, admission_ack_pdf_text($label1)),
        admission_ack_nb_lines($pdf, $labelW - 1.8, admission_ack_pdf_text($label2))
    );
    $rowH = max($minH, ($valueLines * $lineH) + 1.2, ($labelLines * 3.6) + 1.4);
    $x = 14;
    $y = $pdf->GetY();
    $pdf->SetLineWidth(0.25);
    $pdf->Rect($x, $y, $labelW, $rowH);
    $pdf->Rect($x + $labelW, $y, $valueW, $rowH);
    $pdf->Rect($x + $half, $y, $labelW, $rowH);
    $pdf->Rect($x + $half + $labelW, $y, $valueW, $rowH);

    $pdf->SetXY($x + 1.1, $y + 0.7);
    $pdf->SetFont('Arial', 'B', 7.7);
    $pdf->MultiCell($labelW - 1.8, 3.6, admission_ack_pdf_text($label1), 0, 'L');
    $pdf->SetXY($x + $labelW + 1.1, $y + 0.7);
    $pdf->SetFont('Arial', '', 8.3);
    $pdf->MultiCell($valueW - 2, $lineH, $text1, 0, 'L');

    $pdf->SetXY($x + $half + 1.1, $y + 0.7);
    $pdf->SetFont('Arial', 'B', 7.7);
    $pdf->MultiCell($labelW - 1.8, 3.6, admission_ack_pdf_text($label2), 0, 'L');
    $pdf->SetXY($x + $half + $labelW + 1.1, $y + 0.7);
    $pdf->SetFont('Arial', '', 8.3);
    $pdf->MultiCell($valueW - 2, $lineH, $text2, 0, 'L');

    $pdf->SetY($y + $rowH);
}

function admission_ack_download_url(int $id, string $token): string
{
    return '/website/admission-ack?id=' . $id . '&token=' . rawurlencode($token);
}
