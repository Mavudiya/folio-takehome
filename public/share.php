<?php

require __DIR__ . '/../lib/bootstrap.php';
require __DIR__ . '/../lib/layout.php';

$staff = current_staff();
$error = null;
$created_token = null;

$search = trim($_GET['q'] ?? '');
$docId = (int) ($_GET['doc'] ?? 0);

if ($docId === 0) {
    if ($search !== '') {
        $stmt = db()->prepare('
            SELECT *
            FROM documents
            WHERE LOWER(title) LIKE LOWER(?)
               OR LOWER(readable_id) LIKE LOWER(?)
            ORDER BY created_at DESC
        ');
        $stmt->execute(['%' . $search . '%', '%' . $search . '%']);
        $docs = $stmt->fetchAll();
    } else {
        $docs = db()->query('
            SELECT *
            FROM documents
            ORDER BY created_at DESC
        ')->fetchAll();
    }

    render_header('Share documents', $staff);
    ?>

    <a href="/admin.php" class="back-link">← back to admin</a>

    <h1 class="page-title">Share by name</h1>
    <p class="page-subtitle">Search by document title or readable ID.</p>

    <section class="card">
        <form method="get">
            <div class="form-field">
                <label for="q">Search documents</label>
                <input type="text" id="q" name="q" value="<?= h($search) ?>" placeholder="Example: welcome">
            </div>
            <button type="submit" class="btn">Search</button>
        </form>
    </section>

    <section class="card">
        <h2 class="card-title">Documents</h2>
        <?php if (empty($docs)): ?>
            <p class="empty">No matching documents found.</p>
        <?php else: ?>
            <table class="data">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Readable ID</th>
                        <th>Title</th>
                        <th>Publish At</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($docs as $d): ?>
                        <tr>
                            <td class="id">#<?= (int) $d['id'] ?></td>
                            <td><code><?= h($d['readable_id']) ?></code></td>
                            <td><?= h($d['title']) ?></td>
                            <td><?= $d['publish_at'] ? h($d['publish_at']) : 'Immediate' ?></td>
                            <td><a href="/share.php?doc=<?= (int) $d['id'] ?>" class="btn-link">Create share →</a></td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        <?php endif ?>
    </section>

    <?php
    render_footer();
    exit;
}

$stmt = db()->prepare('SELECT * FROM documents WHERE id = ?');
$stmt->execute([$docId]);
$doc = $stmt->fetch();

if (!$doc) {
    http_response_code(404);
    render_header('Not found', $staff);
    ?>
    <div class="banner banner-error">Document not found.</div>
    <p><a href="/share.php" class="back-link">← back to share search</a></p>
    <?php
    render_footer();
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    if ($email === '') {
        $error = 'Recipient email is required.';
    } else {
        $token = random_token();
        $stmt = db()->prepare('
            INSERT INTO shares (document_id, token, recipient_email)
            VALUES (?, ?, ?)
        ');
        $stmt->execute([$doc['id'], $token, $email]);
        $shareId = (int) db()->lastInsertId();

        audit_log('share_created', 'share', $shareId, [
            'document_id' => $doc['id'],
            'readable_id' => $doc['readable_id'],
            'recipient_email' => $email,
        ]);

        $created_token = $token;
    }
}

render_header('Share · ' . $doc['title'], $staff);
?>

<a href="/share.php" class="back-link">← back to share search</a>

<h1 class="page-title">Share "<?= h($doc['title']) ?>"</h1>
<p class="page-subtitle">
    Document ID: <code><?= h($doc['readable_id']) ?></code>
</p>

<?php if ($error): ?>
    <div class="banner banner-error"><?= h($error) ?></div>
<?php endif ?>

<?php if ($created_token): ?>
    <div class="banner banner-success">
        Share link ready:
        <code>http://<?= h($_SERVER['HTTP_HOST']) ?>/view.php?id=<?= h($doc['readable_id']) ?></code>
    </div>
<?php endif ?>

<section class="card">
    <h2 class="card-title">Create share link</h2>
    <form method="post">
        <div class="form-field">
            <label for="email">Recipient email</label>
            <input type="email" id="email" name="email" required>
        </div>
        <button type="submit" class="btn">Generate link</button>
    </form>
</section>

<?php render_footer(); ?>