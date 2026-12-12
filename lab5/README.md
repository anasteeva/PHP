# Лабораторная работа №5
## Объектно-ориентированное программирование в PHP

### Цель работы

Освоить основы объектно-ориентированного программирования в PHP на практике. Научиться создавать собственные классы, использовать инкапсуляцию для защиты данных, разделять ответственность между классами, а также применять интерфейсы для построения гибкой архитектуры приложения

## Структура проекта

Все классы размещены в одном файле `index.php`

```text
lab5
├── index.php
├── screenshots
└── README.md
```

### Скриншот структуры проекта

![Структура проекта](screenshots/1.jpg)

## Задание 1 Включение строгой типизации

В начале файла включена строгая типизация

```php
<?php

declare(strict_types=1);
```

## Задание 2 Класс Transaction

Класс `Transaction` описывает одну банковскую транзакцию

Все свойства приватные (`private`) и задаются через конструктор. Используется сокращённая запись: свойства объявляются прямо в параметрах конструктора

```php
class Transaction
{
    public function __construct(
        private int $id,
        private string $date,
        private float $amount,
        private string $description,
        private string $merchant
    ) {
    }
```

Так как свойства приватные, получить их снаружи можно только через getter-методы

```php
    public function getId(): int
    {
        return $this->id;
    }

    public function getDate(): string
    {
        return $this->date;
    }

    public function getAmount(): float
    {
        return $this->amount;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getMerchant(): string
    {
        return $this->merchant;
    }
```

Метод `getDaysSinceTransaction` возвращает количество дней с момента транзакции. Для работы с датами используется класс `DateTime`

```php
    public function getDaysSinceTransaction(): int
    {
        $transactionDate = new DateTime($this->date);
        $today = new DateTime();

        return $transactionDate->diff($today)->days;
    }
}
```

## Задание 3 Класс TransactionRepository

Класс `TransactionRepository` отвечает только за хранение транзакций. Массив транзакций приватный, поэтому работать с ним можно только через методы класса

```php
class TransactionRepository implements TransactionStorageInterface
{
    private array $transactions = [];

    public function addTransaction(Transaction $transaction): void
    {
        $this->transactions[] = $transaction;
    }

    public function removeTransactionById(int $id): void
    {
        foreach ($this->transactions as $key => $transaction) {
            if ($transaction->getId() === $id) {
                unset($this->transactions[$key]);
            }
        }
    }

    public function getAllTransactions(): array
    {
        return $this->transactions;
    }

    public function findById(int $id): ?Transaction
    {
        foreach ($this->transactions as $transaction) {
            if ($transaction->getId() === $id) {
                return $transaction;
            }
        }

        return null;
    }
}
```

Тип `?Transaction` означает, что метод вернёт объект `Transaction` или `null`, если транзакция не найдена

## Задание 4 Класс TransactionManager

Класс `TransactionManager` выполняет вычисления и сортировку. Сам он транзакции не хранит, а получает их из репозитория, который передаётся через конструктор

```php
class TransactionManager
{
    public function __construct(
        private TransactionStorageInterface $repository
    ) {
    }
```

Общая сумма всех транзакций

```php
    public function calculateTotalAmount(): float
    {
        $total = 0.0;

        foreach ($this->repository->getAllTransactions() as $transaction) {
            $total += $transaction->getAmount();
        }

        return $total;
    }
```

Сумма транзакций за период. Даты сравниваются как объекты `DateTime`

```php
    public function calculateTotalAmountByDateRange(string $startDate, string $endDate): float
    {
        $total = 0.0;
        $start = new DateTime($startDate);
        $end = new DateTime($endDate);

        foreach ($this->repository->getAllTransactions() as $transaction) {
            $date = new DateTime($transaction->getDate());

            if ($date >= $start && $date <= $end) {
                $total += $transaction->getAmount();
            }
        }

        return $total;
    }
```

Количество транзакций по получателю

```php
    public function countTransactionsByMerchant(string $merchant): int
    {
        $count = 0;

        foreach ($this->repository->getAllTransactions() as $transaction) {
            if ($transaction->getMerchant() === $merchant) {
                $count++;
            }
        }

        return $count;
    }
```

Сортировка по дате и по сумме по убыванию выполняется функцией `usort`. Сортируется копия массива, поэтому данные в репозитории не меняются

