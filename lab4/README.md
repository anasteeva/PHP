# Лабораторная работа №4
## Массивы и Функции

### Цель работы

Освоить работу с массивами в PHP, применяя различные операции: создание, добавление, удаление, сортировка и поиск. Закрепить навыки работы с функциями, включая передачу аргументов, возвращаемые значения и анонимные функции

## Структура проекта

```text
lab4
├── task1
│   └── index.php
├── task2
│   ├── image
│   └── index.php
├── screenshots
└── README.md
```

### Скриншот структуры проекта

![Структура проекта](screenshots/1.jpg)

## Задание 1 Работа с массивами

### Шаг 1 Подготовка среды

Проверена версия PHP

```powershell
php -v
```

Создан файл `task1/index.php`, в начале которого включена строгая типизация

```php
<?php

declare(strict_types=1);
```

Строгая типизация запрещает PHP автоматически приводить типы аргументов. Например, если функция ждёт `int`, а передана строка `"5"`, будет ошибка

### Шаг 2 Создание массива транзакций

Создан массив `$transactions`. Каждая транзакция это ассоциативный массив с полями `id`, `date`, `amount`, `description`, `merchant`

```php
$transactions = [
    [
        "id" => 1,
        "date" => "2019-01-01",
        "amount" => 100.00,
        "description" => "Payment for groceries",
        "merchant" => "SuperMart",
    ],
    [
        "id" => 2,
        "date" => "2020-02-15",
        "amount" => 75.50,
        "description" => "Dinner with friends",
        "merchant" => "Local Restaurant",
    ],
];
```

### Шаг 3 Вывод списка транзакций

Транзакции выводятся в HTML-таблицу с помощью цикла `foreach`

```php
<?php foreach ($transactions as $transaction): ?>
    <tr>
        <td><?= $transaction["id"] ?></td>
        <td><?= $transaction["date"] ?></td>
        <td><?= $transaction["amount"] ?></td>
        <td><?= $transaction["description"] ?></td>
        <td><?= $transaction["merchant"] ?></td>
        <td><?= daysSinceTransaction($transaction["date"]) ?></td>
    </tr>
<?php endforeach; ?>
```

### Шаг 4 Реализация функций

#### calculateTotalAmount

Вычисляет общую сумму всех транзакций. Результат выводится в конце таблицы

```php
function calculateTotalAmount(array $transactions): float
{
    $total = 0.0;

    foreach ($transactions as $transaction) {
        $total += $transaction["amount"];
    }

    return $total;
}
```

#### findTransactionByDescription

Ищет транзакции по части описания. Функция `stripos` ищет подстроку без учёта регистра

```php
function findTransactionByDescription(string $descriptionPart): array
{
    global $transactions;

    $result = [];

    foreach ($transactions as $transaction) {
        if (stripos($transaction["description"], $descriptionPart) !== false) {
            $result[] = $transaction;
        }
    }

    return $result;
}
```

#### findTransactionById

Функция реализована двумя способами

Через обычный цикл `foreach`

```php
function findTransactionById(int $id): ?array
{
    global $transactions;

    foreach ($transactions as $transaction) {
        if ($transaction["id"] === $id) {
            return $transaction;
        }
    }

    return null;
}
```

Через `array_filter` с анонимной функцией. Так как в PHP нельзя объявить две функции с одинаковым именем, второй вариант называется `findTransactionByIdFilter`

```php
function findTransactionByIdFilter(int $id): ?array
{
    global $transactions;

    $found = array_filter($transactions, function ($transaction) use ($id) {
        return $transaction["id"] === $id;
    });

    return $found ? reset($found) : null;
}
```

`array_filter` оставляет только те элементы, для которых функция вернула `true`. Ключевое слово `use` передаёт переменную `$id` внутрь анонимной функции. `reset` возвращает первый элемент массива

#### daysSinceTransaction

Возвращает количество дней с момента транзакции. Для работы с датами используется класс `DateTime`, а метод `diff` находит разницу между датами

```php
function daysSinceTransaction(string $date): int
{
    $transactionDate = new DateTime($date);
    $today = new DateTime();

    return $transactionDate->diff($today)->days;
}
```

В таблицу добавлен столбец «Дней прошло»

#### addTransaction

Добавляет новую транзакцию. Массив `$transactions` доступен внутри функции через ключевое слово `global`

```php
function addTransaction(int $id, string $date, float $amount, string $description, string $merchant): void
{
    global $transactions;

    $transactions[] = [
        "id" => $id,
        "date" => $date,
        "amount" => $amount,
        "description" => $description,
        "merchant" => $merchant,
    ];
}
```

#### deleteTransaction

Удаляет транзакцию по `id` с помощью `unset`

```php
function deleteTransaction(int $id): void
{
    global $transactions;

    foreach ($transactions as $key => $transaction) {
        if ($transaction["id"] === $id) {
            unset($transactions[$key]);
        }
    }
}
```

