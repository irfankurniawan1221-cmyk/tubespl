<?php

declare(strict_types=1);

namespace App\Core;

use App\Exceptions\MethodNotAllowedException;
use App\Exceptions\NotFoundException;

/**
 * Memetakan (method, nama route) ke pasangan [Controller, action].
 */
final class Router
{
    /** @var array<string, array<string, array{0:class-string,1:string}>> */
    private array $routes = [];

    /** @param list<array{0:string,1:string,2:array{0:class-string,1:string}}> $definitions */
    public static function fromArray(array $definitions): self
    {
        $router = new self();
        foreach ($definitions as [$method, $name, $handler]) {
            $router->add($method, $name, $handler);
        }
        return $router;
    }

    public function add(string $method, string $name, array $handler): void
    {
        $this->routes[$name][strtoupper($method)] = $handler;
    }

    /** @return array{0:class-string,1:string} */
    public function resolve(Request $request): array
    {
        $name = $request->route();
        if (!isset($this->routes[$name])) {
            throw new NotFoundException('Halaman "' . $name . '" tidak ditemukan.');
        }
        $handler = $this->routes[$name][$request->method()] ?? null;
        if ($handler === null) {
            throw new MethodNotAllowedException();
        }
        return $handler;
    }

    public function has(string $name): bool
    {
        return isset($this->routes[$name]);
    }
}
