# Лабораторная работа №7
## Шаблонизация и работа с базой данных

### Цель работы

Освоить принципы шаблонизации в PHP с использованием как нативных PHP-шаблонов, так и готового шаблонизатора. Освоить работу с реляционными базами данных в PHP с использованием PDO. Разделить проект на слои логики и представления, перенести хранение данных из файла в базу данных и реализовать полный цикл операций CRUD

## Тема проекта

Продолжение проекта «Дневник чтения» из лабораторной работы №6. Данные теперь хранятся не в `data.json`, а в базе данных SQLite

## Шаг 1 Структура проекта

```text
lab7
├── css
│   └── style.css
├── database
│   └── books.sqlite         # создаётся после запуска миграций
├── migrations
│   ├── 001_create_genres.sql
│   ├── 002_create_books.sql
│   ├── 003_insert_genres.sql
│   └── 004_add_updated_at_to_books.sql
├── templates
│   ├── native
│   │   ├── layout.php
│   │   ├── list.php
│   │   ├── form.php
│   │   └── edit.php
│   └── twig
│       ├── layout.twig
│       ├── list.twig
│       ├── form.twig
│       └── edit.twig
├── src
│   ├── Database.php
│   ├── functions.php
│   ├── handler.php
│   ├── view.php
│   ├── csrf.php
│   ├── BookValidator.php
│   ├── ValidatorInterface.php
│   └── validators.php
├── vendor
├── composer.json
├── composer.lock
├── config.php
├── schema.sql
├── migrate.php
├── index.php
├── edit.php
├── start.bat
└── README.md
```

Проект разделён на два слоя

Логика:

- `index.php` и `edit.php` точки входа, принимают запрос, вызывают обработчики и передают переменные в шаблон
- `src/handler.php` обработка форм добавления, редактирования и удаления
- `src/functions.php` CRUD-функции, только здесь есть SQL-запросы
- `src/Database.php` подключение к базе
- `src/view.php` выбор шаблонизатора и вывод шаблона

Представление:

- `templates/native` нативные PHP-шаблоны
- `templates/twig` шаблоны Twig

В шаблонах нет SQL-запросов и обращений к `$_POST` и `$_GET`, они только выводят переданные переменные

### Скриншот структуры проекта

![Структура проекта](screenshots/1.png)

![Структура проекта](screenshots/1_2.png)

## Шаг 2 Создание базы данных

В базе две таблицы: `genres` (жанры) и `books` (книги). Связь один ко многим: у одного жанра может быть много книг, у книги один жанр. Связь сделана через внешний ключ `genre_id`

SQL для создания таблиц сохранён в `schema.sql`

```sql
CREATE TABLE IF NOT EXISTS genres (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS books (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    title TEXT NOT NULL,
    author TEXT NOT NULL,
    genre_id INTEGER NOT NULL,
    tags TEXT NOT NULL DEFAULT '',
    rating INTEGER NOT NULL CHECK (rating BETWEEN 1 AND 5),
    read_date TEXT NOT NULL,
    review TEXT NOT NULL,
    created_at TEXT NOT NULL,
    updated_at TEXT,
    FOREIGN KEY (genre_id) REFERENCES genres(id) ON DELETE RESTRICT
);
```

`ON DELETE RESTRICT` не даёт удалить жанр, если у него есть книги

Метки (чекбоксы) хранятся одной строкой через запятую, например `favorite,reread`

## Шаг 3 Подключение к базе данных

Параметры подключения вынесены в `config.php`

```php
return [
    'dsn' => 'sqlite:' . __DIR__ . '/database/books.sqlite',
    'username' => null,
    'password' => null,
];
```

Класс `Database` создаёт подключение через PDO один раз и потом возвращает его же

```php
class Database
{
    private static ?PDO $connection = null;

    public static function getConnection(): PDO
    {
        if (self::$connection === null) {
            $config = require __DIR__ . '/../config.php';

            self::$connection = new PDO($config['dsn'], $config['username'], $config['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);

            self::$connection->exec('PRAGMA foreign_keys = ON');
        }

        return self::$connection;
    }
}
```

