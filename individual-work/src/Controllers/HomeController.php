<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Book;
use App\Models\Genre;

/**
 * Главная страница, доступна всем без входа
 */
class HomeController extends Controller
{
    /**
     * Показывает новые книги, жанры и статистику из базы
     *
     * @return void
     */
    public function index(): void
    {
        $bookModel = new Book();

        $this->render('home', [
            'title' => 'Главная',
            'latestBooks' => $bookModel->latest(4),
            'genres' => (new Genre())->allWithBookCount(),
            'stats' => $bookModel->stats(),
        ]);
    }
}
