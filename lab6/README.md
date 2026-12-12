# Лабораторная работа №6
## Обработка и валидация форм

### Цель работы

Освоить основные принципы работы с HTML-формами в PHP, включая отправку данных на сервер и их обработку, включая валидацию данных

## Тема проекта

Для проекта выбрана тема «Дневник чтения». В дневник можно записывать прочитанные книги, ставить им оценку и писать отзыв

## Структура проекта

```text
lab6
├── css
│   └── style.css
├── src
│   ├── ValidatorInterface.php
│   ├── validators.php
│   └── BookValidator.php
├── screenshots
├── data.json
├── functions.php
├── handler.php
├── index.php
├── list.php
├── start.bat
└── README.md
```

- `index.php` форма добавления книги
- `handler.php` обработка данных из формы
- `list.php` таблица со всеми книгами и сортировкой
- `functions.php` функции для работы с файлом `data.json` и сортировки
- `src` интерфейс валидатора и классы валидаторов

## Шаг 1 Модель данных

| Поле | Тип | Описание |
|------|-----|----------|
| `title` | string | название книги |
| `author` | string | автор |
| `genre` | enum (select) | жанр: роман, фэнтези, детектив, классика, научпоп |
| `tags` | enum (checkbox) | метки: любимое, перечитать, советую друзьям |
| `rating` | int (radio) | оценка от 1 до 5 |
| `read_date` | date | дата прочтения |
| `review` | text | отзыв о книге |
| `created_at` | datetime | дата добавления записи, заполняется автоматически |

Жанры и метки хранятся в константах, в файл сохраняется ключ, а пользователю показывается название

```php
const GENRES = [
    'novel' => 'Роман',
    'fantasy' => 'Фэнтези',
    'detective' => 'Детектив',
    'classic' => 'Классика',
    'science' => 'Научпоп',
];

const TAGS = [
    'favorite' => 'Любимое',
    'reread' => 'Перечитать',
    'recommend' => 'Советую друзьям',
];
```

## Шаг 2 HTML-форма

Форма находится в `index.php` и отправляет данные методом `POST`

```html
<form action="index.php" method="POST">
```

Для валидации на стороне клиента используются атрибуты `required`, `minlength`, `maxlength` и `max` у даты

```html
<input type="text" id="title" name="title" required minlength="2" maxlength="100"
       value="<?= e($old['title'] ?? '') ?>">
```

Метки выводятся как чекбоксы, у имени стоят скобки `tags[]`, поэтому в PHP приходит массив

```php
<?php foreach (TAGS as $key => $name): ?>
    <label class="inline">
        <input type="checkbox" name="tags[]" value="<?= e($key) ?>"
            <?= in_array($key, $oldTags, true) ? 'checked' : '' ?>>
        <?= e($name) ?>
    </label>
<?php endforeach; ?>
```

Если в форме есть ошибки, введённые значения не пропадают, а подставляются обратно из `$old`

### Скриншот формы

![Форма добавления книги](screenshots/1.png)

## Шаг 3 Обработка данных на сервере

Файл `handler.php` подключается в начале `index.php`. Если запрос пришёл методом `POST`, данные проверяются и сохраняются

```php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $validator = new BookValidator($_POST);

    if ($validator->validate()) {
        $book = $validator->getData();
        $book['created_at'] = date('Y-m-d H:i:s');

        saveBook($book);

        header('Location: index.php?success=1');
        exit;
    }

    $errors = $validator->getErrors();
    $old = $_POST;
}
```

После сохранения выполняется редирект, чтобы при обновлении страницы форма не отправилась ещё раз. На странице показывается сообщение «Книга успешно добавлена»

На сервере проверяется:

- название и автор обязательны, длина от 2 до 100 символов
- жанр выбран из списка
- метки только из списка
- оценка целое число от 1 до 5
- дата в формате `YYYY-MM-DD` и не в будущем
- отзыв от 10 до 1000 символов

Данные сохраняются в файл `data.json` в формате JSON

```php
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
```

Флаг `JSON_PRETTY_PRINT` делает файл читаемым, а `JSON_UNESCAPED_UNICODE` сохраняет русские буквы как есть

```json
{
    "id": 1,
    "title": "Мастер и Маргарита",
    "author": "Михаил Булгаков",
    "genre": "classic",
    "tags": ["favorite", "reread"],
    "rating": 5,
    "read_date": "2026-03-14",
    "review": "Перечитывала уже третий раз, каждый раз замечаю что-то новое",
    "created_at": "2026-12-12 18:12:59"
}
```

### Скриншот ошибок валидации

![Ошибки валидации](screenshots/2.png)

## Шаг 4 Вывод данных

В `list.php` книги читаются из файла и выводятся в таблицу. Все данные выводятся через функцию `e()`, которая вызывает `htmlspecialchars`, это защищает от XSS

```php
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
```

Сортировка выбирается в форме методом `GET`, поле и направление передаются в URL, например `list.php?sort=rating&order=desc`. Поле проверяется по списку `SORT_FIELDS`, чтобы нельзя было передать что-то лишнее

```php
$sort = $_GET['sort'] ?? 'created_at';
$order = $_GET['order'] ?? 'desc';

if (!array_key_exists($sort, SORT_FIELDS)) {
    $sort = 'created_at';
}

if ($order !== 'asc' && $order !== 'desc') {
    $order = 'desc';
}

$books = sortBooks(loadBooks(), $sort, $order);
```

Сама сортировка сделана через `usort`

```php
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
```

### Скриншот таблицы

