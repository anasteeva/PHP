<?php

declare(strict_types=1);

/**
 * Класс описывает одну банковскую транзакцию
 */
class Transaction
{
    /**
     * Создаёт транзакцию
     *
     * @param int $id Уникальный идентификатор транзакции
     * @param string $date Дата транзакции в формате YYYY-MM-DD
     * @param float $amount Сумма транзакции
     * @param string $description Описание платежа
     * @param string $merchant Получатель платежа
     */
    public function __construct(
        private int $id,
        private string $date,
        private float $amount,
        private string $description,
        private string $merchant
    ) {
    }

    /**
     * Возвращает идентификатор транзакции
     *
     * @return int Идентификатор
     */
    public function getId(): int
    {
        return $this->id;
    }

    /**
     * Возвращает дату транзакции
     *
     * @return string Дата в формате YYYY-MM-DD
     */
    public function getDate(): string
    {
        return $this->date;
    }

    /**
     * Возвращает сумму транзакции
     *
     * @return float Сумма
     */
    public function getAmount(): float
    {
        return $this->amount;
    }

    /**
     * Возвращает описание платежа
     *
     * @return string Описание
     */
    public function getDescription(): string
    {
        return $this->description;
    }

    /**
     * Возвращает получателя платежа
     *
     * @return string Получатель
     */
    public function getMerchant(): string
    {
        return $this->merchant;
    }

    /**
     * Возвращает количество дней с момента транзакции до текущей даты
     *
     * @return int Количество дней
     */
    public function getDaysSinceTransaction(): int
    {
        $transactionDate = new DateTime($this->date);
        $today = new DateTime();

        return $transactionDate->diff($today)->days;
    }
}

/**
 * Интерфейс хранилища транзакций
 */
interface TransactionStorageInterface
{
    /**
     * Добавляет транзакцию в хранилище
     *
     * @param Transaction $transaction Транзакция
     * @return void
     */
    public function addTransaction(Transaction $transaction): void;

    /**
     * Удаляет транзакцию по идентификатору
     *
     * @param int $id Идентификатор транзакции
     * @return void
     */
    public function removeTransactionById(int $id): void;

    /**
     * Возвращает все транзакции
     *
     * @return Transaction[] Массив транзакций
     */
    public function getAllTransactions(): array;

    /**
     * Находит транзакцию по идентификатору
     *
     * @param int $id Идентификатор транзакции
     * @return Transaction|null Найденная транзакция или null
     */
    public function findById(int $id): ?Transaction;
}

/**
 * Класс хранит коллекцию транзакций и даёт доступ к ней через методы
 */
class TransactionRepository implements TransactionStorageInterface
{
    /**
     * Массив транзакций
     *
     * @var Transaction[]
     */
    private array $transactions = [];

    /**
     * Добавляет транзакцию в коллекцию
     *
     * @param Transaction $transaction Транзакция
     * @return void
     */
    public function addTransaction(Transaction $transaction): void
    {
        $this->transactions[] = $transaction;
    }

    /**
     * Удаляет транзакцию по идентификатору
     *
     * @param int $id Идентификатор транзакции
     * @return void
     */
    public function removeTransactionById(int $id): void
    {
        foreach ($this->transactions as $key => $transaction) {
            if ($transaction->getId() === $id) {
                unset($this->transactions[$key]);
            }
        }
    }

    /**
     * Возвращает все транзакции
     *
     * @return Transaction[] Массив транзакций
     */
    public function getAllTransactions(): array
    {
        return $this->transactions;
    }

    /**
     * Находит транзакцию по идентификатору
     *
     * @param int $id Идентификатор транзакции
     * @return Transaction|null Найденная транзакция или null
     */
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

/**
 * Класс выполняет вычисления и сортировку над транзакциями из хранилища
 */
class TransactionManager
{
    /**
     * @param TransactionStorageInterface $repository Хранилище транзакций
     */
    public function __construct(
        private TransactionStorageInterface $repository
    ) {
    }

    /**
     * Вычисляет общую сумму всех транзакций
     *
     * @return float Общая сумма
     */
    public function calculateTotalAmount(): float
    {
        $total = 0.0;

        foreach ($this->repository->getAllTransactions() as $transaction) {
            $total += $transaction->getAmount();
        }

        return $total;
    }

    /**
     * Вычисляет сумму транзакций за период (включая границы)
     *
     * @param string $startDate Начальная дата в формате YYYY-MM-DD
     * @param string $endDate Конечная дата в формате YYYY-MM-DD
     * @return float Сумма транзакций за период
     */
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

