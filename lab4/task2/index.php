<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Галерея</title>
    <style>
        body {
            font-family: "Courier New", monospace;
            max-width: 480px;
            margin: 20px auto;
        }

        nav {
            border: 1px solid #555;
            padding: 6px 10px;
        }

        .gallery {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
        }

        .gallery img {
            width: 100%;
            aspect-ratio: 1;
            object-fit: cover;
            border: 1px solid #999;
        }

        footer {
            text-align: center;
            margin-top: 12px;
        }
    </style>
</head>
<body>

<header>
    <nav>
        <a href="#">About</a> |
        <a href="#">News</a> |
        <a href="#">Contacts</a>
    </nav>
</header>

<main>
    <h3>библиотека</h3>
    <p>поделись с друзьями</p>

    <div class="gallery">
        <?php
        // Задаем путь к папке с изображениями
        $dir = 'image/';
        // Сканируем содержимое директории
        $files = scandir($dir);

        // Если нет ошибок при сканировании
        if ($files === false) {
            return;
        }

        for ($i = 0; $i < count($files); $i++) {
            // Пропускаем текущий каталог и родительский
            if (($files[$i] != ".") && ($files[$i] != "..")) {
                // Получаем путь к изображению
                $path = $dir . $files[$i]; ?>
                <img src="<?= $path ?>" alt="image">
            <?php
            }
        }
        ?>
    </div>
</main>

<footer>
    USM &copy; 2024
</footer>

</body>
</html>
