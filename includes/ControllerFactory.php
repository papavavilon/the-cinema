<?php

// Навчальний приклад: Factory створює контролер лише з дозволеної таблиці маршрутів.
// Вимога DWP: показуємо застосування design pattern у справжньому запиті сайту.
class ControllerFactory
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // Поліморфізм: будь-який повернутий контролер має спільний метод handle().
    public function create(string $path, string $method): ControllerInterface
    {
        $routes = require ROOT_PATH . "/includes/routes.php";
        $actions = require ROOT_PATH . "/includes/actions.php";
        $staff = require ROOT_PATH . "/config/admin_routes.php";
        if ($method === "POST") {
            $class = $actions[$path] ?? $staff[$path] ?? null;
        } elseif ($method === "GET" || $method === "HEAD") {
            $class = $routes[$path] ?? $staff[$path] ?? null;
        } else {
            http_response_code(405);
            throw new RuntimeException("This request method is not supported.");
        }
        if (!$class) {
            http_response_code(isset($routes[$path]) || isset($actions[$path]) ? 405 : 404);
            throw new RuntimeException("Page or action not found.");
        }
        return new $class($this->db);
    }
}