Пример использования

```php
addTransaction(3, "2023-07-10", 250.00, "Payment for electronics", "TechStore");
addTransaction(4, "2025-11-03", 32.90, "Taxi ride", "CityTaxi");
deleteTransaction(4);
```

### Шаг 5 Сортировка транзакций

Для сортировки используется функция `usort`

Сортировка по дате. Функция `strtotime` переводит дату в число секунд, поэтому даты можно вычитать

```php
usort($transactions, function ($a, $b) {
    return strtotime($a["date"]) - strtotime($b["date"]);
});
```

Сортировка по сумме по убыванию. Оператор `<=>` возвращает `-1`, `0` или `1`. Чтобы получить убывание, `$a` и `$b` меняются местами

```php
usort($transactions, function ($a, $b) {
    return $b["amount"] <=> $a["amount"];
});
```

### Скриншот результата

![Таблица транзакций](screenshots/2.jpg)

## Задание 2 Работа с файловой системой

### Шаг 1 Папка с изображениями

Создана директория `task2/image`, в которую сохранены изображения с расширением `.jpg`

### Шаг 2 Веб-страница

Создан файл `task2/index.php` со страницей, которая состоит из хедера с меню, контента и футера

```html
<header>
    <nav>
        <a href="#">About</a> |
        <a href="#">News</a> |
        <a href="#">Contacts</a>
    </nav>
</header>

<main>
    ...
</main>

<footer>
    USM &copy; 2024
</footer>
```

### Шаг 3 Вывод галереи

Для получения списка файлов использована функция `scandir`. В цикле `for` пропускаются `.` (текущий каталог) и `..` (родительский каталог), а для остальных файлов выводится тег `<img>`

```php
<?php
$dir = 'image/';
$files = scandir($dir);

if ($files === false) {
    return;
}

for ($i = 0; $i < count($files); $i++) {
    if (($files[$i] != ".") && ($files[$i] != "..")) {
        $path = $dir . $files[$i]; ?>
        <img src="<?= $path ?>" alt="image">
    <?php
    }
}
?>
```

Галерея в три колонки сделана с помощью CSS Grid

```css
.gallery {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
}
```

### Запуск

Сервер запускается из папки `lab4`

```powershell
& "C:\Program Files\php\php.exe" -S localhost:8000
```

Задание 1 открывается по адресу `http://localhost:8000/task1/`, задание 2 по адресу `http://localhost:8000/task2/`

### Скриншот галереи

![Галерея](screenshots/3.jpg)

## Документация кода

Все функции задокументированы по стандарту PHPDoc: описание, параметры `@param` и возвращаемое значение `@return`

```php
/**
 * Вычисляет общую сумму всех транзакций
 *
 * @param array $transactions Массив транзакций
 * @return float Общая сумма транзакций
 */
```

## Контрольные вопросы

### 1 Что такое массивы в PHP

Массив в PHP это упорядоченная структура, которая хранит пары «ключ => значение»

Ключи могут быть целыми числами (индексированный массив) или строками (ассоциативный массив). Значения могут быть любого типа, в том числе другими массивами, поэтому можно создавать многомерные массивы, как массив транзакций в этой работе

### 2 Каким образом можно создать массив в PHP

С помощью короткого синтаксиса `[]`

```php
$numbers = [1, 2, 3];
```

С помощью функции `array()`

```php
$numbers = array(1, 2, 3);
```

Ассоциативный массив

```php
$user = ["name" => "Anna", "age" => 20];
```

Также можно добавлять элементы в пустой массив

```php
$list = [];
$list[] = "first";
```

### 3 Для чего используется цикл foreach

`foreach` используется для перебора всех элементов массива. Не нужно знать длину массива и работать с индексами

```php
foreach ($transactions as $transaction) {
    echo $transaction["description"];
}
```

Можно получать и ключ, и значение

```php
foreach ($transactions as $key => $transaction) {
    echo $key;
}
```

### Вывод

В ходе лабораторной работы была разработана система управления банковскими транзакциями на основе массивов PHP. Были реализованы создание массива ассоциативных массивов, добавление транзакций с помощью оператора `[]`, удаление с помощью `unset`, сортировка с помощью `usort`, а также поиск по описанию и по идентификатору. Поиск по идентификатору выполнен двумя способами: обычным циклом `foreach` и функцией `array_filter` с анонимной функцией

Также были закреплены навыки работы с функциями: передача аргументов со строгой типизацией, возвращаемые значения, использование глобальных переменных через `global` и анонимных функций. Для работы с датами использовался класс `DateTime`. Во втором задании с помощью функции `scandir` были получены файлы из директории и выведены на веб-страницу в виде галереи. Весь код задокументирован по стандарту PHPDoc
