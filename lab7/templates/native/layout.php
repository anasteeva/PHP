<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($title) ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<header>
    <h1>Дневник чтения</h1>
    <nav>
        <a href="index.php?engine=native">Все книги</a>
        <span class="engine">
            Шаблоны:
            <a href="index.php?engine=native" class="active">PHP</a> |
            <a href="index.php?engine=twig">Twig</a>
        </span>
    </nav>
</header>

<main class="wide">
    <?= $content ?>
</main>

<footer>
    USM &copy; 2026, нативные PHP-шаблоны
</footer>

</body>
</html>
