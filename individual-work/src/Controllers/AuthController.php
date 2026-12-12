<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Mailer;
use App\Core\Validator;
use App\Models\PasswordReset;
use App\Models\User;

/**
 * Регистрация, вход, выход и восстановление пароля
 */
class AuthController extends Controller
{
    /**
     * Показывает форму регистрации
     *
     * @return void
     */
    public function registerForm(): void
    {
        $this->render('auth/register', [
            'title' => 'Регистрация',
            'errors' => [],
            'old' => [],
            'captcha' => $this->newCaptcha(),
        ]);
    }

    /**
     * Проверяет данные и создаёт новый аккаунт
     *
     * @return void
     */
    public function register(): void
    {
        $this->checkCsrf();

        $validator = self::validateAccount($_POST);
        if ((int) $validator->value('captcha') !== ($_SESSION['captcha_answer'] ?? null)) {
            $validator->addError('captcha', 'Неверный ответ на пример');
        }

        if (!$validator->passes()) {
            $this->render('auth/register', [
                'title' => 'Регистрация',
                'errors' => $validator->errors(),
                'old' => $_POST,
                'captcha' => $this->newCaptcha(),
            ]);
            return;
        }

        $userModel = new User();
        $userId = $userModel->create($validator->value('username'), $validator->value('email'), $validator->value('password'));
        unset($_SESSION['captcha_answer']);

        Auth::login(['id' => $userId]);
        $this->flash('success', 'Аккаунт создан, добро пожаловать!');
        $this->redirect('/books/my');
    }

    /**
     * Общая проверка полей аккаунта
     * Используется и при регистрации, и когда администратор создаёт нового админа
     *
     * @param array $input Данные формы
     * @return Validator Валидатор с результатом проверки
     */
    public static function validateAccount(array $input): Validator
    {
        $validator = new Validator($input);
        $validator
            ->required('username', 'Логин')
            ->length('username', 'Логин', 3, 30)
            ->pattern('username', '/^[a-zA-Z0-9_]+$/', 'Логин может содержать только латинские буквы, цифры и _')
            ->required('email', 'Email')
            ->email('email')
            ->required('password', 'Пароль')
            ->length('password', 'Пароль', 8, 72)
            ->pattern('password', '/^(?=.*[A-Za-z])(?=.*\d).+$/', 'Пароль должен содержать хотя бы одну букву и одну цифру')
            ->same('password_confirm', 'password', 'Пароли не совпадают');

        if ($validator->passes()) {
            $taken = (new User())->findTakenFields($validator->value('username'), $validator->value('email'));
            if (in_array('username', $taken, true)) {
                $validator->addError('username', 'Такой логин уже занят');
            }
            if (in_array('email', $taken, true)) {
                $validator->addError('email', 'Аккаунт с таким email уже существует');
            }
        }

        return $validator;
    }

    /**
     * Показывает форму входа
     *
     * @return void
     */
    public function loginForm(): void
    {
        $this->render('auth/login', ['title' => 'Вход', 'error' => null, 'old' => []]);
    }

    /**
     * Проверяет логин и пароль и входит в аккаунт
     *
     * @return void
     */
    public function login(): void
    {
        $this->checkCsrf();

        $login = trim((string) ($_POST['login'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        $user = $login !== '' ? (new User())->findByLogin($login) : null;

        // одинаковое сообщение, чтобы нельзя было узнать, какие логины существуют
        if ($user === null || !password_verify($password, $user['password_hash'])) {
            $this->render('auth/login', [
                'title' => 'Вход',
                'error' => 'Неверный логин или пароль',
                'old' => ['login' => $login],
            ]);
            return;
        }

        Auth::login($user);
        $this->flash('success', 'Вы вошли как ' . $user['username']);
        $this->redirect($user['role'] === 'admin' ? '/admin' : '/books/my');
    }

    /**
     * Выход из аккаунта
     *
     * @return void
     */
    public function logout(): void
    {
        $this->checkCsrf();
        Auth::logout();
        $this->redirect('/');
    }

    /**
     * Показывает форму, где нужно ввести email для восстановления пароля
     *
     * @return void
     */
    public function forgotForm(): void
    {
        $this->render('auth/forgot', ['title' => 'Восстановление пароля', 'error' => null]);
    }

    /**
     * Создаёт ссылку для сброса пароля и отправляет её на почту
     *
     * @return void
     */
    public function forgot(): void
    {
        $this->checkCsrf();

        $email = trim((string) ($_POST['email'] ?? ''));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->render('auth/forgot', ['title' => 'Восстановление пароля', 'error' => 'Введите корректный email']);
            return;
        }

        $user = (new User())->findByEmail($email);
        if ($user !== null) {
            $config = require __DIR__ . '/../../config/config.php';
            $token = (new PasswordReset())->createToken((int) $user['id'], $config['reset_token_lifetime']);
            $link = $config['app_url'] . '/reset-password?token=' . $token;

            Mailer::send(
                $user['email'],
                'Восстановление пароля',
                "Здравствуйте, {$user['username']}!\n"
                . "Чтобы задать новый пароль, перейдите по ссылке:\n{$link}\n"
                . "Ссылка действует {$config['reset_token_lifetime']} минут"
            );
        }

        // сообщение одинаковое, даже если email не найден
        $this->flash('success', 'Если такой email зарегистрирован, на него отправлена ссылка для сброса пароля (письмо в storage/mails.log)');
        $this->redirect('/login');
    }

    /**
     * Показывает форму нового пароля, если ссылка действительна
     *
     * @return void
     */
    public function resetForm(): void
    {
        $token = (string) ($_GET['token'] ?? '');
        if ((new PasswordReset())->findValid($token) === null) {
            $this->abort(400, 'Ссылка для сброса пароля недействительна или устарела');
        }

        $this->render('auth/reset', ['title' => 'Новый пароль', 'token' => $token, 'errors' => []]);
    }

    /**
     * Сохраняет новый пароль
     *
     * @return void
     */
    public function reset(): void
    {
        $this->checkCsrf();

        $token = (string) ($_POST['token'] ?? '');
        $resetModel = new PasswordReset();
        $reset = $resetModel->findValid($token);
        if ($reset === null) {
            $this->abort(400, 'Ссылка для сброса пароля недействительна или устарела');
        }

        $validator = new Validator($_POST);
        $validator
            ->required('password', 'Пароль')
            ->length('password', 'Пароль', 8, 72)
            ->pattern('password', '/^(?=.*[A-Za-z])(?=.*\d).+$/', 'Пароль должен содержать хотя бы одну букву и одну цифру')
            ->same('password_confirm', 'password', 'Пароли не совпадают');

        if (!$validator->passes()) {
            $this->render('auth/reset', ['title' => 'Новый пароль', 'token' => $token, 'errors' => $validator->errors()]);
            return;
        }

        (new User())->updatePassword((int) $reset['user_id'], $validator->value('password'));
        $resetModel->markUsed((int) $reset['id']);

        $this->flash('success', 'Пароль изменён, теперь можно войти');
        $this->redirect('/login');
    }

    /**
     * Создаёт простую капчу в виде примера на сложение
     *
     * @return string Текст примера, например 3 + 5
     */
    private function newCaptcha(): string
    {
        $a = random_int(1, 9);
        $b = random_int(1, 9);
        $_SESSION['captcha_answer'] = $a + $b;
        return "{$a} + {$b}";
    }
}
