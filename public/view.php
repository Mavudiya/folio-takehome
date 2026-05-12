<?php

require __DIR__ . '/../lib/bootstrap.php';
require __DIR__ . '/../lib/layout.php';

$readableId = trim($_GET['id'] ?? '');

$stmt = db()->prepare('
    SELECT d.*, s.recipient_email
    FROM documents d
    LEFT JOIN shares s ON s.document_id = d.id
    WHERE d.readable_id = ?
    ORDER BY s.created_at DESC
    LIMIT 1
');
$stmt->execute([$readableId]);
$doc = $stmt->fetch();

if (!$doc) {
    http_response_code(404);
    render_header('Not found');
    ?>
    <div class="centered-message">
        <h1>Document not found</h1>
        <p>The document link you used is invalid or has been removed.</p>
    </div>
    <?php
    render_footer();
    exit;
}

if (!is_document_available($doc['publish_at'])) {
    render_header('Not yet available');
    ?>
    <div class="centered-message">
        <h1>This document is not yet available.</h1>
        <p>Please check back after <?= h($doc['publish_at']) ?>.</p>
    </div>
    <?php
    render_footer();
    exit;
}

render_header($doc['title']);
?>

<h1 class="page-title"><?= h($doc['title']) ?></h1>
<p class="meta">Document ID: <code><?= h($doc['readable_id']) ?></code></p>

<?php if (!empty($doc['recipient_email'])): ?>
    <p class="meta">Shared with <?= h($doc['recipient_email']) ?></p>
<?php endif ?>

<pre class="doc-body"><?= h($doc['body']) ?></pre>

<?php render_footer(); ?>