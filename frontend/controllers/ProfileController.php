<?php

// Навчальний приклад: цей контролер успадковує підключення з BaseController.

// Готуємо дані сторінки та передаємо їх до шаблону.
class ProfileController extends BaseController
{

    // Перевіряємо запит, готуємо дані та обираємо наступну сторінку.
    public function handle(string $path): void
    {
        $db = $this->db;
        $model = new ProfileModel($db);
        if (empty($_SESSION["user_id"])) {
            go("user/login");
        }
        $user = $model->fetchUser([$_SESSION["user_id"]])->fetch();
        $bookings = $model->fetchBooking([$user["User_ID"]])->fetchAll();

        // Передаємо підготовлені дані до шаблону сторінки.
        page_head("My tickets");
        require ROOT_PATH . "/frontend/views/profile/content.php";
        page_foot();
    }
}
