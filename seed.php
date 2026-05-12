<?php

require __DIR__ . '/lib/bootstrap.php';

$dbPath = __DIR__ . '/db.sqlite';
if (file_exists($dbPath)) {
    unlink($dbPath);
}

$pdo = db();
$pdo->exec(file_get_contents(__DIR__ . '/schema.sql'));

$pdo->exec("
    INSERT INTO staff (email, name) VALUES
        ('freddy@folio.example', 'Freddy Folio')
");

$title = 'Welcome Packet';
$readableId = generate_readable_id($pdo, $title);

$stmt = $pdo->prepare('
    INSERT INTO documents (readable_id, title, body, created_by, publish_at)
    VALUES (?, ?, ?, 1, NULL)
');
$stmt->execute([
    $readableId,
    $title,
    "Welcome to Folio!\n\nThis is the body of your welcome packet.",
]);
$docId = (int) $pdo->lastInsertId();

audit_log('document_created', 'document', $docId, [
    'title' => $title,
    'readable_id' => $readableId,
]);

$token = random_token();
$stmt = $pdo->prepare('
    INSERT INTO shares (document_id, token, recipient_email)
    VALUES (?, ?, ?)
');
$stmt->execute([$docId, $token, 'recipient@example.com']);
$shareId = (int) $pdo->lastInsertId();

audit_log('share_created', 'share', $shareId, [
    'document_id' => $docId,
    'recipient_email' => 'recipient@example.com',
]);

echo "Seeded db.sqlite.\n";
echo "Admin:        http://localhost:8000/admin.php\n";
echo "Sample share: http://localhost:8000/view.php?token={$token}\n";