<?php

declare(strict_types=1);

namespace App\Core;

use App\Exceptions\AppException;
use App\Exceptions\DatabaseException;
use App\Exceptions\NoActiveUserException;
use App\Repositories\UserRepository;
use Throwable;

/**
 * Kernel aplikasi: menyiapkan koneksi, container, router, dan view,
 * menjalankan controller, lalu menerjemahkan exception menjadi halaman error.
 */
final class App
{
    private View $view;

    public function __construct(private array $config, private Session $session)
    {
        $this->view = new View(BASE_PATH . '/views');
    }

    public function handle(Request $request): Response
    {
        Url::detectFrom($request);
        $this->shareCommonViewData();

        try {
            $db = Database::connect($this->config['db']);
            $container = new Container($db, $this->config);
            $this->shareUserData($container);

            $router = Router::fromArray(require BASE_PATH . '/config/routes.php');
            [$class, $action] = $router->resolve($request);

            /** @var Controller $controller */
            $controller = new $class($request, $this->session, $this->view, $container);
            return $controller->$action();
        } catch (NoActiveUserException $e) {
            $this->session->flash('info', $e->getMessage());
            return Response::redirect(Url::to('users/create'));
        } catch (DatabaseException $e) {
            $this->log($e);
            return $this->errorPage($e->getStatusCode(), $e->isConnectionError() ? 'Database belum terhubung' : 'Kesalahan database', $e);
        } catch (AppException $e) {
            if ($e->getStatusCode() >= 500) {
                $this->log($e);
            }
            return $this->errorPage($e->getStatusCode(), $this->titleFor($e->getStatusCode()), $e);
        } catch (Throwable $e) {
            $this->log($e);
            return $this->errorPage(500, 'Terjadi kesalahan', $e);
        }
    }

    private function shareCommonViewData(): void
    {
        $this->view->share('appName', $this->config['app']['name']);
        $this->view->share('csrfToken', $this->session->csrfToken());
        $this->view->share('flashes', $this->session->pullFlashes());
        $this->view->share('activeUser', null);
        $this->view->share('allUsers', []);
        $this->view->share('dbConnected', false);
    }

    private function shareUserData(Container $container): void
    {
        $this->view->share('dbConnected', true);
        $this->view->share('dbName', $container->database()->databaseName());

        /** @var UserRepository $users */
        $users = $container->get(UserRepository::class);
        $all = $users->all();
        $activeId = $this->session->activeUserId();
        $active = null;
        foreach ($all as $user) {
            if ($user->getId() === $activeId) {
                $active = $user;
            }
        }
        if ($active === null && $all !== []) {
            $active = $all[0];
            $this->session->setActiveUserId($active->getId());
        }
        $this->view->share('allUsers', $all);
        $this->view->share('activeUser', $active);
    }

    private function errorPage(int $status, string $title, Throwable $e): Response
    {
        $isUserFacing = $e instanceof AppException;
        $message = $isUserFacing ? $e->getMessage() : 'Terjadi kesalahan tak terduga. Silakan coba lagi.';
        $detail = $this->config['app']['debug']
            ? get_class($e) . ': ' . ($e->getPrevious()?->getMessage() ?? $e->getMessage()) . "\n" . $e->getFile() . ':' . $e->getLine()
            : null;

        try {
            $pageTitle = $title;
            $html = $this->view->render('errors/error', compact('status', 'title', 'message', 'detail', 'pageTitle'));
        } catch (Throwable) {
            $html = '<h1>' . View::escape($title) . '</h1><p>' . View::escape($message) . '</p>';
        }
        return Response::html($html, $status);
    }

    private function titleFor(int $status): string
    {
        return match ($status) {
            404 => 'Halaman tidak ditemukan',
            405 => 'Metode tidak diizinkan',
            409 => 'Aksi tidak dapat dilakukan',
            419 => 'Sesi kedaluwarsa',
            422 => 'Data belum valid',
            default => 'Terjadi kesalahan',
        };
    }

    private function log(Throwable $e): void
    {
        $line = sprintf(
            "[%s] %s: %s in %s:%d%s\n",
            date('Y-m-d H:i:s'),
            get_class($e),
            $e->getMessage(),
            $e->getFile(),
            $e->getLine(),
            $e->getPrevious() ? ' | caused by: ' . $e->getPrevious()->getMessage() : ''
        );
        $file = $this->config['app']['log_file'] ?? null;
        if ($file && is_dir(dirname($file)) && is_writable(dirname($file))) {
            @file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
        } else {
            error_log(trim($line));
        }
    }
}
