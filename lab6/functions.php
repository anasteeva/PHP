<?php

declare(strict_types=1);

date_default_timezone_set('Europe/Chisinau');

/**
 * Путь к файлу с данными
 */
const DATA_FILE = __DIR__ . '/data.json';

/**
 * Список жанров (ключ сохраняется в файл, значение показывается пользователю)
 */
const GENRES = [
    'novel' => 'Роман',
    'fantasy' => 'Фэнтези',
    'detective' => 'Детектив',
    'classic' => 'Классика',
    'science' => 'Научпоп',
];

/**
 * Список меток для книги
 */
const TAGS = [
    'favorite' => 'Любимое',
    'reread' => 'Перечитать',
    'recommend' => 'Советую друзьям',
];

/**
 * Поля, по которым можно сортировать таблицу
 */
const SORT_FIELDS = [
    'title' => 'Название',
    'author' => 'Автор',
    'genre' => 'Жанр',
    'rating' => 'Оценка',
    'read_date' => 'Дата прочтения',
    'created_at' => 'Дата добавления',
];

/**
 * Экранирует строку для вывода в HTML
 *
 * @param string $value Строка
 * @return string Безопасная строка
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

/**
 * Читает все книги из файла data.json
 *
 * @return array Массив книг
 */
function loadBooks(): array
{
    if (!file_exists(DATA_FILE)) {
        return [];
    }

    $books = json_decode(file_get_contents(DATA_FILE), true);

    if (!is_array($books)) {
        return [];
    }

    return $books;
}

/**
 * Добавляет новую книгу в файл data.json
 *
 * @param array $book Данные книги
 * @return void
 */
function saveBook(array $book): void
{
    $books = loadBooks();

    $maxId = 0;
    foreach ($books as $item) {
        if ($item['id'] > $maxId) {
            $maxId = $item['id'];
        }
    }

    $books[] = ['id' => $maxId + 1] + $book;

    file_put_contents(DATA_FILE, json_encode($books, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

/**
 * Сортирует книги по выбранному полю
 *
 * @param array $books Массив книг
 * @param string $field Поле для сортировки
 * @param string $order Направление сортировки asc или desc
 * @return array Отсортированный массив книг
 */
function sortBooks(array $books, string $field, string $order): array
{
    usort($books, function (array $a, array $b) use ($field): int {
        if ($field === 'rating') {
            return $a['rating'] <=> $b['rating'];
        }

        if ($field === 'genre') {
            return strcmp(GENRES[$a['genre']] ?? '', GENRES[$b['genre']] ?? '');
        }

        return strcmp(mb_strtolower((string) $a[$field]), mb_strtolower((string) $b[$field]));
    });

    if ($order === 'desc') {
        $books = array_reverse($books);
    }

    return $books;
}

/**
 * Превращает массив ключей меток в строку с названиями
 *
 * @param array $tags Ключи меток
 * @return string Названия меток через запятую
 */
function tagsToString(array $tags): string
{
    $names = [];

    foreach ($tags as $tag) {
        $names[] = TAGS[$tag] ?? $tag;
    }

    return implode(', ', $names);
}