- `ERRMODE_EXCEPTION` при ошибке SQL выбрасывается исключение
- `FETCH_ASSOC` строки возвращаются как ассоциативные массивы
- `PRAGMA foreign_keys = ON` в SQLite внешние ключи по умолчанию выключены, эта команда их включает

Чтобы перейти на MySQL, достаточно поменять `dsn`, логин и пароль в `config.php`

## Шаг 4 CRUD-операции

В `src/functions.php` сделаны функции:

- `createRecord($data)` добавление книги
- `getAllRecords($sort, $order)` все книги с сортировкой
- `getRecordById($id)` одна книга
- `updateRecord($id, $data)` обновление
- `deleteRecord($id)` удаление
- `searchRecords($query)` поиск по названию, автору и отзыву
- `getAllGenres()` список жанров для формы

Книги выбираются вместе с названием жанра через `JOIN`

```php
const SELECT_BOOKS = 'SELECT b.*, g.name AS genre_name FROM books b JOIN genres g ON g.id = b.genre_id';
```

Добавление книги

```php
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
```

Получение одной книги, если книги нет, `fetch()` вернёт `false`

```php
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
```

Удаление

```php
function deleteRecord(int $id): bool
{
    $pdo = Database::getConnection();

    $stmt = $pdo->prepare('DELETE FROM books WHERE id = :id');
    $stmt->execute(['id' => $id]);

    return $stmt->rowCount() > 0;
}
```

Поиск через `LIKE`

```php
function searchRecords(string $query): array
{
    $pdo = Database::getConnection();

    $stmt = $pdo->prepare(SELECT_BOOKS . ' WHERE b.title LIKE :q1 OR b.author LIKE :q2 OR b.review LIKE :q3 ORDER BY b.created_at DESC');

    $like = '%' . $query . '%';
    $stmt->execute(['q1' => $like, 'q2' => $like, 'q3' => $like]);

    return array_map('prepareBook', $stmt->fetchAll());
}
```

Все обращения к `data.json` из лабораторной №6 заменены вызовами этих функций

## Шаг 5 Нативные PHP-шаблоны

Функция `render()` из `src/view.php` получает имя шаблона и массив переменных. Через `extract` переменные становятся обычными переменными внутри шаблона. Шаблон страницы выводится в буфер, а потом вставляется в общий макет `layout.php`

```php
extract($vars);

ob_start();
require __DIR__ . '/../templates/native/' . $template . '.php';
$content = ob_get_clean();

require __DIR__ . '/../templates/native/layout.php';
```

В `index.php` только логика: обработка запроса, получение данных и вызов `render()`

```php
render('list', [
    'title' => 'Дневник чтения',
    'books' => $books,
    'genres' => getAllGenres(),
    'tags' => TAGS,
    'sortFields' => SORT_FIELDS,
    'sort' => $sort,
    'order' => $order,
    'search' => $search,
    'errors' => $errors,
    'old' => $old,
    'formAction' => url('index.php'),
    'formTitle' => 'Добавить книгу',
    'buttonText' => 'Добавить',
]);
```

В шаблонах все данные выводятся через `htmlspecialchars()`

```php
<td><?= htmlspecialchars($book['title']) ?></td>
<td><?= htmlspecialchars($book['author']) ?></td>
<td><?= htmlspecialchars($book['genre_name']) ?></td>
```

Рядом с каждой книгой есть кнопка «Редактировать», которая ведёт на `edit.php?id=X`, и кнопка «Удалить». Удаление сделано формой с методом `POST`, а не ссылкой

```php
<a href="edit.php?id=<?= (int) $book['id'] ?>&engine=native" class="button">Редактировать</a>

<form action="index.php?engine=native" method="POST"
      onsubmit="return confirm('Удалить книгу?')">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" value="<?= (int) $book['id'] ?>">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
    <button type="submit" class="delete">Удалить</button>
</form>
```

Форма вынесена в отдельный шаблон `form.php`, он подключается и на странице списка, и на странице редактирования

### Страница редактирования

`edit.php` загружает книгу из базы и подставляет её данные в форму. Если книги нет, возвращается ошибка 404

```php
$id = (int) ($_GET['id'] ?? 0);
$book = getRecordById($id);

if ($book === null) {
    http_response_code(404);
    echo 'Книга не найдена';
    exit;
}

$errors = [];
$old = $book;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = handleBookForm($_POST, $id);
    $old = $_POST;
}
```

