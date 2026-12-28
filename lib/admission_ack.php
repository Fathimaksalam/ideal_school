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

function build_admission_ack_pdf(array $row, array $school): FPDF
{
    $appNo   = admission_application_no((int) $row['id'], $row['created_at'] ?? null);
    $schoolName = admission_ack_pdf_text($school['name'] ?? 'Ideal English Medium School');
    $location   = admission_ack_pdf_text($school['location'] ?? '');
    $submitted  = !empty($row['created_at'])
        ? date('d M Y, h:i A', strtotime($row['created_at']))
        : date('d M Y, h:i A');

    $pdf = new FPDF('P', 'mm', 'A4');
    $pdf->SetMargins(18, 18, 18);
    $pdf->SetAutoPageBreak(true, 18);
    $pdf->AddPage();

    // Header band
    $pdf->SetFillColor(0, 38, 74); // navy
    $pdf->Rect(0, 0, 210, 32, 'F');
    $pdf->SetTextColor(255, 185, 0); // gold
    $pdf->SetFont('Arial', 'B', 16);
    $pdf->SetXY(18, 8);
    $pdf->Cell(174, 8, $schoolName, 0, 1, 'C');
    $pdf->SetTextColor(247, 244, 236);
    $pdf->SetFont('Arial', '', 10);
    $pdf->Cell(174, 6, $location, 0, 1, 'C');

    $pdf->SetY(40);
    $pdf->SetTextColor(0, 38, 74);
    $pdf->SetFont('Arial', 'B', 14);
    $pdf->Cell(0, 8, 'Admission Application Acknowledgement', 0, 1, 'C');

    $pdf->SetDrawColor(255, 185, 0);
    $pdf->SetLineWidth(0.6);
    $pdf->Line(55, $pdf->GetY() + 1, 155, $pdf->GetY() + 1);
    $pdf->Ln(8);

    $pdf->SetFont('Arial', '', 11);
    $pdf->MultiCell(0, 6, admission_ack_pdf_text(
        'This acknowledges that an online admission application has been received by the school. This is not a confirmation of admission. Final admission depends on seat availability, document verification, and meeting with the Principal.'
    ), 0, 'L');
    $pdf->Ln(4);

    // Application number highlight
    $pdf->SetFillColor(247, 244, 236);
    $pdf->SetDrawColor(0, 38, 74);
    $pdf->SetLineWidth(0.3);
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(0, 12, 'Application No: ' . $appNo, 1, 1, 'C', true);
    $pdf->Ln(6);

    admission_ack_section($pdf, 'Student Details');
    admission_ack_row($pdf, 'Student Name', $row['student_name'] ?? '');
    admission_ack_row($pdf, 'Date of Birth', !empty($row['date_of_birth']) ? date('d M Y', strtotime($row['date_of_birth'])) : '');
    admission_ack_row($pdf, 'Gender', $row['gender'] ?? '');
    admission_ack_row($pdf, 'Class Applied', $row['student_class'] ?? '');
    admission_ack_row($pdf, 'Religion', $row['religion'] ?? '');
    admission_ack_row($pdf, 'Caste', $row['caste'] ?? '');
    admission_ack_row($pdf, 'Place of Birth', $row['place_of_birth'] ?? '');
    admission_ack_row($pdf, 'Identification Mark', $row['identification_mark'] ?? '');
    admission_ack_row($pdf, 'Aadhaar No.', $row['aadhar_no'] ?? '');

    $pdf->Ln(3);
    admission_ack_section($pdf, 'Parent / Guardian Details');
    admission_ack_row($pdf, "Father's Name", $row['father_name'] ?? '');
    admission_ack_row($pdf, "Father's Occupation", $row['father_occupation'] ?? '');
    admission_ack_row($pdf, "Mother's Name", $row['mother_name'] ?? '');
    admission_ack_row($pdf, "Mother's Occupation", $row['mother_occupation'] ?? '');

    $pdf->Ln(3);
    admission_ack_section($pdf, 'Contact Details');
    admission_ack_row($pdf, 'Contact No.', $row['contact_no'] ?? '');
    admission_ack_row($pdf, 'WhatsApp', $row['whatsapp'] ?? '');
    admission_ack_row($pdf, 'Mobile', $row['mobile'] ?? '');
    admission_ack_row($pdf, 'Email', $row['email'] ?? '');
    admission_ack_row($pdf, 'Address', $row['address'] ?? '', true);

    $pdf->Ln(6);
    $pdf->SetFont('Arial', '', 10);
    $pdf->Cell(0, 6, 'Submitted on: ' . $submitted, 0, 1, 'L');
    $pdf->Ln(2);
    $pdf->SetFont('Arial', 'I', 9);
    $pdf->SetTextColor(80, 80, 80);
    $pdf->MultiCell(0, 5, admission_ack_pdf_text(
        'Please keep this acknowledgement for your records. Bring a printed copy when you meet the Principal. For queries, contact the school office.'
    ), 0, 'L');

    $contact = $school['contact'] ?? [];
    $phones  = isset($contact['phones']) && is_array($contact['phones']) ? implode(', ', $contact['phones']) : '';
    $email   = $contact['email'] ?? '';
    $pdf->Ln(4);
    $pdf->SetTextColor(0, 38, 74);
    $pdf->SetFont('Arial', '', 9);
    if ($phones !== '') {
        $pdf->Cell(0, 5, 'Phone: ' . admission_ack_pdf_text($phones), 0, 1, 'L');
    }
    if ($email !== '') {
        $pdf->Cell(0, 5, 'Email: ' . admission_ack_pdf_text($email), 0, 1, 'L');
    }

    $pdf->Ln(10);
    $pdf->SetFont('Arial', '', 9);
    $pdf->Cell(90, 5, '______________________________', 0, 0, 'L');
    $pdf->Cell(0, 5, '______________________________', 0, 1, 'R');
    $pdf->Cell(90, 5, 'Parent / Guardian', 0, 0, 'L');
    $pdf->Cell(0, 5, 'For School Office', 0, 1, 'R');

    return $pdf;
}

function admission_ack_section(FPDF $pdf, string $title): void
{
    $pdf->SetFillColor(0, 38, 74);
    $pdf->SetTextColor(247, 244, 236);
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->Cell(0, 8, admission_ack_pdf_text($title), 0, 1, 'L', true);
    $pdf->SetTextColor(0, 38, 74);
    $pdf->Ln(1);
}

function admission_ack_row(FPDF $pdf, string $label, string $value, bool $multiline = false): void
{
    $labelW = 52;
    $valueW = 122;
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->Cell($labelW, 6, admission_ack_pdf_text($label), 0, 0, 'L');
    $pdf->SetFont('Arial', '', 10);

    $text = admission_ack_pdf_text($value);
    if ($multiline) {
        $y = $pdf->GetY();
        $pdf->MultiCell($valueW, 6, $text, 0, 'L');
        if ($pdf->GetY() < $y + 6) {
            $pdf->SetY($y + 6);
        }
    } else {
        $pdf->Cell($valueW, 6, $text, 0, 1, 'L');
    }
}

function admission_ack_download_url(int $id, string $token): string
{
    return '/website/admission-ack?id=' . $id . '&token=' . rawurlencode($token);
}