    /**
     * Считает количество транзакций по получателю
     *
     * @param string $merchant Название получателя
     * @return int Количество транзакций
     */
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

    /**
     * Сортирует транзакции по дате (от старых к новым)
     *
     * @return Transaction[] Отсортированный массив транзакций
     */
    public function sortTransactionsByDate(): array
    {
        $transactions = $this->repository->getAllTransactions();

        usort($transactions, function (Transaction $a, Transaction $b): int {
            return strtotime($a->getDate()) - strtotime($b->getDate());
        });

        return $transactions;
    }

    /**
     * Сортирует транзакции по сумме по убыванию
     *
     * @return Transaction[] Отсортированный массив транзакций
     */
    public function sortTransactionsByAmountDesc(): array
    {
        $transactions = $this->repository->getAllTransactions();

        usort($transactions, function (Transaction $a, Transaction $b): int {
            return $b->getAmount() <=> $a->getAmount();
        });

        return $transactions;
    }
}

/**
 * Класс выводит транзакции в виде HTML-таблицы
 */
final class TransactionTableRenderer
{
    /**
     * Формирует HTML-таблицу из массива транзакций
     *
     * @param Transaction[] $transactions Массив транзакций
     * @return string HTML-код таблицы
     */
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

    /**
     * Возвращает категорию получателя по его названию
     *
     * @param string $merchant Название получателя
     * @return string Категория получателя
     */
    private function getMerchantCategory(string $merchant): string
    {
        $categories = [
            "SuperMart" => "Продукты",
            "Local Restaurant" => "Рестораны",
            "TechStore" => "Электроника",
            "CityTaxi" => "Транспорт",
            "BookShop" => "Книги",
            "CoffeeHouse" => "Кафе",
            "FitClub" => "Спорт",
            "PharmaPlus" => "Аптека",
            "CinemaPark" => "Развлечения",
            "Orange" => "Связь",
        ];

        return $categories[$merchant] ?? "Другое";
    }
}

// Начальные данные
$repository = new TransactionRepository();

$repository->addTransaction(new Transaction(1, "2019-01-01", 100.00, "Payment for groceries", "SuperMart"));
$repository->addTransaction(new Transaction(2, "2020-02-15", 75.50, "Dinner with friends", "Local Restaurant"));
$repository->addTransaction(new Transaction(3, "2023-07-10", 250.00, "Payment for electronics", "TechStore"));
$repository->addTransaction(new Transaction(4, "2025-11-03", 32.90, "Taxi ride", "CityTaxi"));
$repository->addTransaction(new Transaction(5, "2026-10-01", 120.00, "Payment for books", "BookShop"));
$repository->addTransaction(new Transaction(6, "2026-10-20", 15.75, "Coffee and dessert", "CoffeeHouse"));
$repository->addTransaction(new Transaction(7, "2024-03-12", 60.00, "Gym membership", "FitClub"));
$repository->addTransaction(new Transaction(8, "2022-09-05", 18.40, "Medicine", "PharmaPlus"));
$repository->addTransaction(new Transaction(9, "2021-12-24", 40.00, "Movie tickets", "CinemaPark"));
$repository->addTransaction(new Transaction(10, "2026-05-18", 25.00, "Mobile top-up", "Orange"));

$manager = new TransactionManager($repository);
$renderer = new TransactionTableRenderer();

echo "<h2>Все транзакции</h2>";
echo $renderer->render($repository->getAllTransactions());

echo "<h2>Сортировка по дате</h2>";
echo $renderer->render($manager->sortTransactionsByDate());

echo "<h2>Сортировка по сумме (по убыванию)</h2>";
echo $renderer->render($manager->sortTransactionsByAmountDesc());

echo "<p>Общая сумма: " . $manager->calculateTotalAmount() . "</p>";
echo "<p>Сумма за 2026 год: " . $manager->calculateTotalAmountByDateRange("2026-01-01", "2026-12-31") . "</p>";
echo "<p>Транзакций у SuperMart: " . $manager->countTransactionsByMerchant("SuperMart") . "</p>";

// Поиск и удаление
echo "<p>Поиск по ID 3: " . $repository->findById(3)?->getDescription() . "</p>";

$repository->removeTransactionById(4);

echo "<h2>После удаления транзакции с ID 4</h2>";
echo $renderer->render($repository->getAllTransactions());
