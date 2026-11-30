<?php

// Навчальний приклад: цей контролер успадковує підключення з BaseController.

// Обробляємо форму відновлення пароля.
class ForgotPasswordAction extends BaseController
{

    // Перевіряємо запит, готуємо дані та обираємо наступну сторінку.
    public function handle(string $path): void
    {
        $db = $this->db;
        $model = new ForgotPasswordModel($db);
        rate_limit("reset");
        $email = trim($_POST["email"] ?? "");
        if ($model->countUser([$email])->fetchColumn()) {
            $raw = bin2hex(random_bytes(32));
            $model->deletePasswordResets([$email]);
            $model->insertPasswordResets([$email, hash("sha256", $raw)]);
            outbox(
                $email,
                "thecinema · Reset your password",
                "Open this link within one hour: " .
                    (new MailService())->baseUrl() .
                    "/user/reset-password?token=" .
                    $raw
            );
        }
        flash(
            (new MailService())->enabled()
                ? "If the account exists, password reset instructions have been requested."
                : "If the account exists, a reset message is available in the local mailbox."
        );
        go("user/forgot-password");
    }
}
