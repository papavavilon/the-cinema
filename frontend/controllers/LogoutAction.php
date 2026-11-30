<?php

// Навчальний приклад: цей контролер успадковує підключення з BaseController.

// Обробляємо форму виходу.
class LogoutAction extends BaseController
{

    // Перевіряємо запит, готуємо дані та обираємо наступну сторінку.
    public function handle(string $path): void
    {
        $db = $this->db;

        unset($_SESSION["user_id"], $_SESSION["guest_user_id"]);
        session_regenerate_id(true);
        go();
    }
}
