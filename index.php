<?php
session_start();

// Database connection
$pdo = new PDO('sqlite:' . __DIR__ . '/data.sqlite');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$pdo->exec("
    CREATE TABLE IF NOT EXISTS posts (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        message TEXT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )
");

function e($value) {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

// Add new post
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($name === '') {
        $name = 'Anonymous';
    }

    if ($message !== '' && mb_strlen($name) <= 32 && mb_strlen($message) <= 256) {
        $stmt = $pdo->prepare(
            "INSERT INTO posts (name, message) VALUES (?, ?)"
        );
        $stmt->execute([$name, $message]);
    }

    header('Location: index.php');
    exit;
}

// Search post by ID
$search = filter_input(INPUT_GET, 'search', FILTER_VALIDATE_INT);
$random = isset($_GET['random']);

if ($search) {
    $stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ?");
    $stmt->execute([$search]);
    $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
} elseif ($random) {
    $posts = $pdo->query(
        "SELECT * FROM posts ORDER BY RANDOM() LIMIT 1"
    )->fetchAll(PDO::FETCH_ASSOC);
} else {
    $posts = $pdo->query(
        "SELECT * FROM posts ORDER BY id DESC LIMIT 10"
    )->fetchAll(PDO::FETCH_ASSOC);
}

$total = $pdo->query("SELECT COUNT(*) FROM posts")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ForeverPost</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <a href="index.php" class="logo">ForeverPost<span>.</span></a>

    <nav>
        <a href="index.php">Domů</a>
        <a href="?random=1">Náhodný příspěvek</a>
    </nav>
</header>

<main>

    <section class="hero">
        <p class="subtitle">YOUR MESSAGE. FOREVER.</p>

        <h1>Leave something<br><span>behind.</span></h1>

        <p class="description">
            Veřejné místo pro tvoje myšlenky, zprávy a vzkazy.
            Můžeš postovat co chceš, nic se nemaže.
        </p>

        <div class="stats">
            <div>
                <strong><?= $total ?></strong>
                <span>Příspěvků</span>
            </div>
            <div>
                <strong>∞</strong>
                <span>Vzpomínek</span>
            </div>
        </div>
    </section>

    <section class="form-section">
        <h2>Vytvořit příspěvek</h2>

        <form method="POST">
            <input
                type="text"
                name="name"
                placeholder="Tvoje jméno (nepovinné)"
                maxlength="32"
            >

            <textarea
                name="message"
                placeholder="Co chceš světu zanechat?"
                maxlength="256"
                required
            ></textarea>

            <div class="form-footer">
                <span>Max. 256 znaků</span>
                <button type="submit">Publikovat →</button>
            </div>
        </form>
    </section>

    <section class="posts-section">

        <div class="section-header">
            <h2>Poslední příspěvky</h2>

            <form method="GET" class="search">
                <input
                    type="number"
                    name="search"
                    placeholder="ID příspěvku"
                    min="1"
                >
                <button type="submit">Hledat</button>
            </form>
        </div>

        <?php if (count($posts) > 0): ?>

            <?php foreach ($posts as $post): ?>

                <article class="post">
                    <div class="post-header">
                        <strong><?= e($post['name']) ?></strong>
                        <a href="?search=<?= $post['id'] ?>">
                            #<?= $post['id'] ?>
                        </a>
                    </div>

                    <p><?= nl2br(e($post['message'])) ?></p>

                    <small>
                        <?= date('d.m.Y H:i', strtotime($post['created_at'])) ?>
                    </small>
                </article>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="empty">
                <h3>Žádné příspěvky</h3>
                <p>Zatím tu nikdo nic nezanechal.</p>
            </div>

        <?php endif; ?>

    </section>

</main>

<footer>
    FOREVERPOST © 2026
</footer>

</body>
</html>
