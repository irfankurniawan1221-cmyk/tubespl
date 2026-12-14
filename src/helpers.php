<?php
/**
 * Fungsi bantu untuk template view. Logika aslinya berada di class (View, Url, Formatter);
 * fungsi-fungsi ini hanya mempersingkat penulisan di file template.
 */

declare(strict_types=1);

use App\Core\Url;
use App\Core\View;
use App\Support\Formatter;
use App\Support\Icon;

function e(mixed $value): string
{
    return View::escape($value);
}

function url(string $route = 'dashboard', array $params = []): string
{
    return Url::to($route, $params);
}

function asset(string $path): string
{
    return Url::asset($path);
}

function csrf_field(string $token): string
{
    return '<input type="hidden" name="_token" value="' . e($token) . '">';
}

function kcal(float|int|null $value): string
{
    return Formatter::kcal($value);
}

function signed_kcal(float|int|null $value): string
{
    return Formatter::signed($value);
}

function icon(string $name, string $class = 'icon'): string
{
    return Icon::svg($name, $class);
}

/** Pesan error untuk satu field (atau string kosong). */
function field_error(array $errors, string $key): string
{
    return isset($errors[$key]) ? '<p class="field-error" role="alert">' . e($errors[$key]) . '</p>' : '';
}

function has_error(array $errors, string $key): string
{
    return isset($errors[$key]) ? ' is-invalid' : '';
}