Добавление и редактирование обрабатываются одной функцией `handleBookForm`, поэтому валидация одинаковая. Валидаторы взяты из лабораторной №6, только список жанров теперь берётся из базы. После сохранения выполняется редирект на `index.php`

```php
function handleBookForm(array $post, ?int $id = null): array
{
    checkCsrfToken($post);

    $validator = new BookValidator($post, getGenreIds());

    if (!$validator->validate()) {
        return $validator->getErrors();
    }

    if ($id === null) {
        createRecord($validator->getData());
    } else {
        updateRecord($id, $validator->getData());
    }

    redirect('index.php');
    return [];
}
```

### Скриншот списка (нативные шаблоны)

![Список книг, нативные шаблоны](screenshots/2.png)

### Скриншот редактирования

![Редактирование книги](screenshots/3.png)

### Скриншот ошибок валидации

![Ошибки валидации](screenshots/4.png)

## Шаг 6 Шаблонизатор Twig

Twig установлен через Composer

```powershell
composer require "twig/twig:^3.0"
```

Папка `vendor` добавлена в `.gitignore`, после клонирования нужно выполнить `composer install`

Подключение Twig в `src/view.php`

```php
function getTwig(): Environment
{
    $loader = new FilesystemLoader(__DIR__ . '/../templates/twig');
    $twig = new Environment($loader);

    $twig->addFilter(new TwigFilter('stars', 'stars'));

    return $twig;
}
```

Оба варианта шаблонов есть в проекте. Какой использовать, выбирается параметром `engine` в адресе: `index.php?engine=native` или `index.php?engine=twig`. Переключатель есть в шапке сайта

```php
if ($vars['engine'] === 'twig') {
    echo getTwig()->render($template . '.twig', $vars);
    return;
}
```

### Наследование шаблонов

`layout.twig` общий макет с блоками `title`, `content` и `footer`

```twig
<title>{% block title %}{{ title }}{% endblock %}</title>
...
<main class="wide">
    {% block content %}{% endblock %}
</main>

<footer>
    {% block footer %}USM &copy; 2026, шаблоны Twig{% endblock %}
</footer>
```

`list.twig` и `edit.twig` наследуют макет через `extends` и заполняют блок `content`, а форму подключают через `include`

```twig
{% extends 'layout.twig' %}

{% block content %}
    <h2>{{ formTitle }}</h2>

    {% include 'form.twig' %}

    <p><a href="index.php?engine=twig">Назад к списку</a></p>
{% endblock %}
```

В Twig не нужно вызывать `htmlspecialchars`, все переменные экранируются автоматически

```twig
{% for book in books %}
    <tr>
        <td>{{ book.id }}</td>
        <td>{{ book.title }}</td>
        <td>{{ book.author }}</td>
        <td>{{ book.genre_name }}</td>
        <td>{{ book.tags_text }}</td>
        <td class="stars">{{ book.rating|stars }}</td>
        <td>{{ book.read_date|date('d.m.Y') }}</td>
        <td>{{ book.review|nl2br }}</td>
        ...
    </tr>
{% else %}
    <tr>
        <td colspan="10">Книг не найдено</td>
    </tr>
{% endfor %}
```

### Скриншот списка (Twig)

![Список книг, Twig](screenshots/5.png)

### Скриншот редактирования (Twig)

![Редактирование книги, Twig](screenshots/6.png)

## Шаг 7 Безопасность

Все запросы с данными от пользователя выполняются через подготовленные выражения `prepare` и `execute`. Значения передаются отдельно от SQL, поэтому их нельзя выполнить как код

В `ORDER BY` нельзя подставить параметр, поэтому колонка для сортировки берётся только из белого списка

```php
const SORT_COLUMNS = [
    'title' => 'b.title',
    'author' => 'b.author',
    'genre' => 'g.name',
    'rating' => 'b.rating',
    'read_date' => 'b.read_date',
    'created_at' => 'b.created_at',
];

$column = SORT_COLUMNS[$sort] ?? 'b.created_at';
$direction = $order === 'asc' ? 'ASC' : 'DESC';
```

