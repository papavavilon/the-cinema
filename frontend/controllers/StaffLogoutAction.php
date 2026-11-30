<?php

// Навчальний приклад: цей контролер успадковує підключення з BaseController.

// Обробляємо форму виходу адміністратора.
class StaffLogoutAction extends BaseController
{

    // Перевіряємо запит, готуємо дані та обираємо наступну сторінку.
    public function handle(string $path): void
    {
        $db = $this->db;

        unset($_SESSION["admin_id"]);
        go();
    }
}
