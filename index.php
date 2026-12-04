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

    if (
            $message !== '' &&
            mb_strlen($name) <= 32 &&
            mb_strlen($message) <= 256
    ) {
        $stmt = $pdo->prepare(
                "INSERT INTO posts (name, message) VALUES (?, ?)"
        );
        $stmt->execute([$name, $message]);
    }

    header('Location: index.php');
    exit;
}

// Find random post
$random = isset($_GET['random']);

if ($random) {
    $posts = $pdo->query(
            "SELECT * FROM posts ORDER BY RANDOM() LIMIT 1"
    )->fetchAll(PDO::FETCH_ASSOC);
}
// Search post by ID
elseif (isset($_GET['search'])) {
    $search = filter_input(INPUT_GET, 'search', FILTER_VALIDATE_INT);

    if ($search && $search > 0) {
        $stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ?");
        $stmt->execute([$search]);
        $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $posts = [];
    }
}
// Load latest posts
else {
    $posts = $pdo->query(
            "SELECT * FROM posts ORDER BY id DESC LIMIT 10"
    )->fetchAll(PDO::FETCH_ASSOC);
}

$total = $pdo->query("SELECT COUNT(*) FROM posts")->fetchColumn();

// Je to náhodný příspěvek nebo hledání? Pak po načtení odscrollujeme na výsledek.
$isResult = $random || isset($_GET['search']);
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
    <div class="header-content">
        <a href="index.php" class="logo">ForeverPost</a>

        <nav>
            <a href="index.php">Domů</a>
            <a href="?random=1">Náhodný příspěvek</a>
        </nav>
    </div>
</header>

<main>

    <section class="hero">
        <div class="hero-text">
            <h1>ForeverPost</h1>

            <p>
                Místo pro tvoje myšlenky, zprávy a vzkazy.
                Každý příspěvek dostane vlastní ID a zůstane uložený.
            </p>
        </div>

        <div class="stats">
            <div>
                <strong><?= $total ?></strong>
                <span>Celkem příspěvků</span>
            </div>
        </div>
    </section>

    <section class="form-section">
        <h2>Nový příspěvek</h2>

        <form method="POST">

            <input
                    type="text"
                    name="name"
                    placeholder="Tvoje jméno (nepovinné)"
                    aria-label="Jméno"
                    maxlength="32"
            >

            <textarea
                    name="message"
                    placeholder="Napiš svůj příspěvek..."
                    aria-label="Text příspěvku"
                    maxlength="256"
                    required
            ></textarea>

            <div class="form-footer">
                <span>Maximálně 256 znaků</span>
                <button type="submit">Publikovat</button>
            </div>

        </form>
    </section>

    <section class="posts-section" id="posts">

        <div class="section-header">

            <div>
                <h2>
                    <?php if ($random): ?>
                        Náhodný příspěvek
                    <?php elseif (isset($_GET['search'])): ?>
                        Výsledek hledání
                    <?php else: ?>
                        Poslední příspěvky
                    <?php endif; ?>
                </h2>

                <span class="post-count">
                    <?= count($posts) ?> zobrazených příspěvků
                </span>
            </div>

            <form method="GET" class="search">
                <input
                        type="number"
                        name="search"
                        placeholder="ID příspěvku"
                        aria-label="ID příspěvku"
                        min="1"
                        required
                >

                <button type="submit">Hledat</button>
            </form>

        </div>

        <?php if (count($posts) > 0): ?>

            <?php foreach ($posts as $post): ?>

                <article
                        class="post <?= $random ? 'random-post' : '' ?>"
                        <?= $isResult ? 'id="result-post"' : '' ?>
                >

                    <div class="post-header">
                        <strong><?= e($post['name']) ?></strong>

                        <a href="?search=<?= $post['id'] ?>">
                            #<?= $post['id'] ?>
                        </a>
                    </div>

                    <p><?= nl2br(e($post['message'])) ?></p>

                    <small>
                        <?= date(
                                'd.m.Y H:i',
                                strtotime($post['created_at'])
                        ) ?>
                    </small>

                </article>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="empty" <?= $isResult ? 'id="result-post"' : '' ?>>
                <h3>Žádný příspěvek nenalezen</h3>
                <p>Zkus vyhledat jiné ID nebo přidej nový příspěvek.</p>
            </div>

        <?php endif; ?>

        <?php if ($isResult): ?>
            <a href="index.php#posts" class="back-link">
                ← Zpět na poslední příspěvky
            </a>
        <?php endif; ?>

    </section>

</main>

<footer>
    <span>ForeverPost</span>
    <span>Jednoduché místo pro tvoje zprávy.</span>
</footer>

<?php if ($isResult): ?>
    <script>
        window.addEventListener('load', function () {
            var el = document.getElementById('posts');
            if (el) {
                el.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    </script>
<?php endif; ?>

</body>
</html>