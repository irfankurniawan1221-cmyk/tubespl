<?php

declare(strict_types=1);

namespace Tests;

use App\Core\App;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

/**
 * Feature test: mensimulasikan request HTTP lengkap (router -> controller -> view)
 * tanpa web server. Session disimpan di array sehingga bisa dipakai antar-request.
 */
abstract class FeatureTestCase extends DatabaseTestCase
{
    protected array $sessionStore = [];

    protected function get(string $route, array $query = []): Response
    {
        return $this->send('GET', $route, $query);
    }

    /** POST dengan token CSRF yang valid (kecuali $withToken = false). */
    protected function post(string $route, array $body = [], bool $withToken = true): Response
    {
        if ($withToken) {
            $body['_token'] = (new Session($this->sessionStore))->csrfToken();
        }
        return $this->send('POST', $route, [], $body);
    }

    protected function send(string $method, string $route, array $query = [], array $body = [], ?array $config = null): Response
    {
        $app = new App($config ?? TestEnvironment::config(), new Session($this->sessionStore));
        return $app->handle(new Request($method, ['r' => $route] + $query, $body, ['SCRIPT_NAME' => '/index.php']));
    }

    /** Mengikuti redirect satu kali (GET ke URL Location). */
    protected function follow(Response $response): Response
    {
        $this->assertTrue($response->isRedirect(), 'Response seharusnya redirect, status ' . $response->getStatus());
        $query = [];
        parse_str((string) parse_url((string) $response->getHeader('Location'), PHP_URL_QUERY), $query);
        $route = $query['r'] ?? 'dashboard';
        unset($query['r']);
        return $this->get($route, $query);
    }

    protected function assertRedirectTo(string $route, Response $response): void
    {
        $this->assertTrue($response->isRedirect(), 'Response seharusnya redirect, status ' . $response->getStatus());
        $location = (string) $response->getHeader('Location');
        $expected = $route === 'dashboard' ? '/index.php' : '/index.php?r=' . str_replace('/', '%2F', $route);
        $this->assertTrue(str_starts_with($location, $expected), "Redirect ke $location, diharapkan $expected");
    }
}
