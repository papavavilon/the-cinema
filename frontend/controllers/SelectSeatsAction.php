<?php

// Навчальний приклад: цей контролер успадковує підключення з BaseController.

// Обробляємо форму вибору місць.
class SelectSeatsAction extends BaseController
{

    // Перевіряємо запит, готуємо дані та обираємо наступну сторінку.
    public function handle(string $path): void
    {
        $db = $this->db;

        $data = [
            "screening_id" => (int) ($_POST["screening_id"] ?? 0),
            "seats" => $_POST["seats"] ?? [],
            "tickets" => $_POST["tickets"] ?? []
        ];
        selection($data);
        $_SESSION["selection"] = $data;
        $_SESSION["booking_nonce"] = bin2hex(random_bytes(24));
        go("overview");
    }
}
