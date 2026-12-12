// проверка форм в браузере до отправки на сервер
// сервер всё равно проверяет данные ещё раз, это нужно только для удобства пользователя

/**
 * Возвращает текст ошибки для поля или пустую строку, если всё верно
 *
 * @param {HTMLInputElement} input Поле формы
 * @returns {string} Текст ошибки
 */
function getErrorMessage(input) {
    const value = input.value.trim();
    const validity = input.validity;

    if (validity.valueMissing || (input.required && value === '')) {
        return 'Это поле обязательно для заполнения';
    }
    if (validity.tooShort || (input.minLength > 0 && value.length < input.minLength)) {
        return 'Минимум ' + input.minLength + ' символов';
    }
    if (validity.tooLong) {
        return 'Максимум ' + input.maxLength + ' символов';
    }
    if (validity.typeMismatch && input.type === 'email') {
        return 'Введите корректный email, например name@mail.com';
    }
    if (validity.rangeUnderflow || validity.rangeOverflow || validity.badInput) {
        return 'Введите число от ' + input.min + ' до ' + input.max;
    }
    if (validity.patternMismatch) {
        return input.dataset.patternMessage || 'Неверный формат';
    }
    if (input.dataset.sameAs) {
        const other = input.form.elements[input.dataset.sameAs];
        if (other && other.value !== input.value) {
            return 'Пароли не совпадают';
        }
    }
    return '';
}

/**
 * Показывает ошибку под полем
 *
 * @param {HTMLElement} input Поле формы
 * @param {string} message Текст ошибки
 */
function showError(input, message) {
    const field = input.closest('.field');
    const errorBox = field ? field.querySelector('.field__error') : null;
    if (errorBox) {
        errorBox.textContent = message;
    }
    input.classList.toggle('invalid', message !== '');
}

/**
 * Проверяет все поля формы
 *
 * @param {HTMLFormElement} form Форма
 * @returns {boolean} true, если ошибок нет
 */
function validateForm(form) {
    let isValid = true;
    form.querySelectorAll('input, select, textarea').forEach(function (input) {
        if (input.type === 'hidden' || input.type === 'checkbox' || input.type === 'radio') {
            return;
        }
        const message = getErrorMessage(input);
        showError(input, message);
        if (message !== '') {
            isValid = false;
        }
    });
    return isValid;
}

document.querySelectorAll('form[data-validate]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
        if (!validateForm(form)) {
            event.preventDefault();
            const firstInvalid = form.querySelector('.invalid');
            if (firstInvalid) {
                firstInvalid.focus();
            }
        }
    });

    // ошибка пропадает сразу, как только пользователь исправил поле
    form.addEventListener('input', function (event) {
        if (event.target.classList.contains('invalid')) {
            showError(event.target, getErrorMessage(event.target));
        }
    });
});

// подтверждение перед удалением
document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
        if (!confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
});