```php
    public function sortTransactionsByDate(): array
    {
        $transactions = $this->repository->getAllTransactions();

        usort($transactions, function (Transaction $a, Transaction $b): int {
            return strtotime($a->getDate()) - strtotime($b->getDate());
        });

        return $transactions;
    }

    public function sortTransactionsByAmountDesc(): array
    {
        $transactions = $this->repository->getAllTransactions();

        usort($transactions, function (Transaction $a, Transaction $b): int {
            return $b->getAmount() <=> $a->getAmount();
        });

        return $transactions;
    }
}
```

## Задание 5 Класс TransactionTableRenderer

Класс `TransactionTableRenderer` отвечает только за вывод транзакций в HTML. Класс объявлен как `final`, то есть от него нельзя наследоваться

Метод `render` собирает HTML-таблицу в строку и возвращает её

```php
final class TransactionTableRenderer
{
    public function render(array $transactions): string
    {
        $html = "<table border='1'>";
        $html .= "<thead><tr>";
        $html .= "<th>ID</th>";
        $html .= "<th>Дата</th>";
        $html .= "<th>Сумма</th>";
        $html .= "<th>Описание</th>";
        $html .= "<th>Получатель</th>";
        $html .= "<th>Категория получателя</th>";
        $html .= "<th>Дней прошло</th>";
        $html .= "</tr></thead>";
        $html .= "<tbody>";

        foreach ($transactions as $transaction) {
            $html .= "<tr>";
            $html .= "<td>" . $transaction->getId() . "</td>";
            $html .= "<td>" . $transaction->getDate() . "</td>";
            $html .= "<td>" . $transaction->getAmount() . "</td>";
            $html .= "<td>" . $transaction->getDescription() . "</td>";
            $html .= "<td>" . $transaction->getMerchant() . "</td>";
            $html .= "<td>" . $this->getMerchantCategory($transaction->getMerchant()) . "</td>";
            $html .= "<td>" . $transaction->getDaysSinceTransaction() . "</td>";
            $html .= "</tr>";
        }

        $html .= "</tbody></table>";

        return $html;
    }
```

В таблице должен быть столбец «Категория получателя», но в классе `Transaction` по заданию такого свойства нет. Поэтому категория определяется по названию получателя в приватном методе `getMerchantCategory`

```php
    private function getMerchantCategory(string $merchant): string
    {
        $categories = [
            "SuperMart" => "Продукты",
            "Local Restaurant" => "Рестораны",
            "TechStore" => "Электроника",
            // ...
        ];

        return $categories[$merchant] ?? "Другое";
    }
}
```

Оператор `??` возвращает «Другое», если получателя нет в списке

## Задание 6 Начальные данные

Создано 10 объектов `Transaction` с разными датами, суммами, описаниями и получателями. Все они добавлены в репозиторий

```php
$repository = new TransactionRepository();

$repository->addTransaction(new Transaction(1, "2019-01-01", 100.00, "Payment for groceries", "SuperMart"));
$repository->addTransaction(new Transaction(2, "2020-02-15", 75.50, "Dinner with friends", "Local Restaurant"));
$repository->addTransaction(new Transaction(3, "2023-07-10", 250.00, "Payment for electronics", "TechStore"));
// ... всего 10 транзакций
```

В основном файле создаются объекты и вызывается метод `render()`, результат выводится через `echo`

```php
$manager = new TransactionManager($repository);
$renderer = new TransactionTableRenderer();

echo $renderer->render($repository->getAllTransactions());
echo $renderer->render($manager->sortTransactionsByDate());
echo $renderer->render($manager->sortTransactionsByAmountDesc());
```

### Скриншот всех транзакций

![Все транзакции](screenshots/2.jpg)

### Скриншот сортировки

![Сортировка транзакций](screenshots/3.jpg)

### Скриншот вычислений и удаления

![Вычисления и удаление](screenshots/4.jpg)

## Задание 7 Интерфейс TransactionStorageInterface

Создан интерфейс `TransactionStorageInterface`. Он описывает, какие методы должны быть у любого хранилища транзакций, но не содержит их реализации

```php
interface TransactionStorageInterface
{
    public function addTransaction(Transaction $transaction): void;

    public function removeTransactionById(int $id): void;

    public function getAllTransactions(): array;

    public function findById(int $id): ?Transaction;
}
```

`TransactionRepository` реализует интерфейс с помощью ключевого слова `implements`

