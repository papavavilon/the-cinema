<?php

// Навчальний приклад: спільний батьківський клас захищає кожен розділ адмінпанелі.
abstract class StaffController extends BaseController
{
    // Вимога DWP: перевірка сесії відбувається до читання або зміни даних.
    final public function handle(string $path): void
    {
        if (empty($_SESSION["admin_id"])) {
            go("admin/login");
        }
        $this->respond($path);
    }

    abstract protected function respond(string $path): void;

    // Навчальний приклад MVC: передаємо дані шаблону, не пишемо HTML у контролері.
    protected function render(string $path, array $data = []): void
    {
        $sections = require ROOT_PATH . "/config/admin_sections.php";
        $sec = null;
        $rows = $options = $editing = $messages = $letters = $bookings = $stats = [];
        $id = 0;
        $showform = false;
        extract($data, EXTR_OVERWRITE);
        page_head($sec["title"] ?? "Staff dashboard", true);
        require ROOT_PATH . "/admin/views/dashboard.php";
        page_foot();
    }
}
