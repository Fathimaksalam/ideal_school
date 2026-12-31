<?php
/**
 * School office contact details shown on the website.
 */

function contact_info_defaults(): array
{
    $school = require dirname(__DIR__) . '/config/school.php';
    $contact = $school['contact'] ?? [];
    $phones = $contact['phones'] ?? [];

    return [
        'address'          => (string) ($contact['address'] ?? ''),
        'phone'            => is_array($phones) ? implode(', ', $phones) : (string) $phones,
        'principal_phone'  => '',
        'email'            => (string) ($contact['email'] ?? ''),
        'office_days'      => 'Monday – Saturday',
        'office_hours'     => '9:00 AM – 4:00 PM',
    ];
}

function contact_info_phones(string $phone): array
{
    $parts = preg_split('/\s*,\s*/', trim($phone)) ?: [];
    $phones = [];
    foreach ($parts as $part) {
        $part = contact_info_clean_phone((string) $part);
        if ($part !== '') {
            $phones[] = $part;
        }
    }
    return $phones;
}

function contact_info_clean_phone(string $phone): string
{
    $phone = trim($phone);
    $phone = preg_replace('/[^\d+\-\s()]/', '', $phone) ?? '';
    return trim(preg_replace('/\s+/', ' ', $phone) ?? '');
}

function contact_info_join_phones(array $phones): string
{
    $clean = [];
    foreach ($phones as $phone) {
        $phone = contact_info_clean_phone((string) $phone);
        if ($phone !== '' && !in_array($phone, $clean, true)) {
            $clean[] = $phone;
        }
    }
    return implode(', ', $clean);
}

function contact_info_ensure_phone_capacity(PDO $pdo): void
{
    $column = $pdo->query("SHOW COLUMNS FROM contact_info LIKE 'phone'")->fetch();
    if (!$column) {
        return;
    }

    if (preg_match('/varchar\((\d+)\)/i', (string) ($column['Type'] ?? ''), $match) && (int) $match[1] < 500) {
        $pdo->exec('ALTER TABLE contact_info MODIFY phone VARCHAR(500) NOT NULL');
    }
}

function contact_info_ensure_schema(PDO $pdo): void
{
    contact_info_ensure_phone_capacity($pdo);

    $column = $pdo->query("SHOW COLUMNS FROM contact_info LIKE 'principal_phone'")->fetch();
    if (!$column) {
        $pdo->exec("ALTER TABLE contact_info ADD COLUMN principal_phone VARCHAR(500) NOT NULL DEFAULT '' AFTER phone");
    }
}

function contact_info_load(?PDO $pdo): array
{
    $defaults = contact_info_defaults();
    if (!$pdo) {
        return $defaults;
    }

    try {
        contact_info_ensure_schema($pdo);
        $row = $pdo->query('SELECT address, phone, principal_phone, email, office_days, office_hours FROM contact_info WHERE id = 1 LIMIT 1')->fetch();
    } catch (Throwable $e) {
        return $defaults;
    }

    if (!$row) {
        return $defaults;
    }

    return [
        'address'         => trim((string) $row['address']) !== '' ? trim((string) $row['address']) : $defaults['address'],
        'phone'           => trim((string) $row['phone']) !== '' ? trim((string) $row['phone']) : $defaults['phone'],
        'principal_phone' => trim((string) ($row['principal_phone'] ?? '')),
        'email'           => trim((string) $row['email']) !== '' ? trim((string) $row['email']) : $defaults['email'],
        'office_days'     => trim((string) $row['office_days']) !== '' ? trim((string) $row['office_days']) : $defaults['office_days'],
        'office_hours'    => trim((string) $row['office_hours']) !== '' ? trim((string) $row['office_hours']) : $defaults['office_hours'],
    ];
}

function school_apply_contact(array $school, ?PDO $pdo): array
{
    $info = contact_info_load($pdo);
    $officePhones = contact_info_phones($info['phone']);
    $principalPhones = contact_info_phones($info['principal_phone'] ?? '');
    $allPhones = [];
    foreach (array_merge($officePhones, $principalPhones) as $phone) {
        if (!in_array($phone, $allPhones, true)) {
            $allPhones[] = $phone;
        }
    }

    $school['contact'] = [
        'address'           => $info['address'],
        'phones'            => $allPhones,
        'office_phones'     => $officePhones,
        'principal_phones'  => $principalPhones,
        'email'             => $info['email'],
        'office_days'       => $info['office_days'],
        'office_hours'      => $info['office_hours'],
    ];
    return $school;
}

function contact_info_save(PDO $pdo, array $info): void
{
    contact_info_ensure_schema($pdo);

    $stmt = $pdo->prepare("
        INSERT INTO contact_info (id, address, phone, principal_phone, email, office_days, office_hours)
        VALUES (1, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            address = VALUES(address),
            phone = VALUES(phone),
            principal_phone = VALUES(principal_phone),
            email = VALUES(email),
            office_days = VALUES(office_days),
            office_hours = VALUES(office_hours)
    ");
    $stmt->execute([
        $info['address'],
        $info['phone'],
        $info['principal_phone'] ?? '',
        $info['email'],
        $info['office_days'],
        $info['office_hours'],
    ]);
}