```php
class TransactionRepository implements TransactionStorageInterface
```

Конструктор `TransactionManager` принимает интерфейс, а не конкретный класс

```php
public function __construct(
    private TransactionStorageInterface $repository
) {
}
```

## Запуск

Сервер запускается из папки `lab5`

```powershell
& "C:\Program Files\php\php.exe" -S localhost:8000
```

Страница открывается по адресу `http://localhost:8000`

## Документация кода

Все классы и методы задокументированы по стандарту PHPDoc: описание, параметры `@param` и возвращаемое значение `@return`

```php
/**
 * Вычисляет сумму транзакций за период (включая границы)
 *
 * @param string $startDate Начальная дата в формате YYYY-MM-DD
 * @param string $endDate Конечная дата в формате YYYY-MM-DD
 * @return float Сумма транзакций за период
 */
```

## Контрольные вопросы

### 1 Зачем нужна строгая типизация в PHP и как она помогает при разработке

По умолчанию PHP сам приводит типы. Например, если функция ждёт `int`, а передать строку `"5"`, PHP превратит её в число. Это может скрывать ошибки

С `declare(strict_types=1)` PHP выдаёт ошибку `TypeError`, если тип аргумента или возвращаемого значения не совпадает. Так ошибки находятся сразу, а код становится понятнее: по типам видно, что метод принимает и что возвращает

### 2 Что такое класс в объектно-ориентированном программировании и какие основные компоненты класса вы знаете

Класс это шаблон, по которому создаются объекты. Он описывает, какие данные есть у объекта и что объект умеет делать

Основные компоненты класса:

- свойства (данные объекта), например `$id`, `$amount`
- методы (действия), например `getAmount()`
- конструктор `__construct`, который вызывается при создании объекта
- модификаторы доступа `public`, `private`, `protected`
- константы класса

### 3 Объясните, что такое полиморфизм и как он может быть реализован в PHP

Полиморфизм это возможность работать с разными объектами одинаково, через общий интерфейс. Код вызывает один и тот же метод, а каждый класс выполняет его по-своему

В PHP полиморфизм реализуется через интерфейсы, абстрактные классы и наследование с переопределением методов

В этой работе `TransactionManager` вызывает `getAllTransactions()` у объекта типа `TransactionStorageInterface`. Это может быть `TransactionRepository` или любой другой класс, который реализует этот интерфейс, например хранилище в базе данных

### 4 Что такое интерфейс в PHP и как он отличается от абстрактного класса

Интерфейс это список методов, которые класс обязан реализовать. В интерфейсе нет кода методов и нет свойств

Отличия от абстрактного класса:

- абстрактный класс может содержать обычные методы с кодом и свойства, интерфейс содержит только объявления методов и константы
- класс может реализовать несколько интерфейсов (`implements`), но наследовать только один абстрактный класс (`extends`)
- интерфейс описывает, что класс умеет, а абстрактный класс даёт общую основу для похожих классов

### 5 Какие преимущества дает использование интерфейсов при проектировании архитектуры приложения? Объясните на примере данной лабораторной работы

Интерфейс уменьшает зависимость классов друг от друга

В этой работе `TransactionManager` зависит не от `TransactionRepository`, а от `TransactionStorageInterface`. Если понадобится хранить транзакции в базе данных или в файле, можно создать новый класс, например `DatabaseTransactionRepository implements TransactionStorageInterface`, и передать его в `TransactionManager`. Код `TransactionManager` при этом менять не нужно

Также интерфейс упрощает тестирование: вместо настоящего хранилища можно передать тестовый класс с заранее подготовленными данными

### Вывод

В ходе лабораторной работы было разработано приложение для управления банковскими транзакциями с использованием объектно-ориентированного подхода. Был создан класс `Transaction` с приватными свойствами, конструктором и getter-методами, что демонстрирует принцип инкапсуляции. Ответственность была разделена между классами: `TransactionRepository` хранит транзакции, `TransactionManager` выполняет вычисления и сортировку, а `TransactionTableRenderer` отвечает за вывод HTML-таблицы

Для гибкости архитектуры был создан интерфейс `TransactionStorageInterface`, который реализует `TransactionRepository`, а `TransactionManager` получает хранилище через конструктор по интерфейсу. Это позволяет заменить способ хранения данных без изменения бизнес-логики. Во всём коде использована строгая типизация, а классы и методы задокументированы по стандарту PHPDoc