### CSRF-защита

Сделано дополнительное задание: формы добавления, редактирования и удаления защищены CSRF-токеном. Токен создаётся один раз и хранится в сессии

```php
function getCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}
```

В каждой форме есть скрытое поле с токеном. При отправке токен из формы сравнивается с токеном из сессии через `hash_equals`, если не совпадает, возвращается ошибка 403

```php
function checkCsrfToken(array $post): void
{
    $token = $post['csrf_token'] ?? '';

    if (!is_string($token) || !hash_equals(getCsrfToken(), $token)) {
        http_response_code(403);
        echo 'Ошибка: неверный CSRF токен';
        exit;
    }
}
```

## Шаг 8 Дополнительные задания

### Задание 1 Свой фильтр Twig

Сделан фильтр `stars`, который превращает оценку в звёздочки

```php
function stars(int $rating): string
{
    return str_repeat('★', $rating) . str_repeat('☆', 5 - $rating);
}

$twig->addFilter(new TwigFilter('stars', 'stars'));
```

Использование в шаблоне

```twig
<td class="stars">{{ book.rating|stars }}</td>
```

`{{ 4|stars }}` выводит `★★★★☆`. В нативных шаблонах вызывается та же функция `stars()`

### Задание 3 Миграции

Сделано своё простое решение для миграций. Каждая миграция это отдельный SQL-файл в папке `migrations`, номер в начале имени задаёт порядок

```text
001_create_genres.sql
002_create_books.sql
003_insert_genres.sql
004_add_updated_at_to_books.sql
```

Скрипт `migrate.php` создаёт таблицу `migrations`, в которую записывает уже применённые файлы. При запуске он применяет только новые миграции. Каждая миграция выполняется в транзакции, если в ней ошибка, изменения откатываются

```php
foreach ($files as $file) {
    $name = basename($file);

    if (in_array($name, $applied, true)) {
        continue;
    }

    $pdo->beginTransaction();

    try {
        $pdo->exec(file_get_contents($file));

        $stmt = $pdo->prepare('INSERT INTO migrations (name, applied_at) VALUES (:name, :applied_at)');
        $stmt->execute(['name' => $name, 'applied_at' => date('Y-m-d H:i:s')]);

        $pdo->commit();
        echo "Применена миграция $name" . PHP_EOL;
        $count++;
    } catch (PDOException $e) {
        $pdo->rollBack();
        echo "Ошибка в миграции $name: " . $e->getMessage() . PHP_EOL;
        exit(1);
    }
}
```

Например, поле `updated_at` добавлено отдельной миграцией `004`, без пересоздания таблицы

```sql
ALTER TABLE books ADD COLUMN updated_at TEXT;
```

### Скриншот миграций

![Запуск миграций](screenshots/7.png)

## Запуск

Нужны расширения `pdo_sqlite` и `mbstring`. Всё запускается через `start.bat`, он применяет миграции и запускает сервер

```powershell
composer install
.\start.bat
```

Или вручную из папки `lab7`

```powershell
php -d extension_dir="C:\Program Files\php\ext" -d extension=pdo_sqlite -d extension=mbstring migrate.php
php -d extension_dir="C:\Program Files\php\ext" -d extension=pdo_sqlite -d extension=mbstring -S localhost:8000
```

Нативные шаблоны: `http://localhost:8000/index.php?engine=native`

Twig: `http://localhost:8000/index.php?engine=twig`

## Документация кода

Все функции, классы и методы задокументированы по стандарту PHPDoc

```php
/**
 * Возвращает одну книгу по id
 *
 * @param int $id id книги
 * @return array|null Данные книги или null, если не найдена
 */
```

## Контрольные вопросы

### 1 Зачем разделять логику и представление в проекте? Какие проблемы могут возникнуть, если смешивать их в одном файле

Когда логика отдельно, а HTML отдельно, код проще читать и менять. Можно поменять дизайн страницы и не трогать SQL, или поменять запрос и не трогать HTML. Один и тот же шаблон можно использовать на разных страницах, как `form.php` в этой работе

Если всё смешано в одном файле, он становится большим и запутанным, одну и ту же разметку приходится копировать, легко забыть экранирование, а над файлом сложно работать вдвоём (программисту и верстальщику)