![Таблица книг](screenshots/3.png)

## Шаг 5 Дополнительное задание Интерфейс для валидаторов

Выполнено задание 1. В примере из лекции все правила проверяются внутри одного класса `Validator` через `match`. Я сделала общий интерфейс `ValidatorInterface`, и каждое правило стало отдельным классом

```php
interface ValidatorInterface
{
    public function validate(mixed $value): ?string;
}
```

Метод возвращает текст ошибки или `null`, если ошибки нет

Классы валидаторов в файле `src/validators.php`:

- `RequiredValidator` поле обязательно
- `LengthValidator` длина строки от min до max
- `DateValidator` правильная дата, не в будущем
- `InListValidator` значение из списка, работает и для select, и для массива чекбоксов
- `RangeValidator` целое число в диапазоне

Пример валидатора

```php
class LengthValidator implements ValidatorInterface
{
    public function __construct(
        private int $min,
        private int $max
    ) {
    }

    public function validate(mixed $value): ?string
    {
        $length = mb_strlen((string) $value);

        if ($length < $this->min || $length > $this->max) {
            return "Длина должна быть от {$this->min} до {$this->max} символов";
        }

        return null;
    }
}
```

В `BookValidator` для каждого поля задаётся список валидаторов

```php
$this->rules = [
    'title' => [new RequiredValidator(), new LengthValidator(2, 100)],
    'author' => [new RequiredValidator(), new LengthValidator(2, 100)],
    'genre' => [new RequiredValidator(), new InListValidator(array_keys(GENRES))],
    'tags' => [new InListValidator(array_keys(TAGS))],
    'rating' => [new RequiredValidator(), new RangeValidator(1, 5)],
    'read_date' => [new RequiredValidator(), new DateValidator()],
    'review' => [new RequiredValidator(), new LengthValidator(10, 1000)],
];
```

Метод `validate()` проходит по всем полям и вызывает у каждого валидатора один и тот же метод `validate()`. Ему не важно, какой это класс, главное что он реализует интерфейс

```php
public function validate(): bool
{
    $this->errors = [];

    foreach ($this->rules as $field => $validators) {
        foreach ($validators as $validator) {
            $error = $validator->validate($this->data[$field]);

            if ($error !== null) {
                $this->errors[$field] = $error;
                break;
            }
        }
    }

    return count($this->errors) === 0;
}
```

Чтобы добавить новое правило, достаточно создать новый класс с `implements ValidatorInterface`, код `BookValidator` менять не нужно

## Запуск

Для функций `mb_strlen` и `mb_strtolower` нужно расширение `mbstring`, поэтому сервер запускается через `start.bat`

```powershell
.\start.bat
```

Или вручную из папки `lab6`

```powershell
php -d extension_dir="C:\Program Files\php\ext" -d extension=mbstring -S localhost:8000
```

Форма открывается по адресу `http://localhost:8000`, таблица по адресу `http://localhost:8000/list.php`

## Документация кода

Все функции, классы и методы задокументированы по стандарту PHPDoc

```php
/**
 * Сортирует книги по выбранному полю
 *
 * @param array $books Массив книг
 * @param string $field Поле для сортировки
 * @param string $order Направление сортировки asc или desc
 * @return array Отсортированный массив книг
 */
```

## Контрольные вопросы

### 1 Какие существуют методы отправки данных из формы на сервер? Какие методы поддерживает HTML-форма

В HTTP есть методы `GET`, `POST`, `PUT`, `PATCH`, `DELETE` и другие, но HTML-форма поддерживает только `GET` и `POST` (атрибут `method`)

`GET` передаёт данные в адресной строке, например `list.php?sort=rating&order=desc`. Его используют для поиска, фильтров и сортировки, когда данные на сервере не меняются. Такую ссылку можно сохранить в закладки

`POST` передаёт данные в теле запроса, в адресе их не видно. Его используют, когда данные нужно сохранить или изменить, как в форме добавления книги

Если `method` не указан, форма отправляется методом `GET`

### 2 Какие глобальные переменные используются для доступа к данным формы в PHP

- `$_GET` данные из адресной строки
- `$_POST` данные из тела POST-запроса
- `$_REQUEST` данные из `$_GET`, `$_POST` и `$_COOKIE` вместе, использовать его не рекомендуется
- `$_FILES` загруженные файлы
- `$_SERVER` информация о запросе, например `$_SERVER['REQUEST_METHOD']`

### 3 Как обеспечить безопасность при обработке данных из формы (например, защититься от XSS)

- проверять все данные на сервере, клиентской валидации недостаточно, её легко обойти
- при выводе в HTML экранировать данные через `htmlspecialchars`, тогда `<script>` выведется как текст и не выполнится
- проверять значения из списков (жанр, метки, поле сортировки) по белому списку
- использовать `trim` для удаления лишних пробелов
- после успешной отправки делать редирект, чтобы форма не отправлялась повторно
- для защиты от подделки запросов можно добавить CSRF-токен

### Вывод

В ходе лабораторной работы был сделан дневник чтения с формой добавления книг

Форма отправляет данные методом `POST`, на клиенте есть проверка через атрибуты `required`, `minlength`, `maxlength`, а на сервере все поля проверяются ещё раз

Данные сохраняются в файл `data.json` и выводятся в таблицу с сортировкой по разным полям, при выводе используется `htmlspecialchars`

Для дополнительного задания был добавлен интерфейс `ValidatorInterface`, каждое правило проверки вынесено в отдельный класс, это делает валидацию расширяемой
