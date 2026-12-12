<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Validator;
use App\Models\Book;
use App\Models\Genre;

/**
 * Каталог книг: поиск, просмотр, добавление, редактирование и удаление
 */
class BookController extends Controller
{
    /**
     * Каталог с формой поиска, доступен всем
     *
     * @return void
     */
    public function index(): void
    {
        $filters = $this->readSearchFilters($_GET);

        $this->render('books/index', [
            'title' => 'Каталог книг',
            'books' => (new Book())->search($filters),
            'genres' => (new Genre())->all(),
            'filters' => $filters,
        ]);
    }

    /**
     * Страница одной книги
     *
     * @return void
     */
    public function show(): void
    {
        $book = $this->findBookOrFail();
        $this->render('books/show', ['title' => $book['title'], 'book' => $book]);
    }

    /**
     * Книги текущего пользователя
     *
     * @return void
     */
    public function my(): void
    {
        Auth::requireLogin();

        $this->render('books/my', [
            'title' => 'Мои книги',
            'books' => (new Book())->byUser((int) Auth::user()['id']),
        ]);
    }

    /**
     * Форма добавления книги
     *
     * @return void
     */
    public function create(): void
    {
        Auth::requireLogin();
        $this->renderForm('Добавить книгу', '/books/create', [], []);
    }

    /**
     * Сохраняет новую книгу
     *
     * @return void
     */
    public function store(): void
    {
        Auth::requireLogin();
        $this->checkCsrf();

        [$data, $errors] = $this->validateBook($_POST);
        if ($errors !== []) {
            $this->renderForm('Добавить книгу', '/books/create', $_POST, $errors);
            return;
        }

        $id = (new Book())->create($data, (int) Auth::user()['id']);
        $this->flash('success', 'Книга добавлена');
        $this->redirect('/book?id=' . $id);
    }

    /**
     * Форма редактирования книги
     *
     * @return void
     */
    public function edit(): void
    {
        Auth::requireLogin();
        $book = $this->findBookOrFail();
        $this->checkOwner($book);

        $this->renderForm('Редактировать книгу', '/books/edit?id=' . $book['id'], $book, []);
    }

    /**
     * Сохраняет изменения книги
     *
     * @return void
     */
    public function update(): void
    {
        Auth::requireLogin();
        $this->checkCsrf();
        $book = $this->findBookOrFail();
        $this->checkOwner($book);

        [$data, $errors] = $this->validateBook($_POST);
        if ($errors !== []) {
            $this->renderForm('Редактировать книгу', '/books/edit?id=' . $book['id'], $_POST, $errors);
            return;
        }

        (new Book())->update((int) $book['id'], $data);
        $this->flash('success', 'Изменения сохранены');
        $this->redirect('/book?id=' . $book['id']);
    }

    /**
     * Удаляет книгу
     *
     * @return void
     */
    public function delete(): void
    {
        Auth::requireLogin();
        $this->checkCsrf();

        $book = (new Book())->find((int) ($_POST['id'] ?? 0));
        if ($book === null) {
            $this->abort(404, 'Книга не найдена');
        }
        $this->checkOwner($book);

        (new Book())->delete((int) $book['id']);
        $this->flash('success', 'Книга «' . $book['title'] . '» удалена');
        $this->redirect(Auth::isAdmin() ? '/admin/books' : '/books/my');
    }

    /**
     * Проверяет поля книги на сервере
     *
     * @param array $input Данные формы
     * @return array Массив из двух элементов: готовые данные для базы и ошибки
     */
    private function validateBook(array $input): array
    {
        $maxYear = (int) date('Y');

        $validator = new Validator($input);
        $validator
            ->required('title', 'Название')
            ->length('title', 'Название', 2, 150)
            ->required('author', 'Автор')
            ->length('author', 'Автор', 2, 100)
            ->pattern('author', '/^[\p{L}\s.\-]+$/u', 'Имя автора может содержать только буквы, пробелы, точки и дефисы')
            ->required('genre_id', 'Жанр')
            ->in('genre_id', 'Жанр', (new Genre())->allIds())
            ->required('year', 'Год издания')
            ->integerBetween('year', 'Год издания', 1450, $maxYear)
            ->required('format', 'Формат')
            ->in('format', 'Формат', array_keys(Book::FORMATS))
            ->required('description', 'Описание')
            ->length('description', 'Описание', 10, 1000);

        $data = [
            'title' => $validator->value('title'),
            'author' => $validator->value('author'),
            'genre_id' => (int) $validator->value('genre_id'),
            'year' => (int) $validator->value('year'),
            'format' => $validator->value('format'),
            'description' => $validator->value('description'),
            // у чекбокса нет значения, если он не отмечен
            'is_available' => isset($input['is_available']) ? 1 : 0,
        ];

        return [$data, $validator->errors()];
    }

    /**
     * Читает параметры поиска из адресной строки и приводит их к нужным типам
     *
     * @param array $query Обычно $_GET
     * @return array Фильтры для поиска
     */
    private function readSearchFilters(array $query): array
    {
        $toIntOrNull = function (string $key) use ($query): ?int {
            $value = filter_var($query[$key] ?? '', FILTER_VALIDATE_INT);
            return $value === false ? null : $value;
        };

        $format = (string) ($query['format'] ?? '');

        return [
            'query' => mb_substr(trim((string) ($query['query'] ?? '')), 0, 100),
            'genre_id' => $toIntOrNull('genre_id'),
            'format' => array_key_exists($format, Book::FORMATS) ? $format : '',
            'year_from' => $toIntOrNull('year_from'),
            'year_to' => $toIntOrNull('year_to'),
            'only_available' => isset($query['only_available']),
        ];
    }

    /**
     * Выводит форму книги, общая для добавления и редактирования
     *
     * @param string $title Заголовок страницы
     * @param string $action Адрес, куда отправится форма
     * @param array $old Значения полей
     * @param array $errors Ошибки проверки
     * @return void
     */
    private function renderForm(string $title, string $action, array $old, array $errors): void
    {
        if ($errors !== []) {
            http_response_code(422);
        }
        $this->render('books/form', [
            'title' => $title,
            'action' => $action,
            'old' => $old,
            'errors' => $errors,
            'genres' => (new Genre())->all(),
            'formats' => Book::FORMATS,
        ]);
    }

    /**
     * Находит книгу по id из адреса или показывает ошибку 404
     *
     * @return array Книга
     */
    private function findBookOrFail(): array
    {
        $book = (new Book())->find((int) ($_GET['id'] ?? 0));
        if ($book === null) {
            $this->abort(404, 'Книга не найдена');
        }
        return $book;
    }

    /**
     * Менять книгу может только её владелец или администратор
     *
     * @param array $book Книга
     * @return void
     */
    private function checkOwner(array $book): void
    {
        $user = Auth::user();
        if ((int) $book['user_id'] !== (int) $user['id'] && !Auth::isAdmin()) {
            $this->abort(403, 'Можно изменять только свои книги');
        }
    }
}
