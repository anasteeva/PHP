<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';

date_default_timezone_set('Europe/Chisinau');

/**
 * Список меток для книги
 */
const TAGS = [
    'favorite' => 'Любимое',
    'reread' => 'Перечитать',
    'recommend' => 'Советую друзьям',
];

/**
 * Поля для сортировки: ключ из URL => колонка в запросе
 */
const SORT_COLUMNS = [
    'title' => 'b.title',
    'author' => 'b.author',
    'genre' => 'g.name',
    'rating' => 'b.rating',
    'read_date' => 'b.read_date',
    'created_at' => 'b.created_at',
];

/**
 * Названия полей для сортировки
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
 * Общая часть запроса для выборки книг вместе с названием жанра
 */
const SELECT_BOOKS = 'SELECT b.*, g.name AS genre_name FROM books b JOIN genres g ON g.id = b.genre_id';

/**
 * Возвращает все жанры
 *
 * @return array Массив жанров
 */
function getAllGenres(): array
{
    $pdo = Database::getConnection();

    return $pdo->query('SELECT id, name FROM genres ORDER BY name')->fetchAll();
}

/**
 * Возвращает id всех жанров в виде строк (нужно для проверки формы)
 *
 * @return array Массив id
 */
function getGenreIds(): array
{
    $ids = [];

    foreach (getAllGenres() as $genre) {
        $ids[] = (string) $genre['id'];
    }

    return $ids;
}

/**
 * Приводит строку из базы к удобному виду: метки из строки превращаются в массив
 *
 * @param array $row Строка из базы
 * @return array Данные книги
 */
function prepareBook(array $row): array
{
    $row['tags'] = $row['tags'] === '' ? [] : explode(',', $row['tags']);

    $names = [];
    foreach ($row['tags'] as $tag) {
        $names[] = TAGS[$tag] ?? $tag;
    }
    $row['tags_text'] = implode(', ', $names);

    return $row;
}

/**
 * Добавляет новую книгу
 *
 * @param array $data Данные книги из формы
 * @return int id новой записи
 */
function createRecord(array $data): int
{
    $pdo = Database::getConnection();

    $sql = 'INSERT INTO books (title, author, genre_id, tags, rating, read_date, review, created_at)
            VALUES (:title, :author, :genre_id, :tags, :rating, :read_date, :review, :created_at)';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'title' => $data['title'],
        'author' => $data['author'],
        'genre_id' => $data['genre_id'],
        'tags' => implode(',', $data['tags']),
        'rating' => $data['rating'],
        'read_date' => $data['read_date'],
        'review' => $data['review'],
        'created_at' => date('Y-m-d H:i:s'),
    ]);

    return (int) $pdo->lastInsertId();
}

/**
 * Возвращает все книги с сортировкой
 *
 * @param string $sort Поле для сортировки
 * @param string $order Направление asc или desc
 * @return array Массив книг
 */
function getAllRecords(string $sort = 'created_at', string $order = 'desc'): array
{
    $pdo = Database::getConnection();

    // в ORDER BY нельзя подставить параметр, поэтому берём колонку только из белого списка
    $column = SORT_COLUMNS[$sort] ?? 'b.created_at';
    $direction = $order === 'asc' ? 'ASC' : 'DESC';

    $rows = $pdo->query(SELECT_BOOKS . " ORDER BY $column $direction, b.id DESC")->fetchAll();

    return array_map('prepareBook', $rows);
}

/**
 * Возвращает одну книгу по id
 *
 * @param int $id id книги
 * @return array|null Данные книги или null, если не найдена
 */
function getRecordById(int $id): ?array
{
    $pdo = Database::getConnection();

    $stmt = $pdo->prepare(SELECT_BOOKS . ' WHERE b.id = :id');
    $stmt->execute(['id' => $id]);

    $row = $stmt->fetch();

    if ($row === false) {
        return null;
    }

    return prepareBook($row);
}

/**
 * Обновляет книгу
 *
 * @param int $id id книги
 * @param array $data Новые данные книги
 * @return bool true, если запись обновлена
 */
function updateRecord(int $id, array $data): bool
{
    $pdo = Database::getConnection();

    $sql = 'UPDATE books
            SET title = :title, author = :author, genre_id = :genre_id, tags = :tags,
                rating = :rating, read_date = :read_date, review = :review, updated_at = :updated_at
            WHERE id = :id';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'title' => $data['title'],
        'author' => $data['author'],
        'genre_id' => $data['genre_id'],
        'tags' => implode(',', $data['tags']),
        'rating' => $data['rating'],
        'read_date' => $data['read_date'],
        'review' => $data['review'],
        'updated_at' => date('Y-m-d H:i:s'),
        'id' => $id,
    ]);

    return $stmt->rowCount() > 0;
}

/**
 * Удаляет книгу по id
 *
 * @param int $id id книги
 * @return bool true, если запись удалена
 */
function deleteRecord(int $id): bool
{
    $pdo = Database::getConnection();

    $stmt = $pdo->prepare('DELETE FROM books WHERE id = :id');
    $stmt->execute(['id' => $id]);

    return $stmt->rowCount() > 0;
}

/**
 * Ищет книги по названию, автору или отзыву
 *
 * @param string $query Строка поиска
 * @return array Найденные книги
 */
function searchRecords(string $query): array
{
    $pdo = Database::getConnection();

    $stmt = $pdo->prepare(SELECT_BOOKS . ' WHERE b.title LIKE :q1 OR b.author LIKE :q2 OR b.review LIKE :q3 ORDER BY b.created_at DESC');

    $like = '%' . $query . '%';
    $stmt->execute(['q1' => $like, 'q2' => $like, 'q3' => $like]);

    return array_map('prepareBook', $stmt->fetchAll());
}