### 2 В чём отличие нативных PHP-шаблонов от шаблонизатора Twig? Какие преимущества и недостатки у каждого подхода

Нативные шаблоны это обычные PHP-файлы с HTML и вставками `<?= ?>`

- плюсы: ничего не нужно устанавливать, работают быстро, можно использовать любые функции PHP
- минусы: нужно самому вызывать `htmlspecialchars`, в шаблон легко добавить логику, нет удобного наследования

Twig это отдельный язык шаблонов, который компилируется в PHP

- плюсы: автоматическое экранирование, короткий синтаксис `{{ }}` и `{% %}`, наследование `extends` и блоки, фильтры, в шаблоне нельзя выполнить произвольный PHP-код
- минусы: нужно устанавливать через Composer, нужно учить новый синтаксис, немного медленнее при первом запуске

### 3 Что такое наследование шаблонов в Twig? Как работают {% extends %} и {% block %}

Наследование позволяет сделать один общий макет страницы и переиспользовать его

В родительском шаблоне (`layout.twig`) через `{% block имя %}{% endblock %}` отмечаются места, которые можно заменить. Дочерний шаблон пишет `{% extends 'layout.twig' %}` первой строкой и переопределяет нужные блоки. Twig берёт родительский шаблон и подставляет в него блоки из дочернего. Если блок не переопределён, остаётся содержимое по умолчанию из родителя, как блок `footer` в этой работе

### 4 Что такое PDO и чем он отличается от устаревших расширений mysqli_*

PDO (PHP Data Objects) это единый интерфейс для работы с разными базами данных: MySQL, PostgreSQL, SQLite и другими

Отличия:

- `mysqli` работает только с MySQL, а в PDO чтобы сменить базу достаточно поменять строку DSN
- в PDO есть именованные параметры `:name`
- PDO может выбрасывать исключения при ошибках
- у PDO удобный объектный интерфейс и разные режимы выборки (`FETCH_ASSOC`, `FETCH_OBJ` и т.д.)

Старое расширение `mysql_*` вообще удалено из PHP 7

### 5 Что такое подготовленные выражения и зачем они нужны? Как они защищают от SQL-инъекций

Подготовленное выражение это SQL-запрос с плейсхолдерами вместо значений

```php
$stmt = $pdo->prepare('DELETE FROM books WHERE id = :id');
$stmt->execute(['id' => $id]);
```

Сначала база разбирает сам запрос, а значения передаются отдельно. Поэтому значение всегда остаётся просто данными. Если пользователь введёт `1 OR 1=1`, это не станет частью SQL и не удалит все записи

Ещё подготовленный запрос можно выполнить несколько раз с разными данными

### 6 Что такое транзакция в базе данных? В каких ситуациях её стоит использовать

Транзакция это группа запросов, которые выполняются как одно целое: либо все, либо ни одного

```php
$pdo->beginTransaction();
// запросы
$pdo->commit();   // сохранить
$pdo->rollBack(); // отменить
```

Её используют, когда несколько изменений связаны между собой, например перевод денег (списать с одного счёта и зачислить на другой) или оформление заказа. В этой работе транзакции используются в миграциях: если миграция упала с ошибкой, изменения откатываются

### 7 Чем отличается fetch() от fetchAll() в PDO

`fetch()` возвращает одну следующую строку результата или `false`, если строк больше нет. Его используют, когда нужна одна запись, например в `getRecordById`

`fetchAll()` сразу возвращает массив всех строк. Его используют для списков, например в `getAllRecords`. Для очень больших результатов `fetchAll()` может занять много памяти

### Вывод

В ходе лабораторной работы проект «Дневник чтения» был переведён с файла `data.json` на базу данных SQLite с двумя таблицами `genres` и `books` и связью один ко многим

Для работы с базой использован PDO, сделаны все CRUD-операции и поиск, все запросы выполняются через подготовленные выражения

Проект разделён на логику и представление. Представление сделано двумя способами: нативными PHP-шаблонами и шаблонизатором Twig с наследованием шаблонов, переключаются они параметром в адресе

Дополнительно сделаны CSRF-защита форм, свой фильтр Twig `stars` и простые миграции для схемы базы данных
