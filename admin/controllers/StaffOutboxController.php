<?php

// Навчальний приклад MVC: читаємо локальну копію листів для перегляду працівником.
class StaffOutboxController extends StaffController
{
    protected function respond(string $path): void
    {
        if ($_SERVER["REQUEST_METHOD"] !== "GET") {
            http_response_code(405);
            throw new RuntimeException("The mailbox is read-only.");
        }
        $letters = (new AdminModel($this->db))->fetchMailOutbox([])->fetchAll();
        $this->render($path, compact("letters"));
    }
}
