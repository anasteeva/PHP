<?php

declare(strict_types=1);

/**
 * Массив банковских транзакций
 *
 * Каждая транзакция содержит поля:
 * id, date, amount, description, merchant
 *
 * @var array
 */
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

/**
 * Вычисляет общую сумму всех транзакций
 *
 * @param array $transactions Массив транзакций
 * @return float Общая сумма транзакций
 */
function calculateTotalAmount(array $transactions): float
{
    $total = 0.0;

    foreach ($transactions as $transaction) {
        $total += $transaction["amount"];
    }

    return $total;
}

/**
 * Ищет транзакции, в описании которых встречается указанная строка
 *
 * @param string $descriptionPart Часть описания для поиска
 * @return array Массив найденных транзакций
 */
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

/**
 * Ищет транзакцию по идентификатору с помощью цикла foreach
 *
 * @param int $id Идентификатор транзакции
 * @return array|null Найденная транзакция или null, если её нет
 */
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

/**
 * Ищет транзакцию по идентификатору с помощью функции array_filter
 *
 * @param int $id Идентификатор транзакции
 * @return array|null Найденная транзакция или null, если её нет
 */
function findTransactionByIdFilter(int $id): ?array
{
    global $transactions;

    $found = array_filter($transactions, function ($transaction) use ($id) {
        return $transaction["id"] === $id;
    });

    // array_filter сохраняет ключи, поэтому берём первый элемент через reset
    return $found ? reset($found) : null;
}

/**
 * Возвращает количество дней между датой транзакции и текущим днём
 *
 * @param string $date Дата транзакции в формате YYYY-MM-DD
 * @return int Количество прошедших дней
 */
function daysSinceTransaction(string $date): int
{
    $transactionDate = new DateTime($date);
    $today = new DateTime();

    return $transactionDate->diff($today)->days;
}

/**
 * Добавляет новую транзакцию в глобальный массив $transactions
 *
 * @param int $id Идентификатор транзакции
 * @param string $date Дата транзакции в формате YYYY-MM-DD
 * @param float $amount Сумма транзакции
 * @param string $description Описание назначения платежа
 * @param string $merchant Название организации, получившей платёж
 * @return void
 */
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

/**
 * Удаляет транзакцию по идентификатору из глобального массива $transactions
 *
 * @param int $id Идентификатор транзакции
 * @return void
 */
function deleteTransaction(int $id): void
{
    global $transactions;

    foreach ($transactions as $key => $transaction) {
        if ($transaction["id"] === $id) {
            unset($transactions[$key]);
        }
    }
}

// Добавление и удаление транзакций
addTransaction(3, "2023-07-10", 250.00, "Payment for electronics", "TechStore");
addTransaction(4, "2025-11-03", 32.90, "Taxi ride", "CityTaxi");
deleteTransaction(4);

// Сортировка по дате
usort($transactions, function ($a, $b) {
    return strtotime($a["date"]) - strtotime($b["date"]);
});

// Сортировка по сумме (по убыванию)
usort($transactions, function ($a, $b) {
    return $b["amount"] <=> $a["amount"];
});

?>
<table border='1'>
<thead>
    <tr>
        <th>ID</th>
        <th>Дата</th>
        <th>Сумма</th>
        <th>Описание</th>
        <th>Получатель</th>
        <th>Дней прошло</th>
    </tr>
</thead>

<tbody>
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
    <tr>
        <td colspan="2">Общая сумма</td>
        <td colspan="4"><?= calculateTotalAmount($transactions) ?></td>
    </tr>
</tbody>

</table>

<?php
// Проверка функций поиска
echo "<p>Поиск по описанию \"payment\":</p>";
foreach (findTransactionByDescription("payment") as $transaction) {
    echo $transaction["description"] . "<br>";
}

echo "<p>Поиск по ID 2 (foreach): " . findTransactionById(2)["description"] . "</p>";
echo "<p>Поиск по ID 1 (array_filter): " . findTransactionByIdFilter(1)["description"] . "</p>";
