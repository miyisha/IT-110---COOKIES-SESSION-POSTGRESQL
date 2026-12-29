<?php
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

if (!isset($_SESSION['visits'])) {
    $_SESSION['visits'] = 0;
}
$_SESSION['visits']++;

require_once __DIR__ . '/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $author = trim($_POST['author'] ?? '');
    $body = trim($_POST['body'] ?? '');
    $remember = isset($_POST['remember_name']);

    if ($author === '' || $body === '') {
        $error = 'Please enter both your name and a message.';
    } else {
        $stmt = $pdo->prepare('INSERT INTO messages (author, body) VALUES (:author, :body)');
        $stmt->execute([':author' => $author, ':body' => $body]);

        if ($remember) {
            setcookie('classwall_author', $author, [
                'expires' => time() + (86400 * 30),
                'path' => '/',
                'httponly' => false,
                'samesite' => 'Lax',
            ]);
            $_COOKIE['classwall_author'] = $author;
        } else {
            setcookie('classwall_author', '', [
                'expires' => time() - 3600,
                'path' => '/',
                'samesite' => 'Lax',
            ]);
            unset($_COOKIE['classwall_author']);
        }

        $redirect = 'index.php';
        if (!empty($_GET['search'])) {
            $redirect .= '?search=' . urlencode($_GET['search']);
        }
        header('Location: ' . $redirect);
        exit;
    }
}

$prefillAuthor = $_COOKIE['classwall_author'] ?? '';
$search = trim($_GET['search'] ?? '');

if ($search !== '') {
    $stmt = $pdo->prepare(
        'SELECT id, author, body, created_at FROM messages WHERE author ILIKE :search OR body ILIKE :search ORDER BY created_at DESC, id DESC'
    );
    $stmt->execute([':search' => '%' . $search . '%']);
} else {
    $stmt = $pdo->prepare('SELECT id, author, body, created_at FROM messages ORDER BY created_at DESC, id DESC');
    $stmt->execute();
}

$messages = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Class Wall</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 720px; margin: 2rem auto; padding: 0 1rem; }
        form { display: grid; gap: 0.75rem; margin-bottom: 1.5rem; }
        textarea { min-height: 90px; }
        .msg { border: 1px solid #ccc; border-radius: 6px; padding: 0.75rem 1rem; margin-bottom: 0.75rem; }
        .search-row { display: flex; gap: 0.5rem; margin-bottom: 1.5rem; }
    </style>
</head>
<body>
    <h1>Class Wall</h1>
    <p>You've visited <?php echo (int) $_SESSION['visits']; ?> times.</p>
    <?php if ($error !== ''): ?><p><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
    <form method="POST" action="index.php<?php echo $search !== '' ? '?search=' . urlencode($search) : ''; ?>">
        <label>Name <input type="text" name="author" value="<?php echo htmlspecialchars($prefillAuthor, ENT_QUOTES, 'UTF-8'); ?>" required></label>
        <label>Message <textarea name="body" required></textarea></label>
        <label><input type="checkbox" name="remember_name" <?php echo $prefillAuthor !== '' ? 'checked' : ''; ?>> Remember my name</label>
        <button type="submit">Post Message</button>
    </form>
    <form method="GET" action="index.php" class="search-row">
        <input type="text" name="search" placeholder="Search messages..." value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>">
        <button type="submit">Search</button>
        <?php if ($search !== ''): ?><a href="index.php">Clear</a><?php endif; ?>
    </form>
    <h2>Messages</h2>
    <?php foreach ($messages as $msg): ?>
        <div class="msg">
            <div><strong><?php echo htmlspecialchars($msg['author'], ENT_QUOTES, 'UTF-8'); ?></strong> &middot; <?php echo htmlspecialchars($msg['created_at'], ENT_QUOTES, 'UTF-8'); ?></div>
            <div><?php echo nl2br(htmlspecialchars($msg['body'], ENT_QUOTES, 'UTF-8')); ?></div>
        </div>
    <?php endforeach; ?>
</body>
</html>