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
        'address'      => (string) ($contact['address'] ?? ''),
        'phone'        => is_array($phones) ? implode(', ', $phones) : (string) $phones,
        'email'        => (string) ($contact['email'] ?? ''),
        'office_days'  => 'Monday – Saturday',
        'office_hours' => '9:00 AM – 4:00 PM',
    ];
}

function contact_info_phones(string $phone): array
{
    $parts = preg_split('/\s*,\s*/', trim($phone)) ?: [];
    $phones = [];
    foreach ($parts as $part) {
        $part = trim((string) $part);
        if ($part !== '') {
            $phones[] = $part;
        }
    }
    return $phones;
}

function contact_info_load(?PDO $pdo): array
{
    $defaults = contact_info_defaults();
    if (!$pdo) {
        return $defaults;
    }

    try {
        $row = $pdo->query('SELECT address, phone, email, office_days, office_hours FROM contact_info WHERE id = 1 LIMIT 1')->fetch();
    } catch (Throwable $e) {
        return $defaults;
    }

    if (!$row) {
        return $defaults;
    }

    return [
        'address'      => trim((string) $row['address']) !== '' ? trim((string) $row['address']) : $defaults['address'],
        'phone'        => trim((string) $row['phone']) !== '' ? trim((string) $row['phone']) : $defaults['phone'],
        'email'        => trim((string) $row['email']) !== '' ? trim((string) $row['email']) : $defaults['email'],
        'office_days'  => trim((string) $row['office_days']) !== '' ? trim((string) $row['office_days']) : $defaults['office_days'],
        'office_hours' => trim((string) $row['office_hours']) !== '' ? trim((string) $row['office_hours']) : $defaults['office_hours'],
    ];
}

function school_apply_contact(array $school, ?PDO $pdo): array
{
    $info = contact_info_load($pdo);
    $school['contact'] = [
        'address'      => $info['address'],
        'phones'       => contact_info_phones($info['phone']),
        'email'        => $info['email'],
        'office_days'  => $info['office_days'],
        'office_hours' => $info['office_hours'],
    ];
    return $school;
}

function contact_info_save(PDO $pdo, array $info): void
{
    $stmt = $pdo->prepare("
        INSERT INTO contact_info (id, address, phone, email, office_days, office_hours)
        VALUES (1, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            address = VALUES(address),
            phone = VALUES(phone),
            email = VALUES(email),
            office_days = VALUES(office_days),
            office_hours = VALUES(office_hours)
    ");
    $stmt->execute([
        $info['address'],
        $info['phone'],
        $info['email'],
        $info['office_days'],
        $info['office_hours'],
    ]);
}
