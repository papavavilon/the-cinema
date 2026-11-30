<?php

// Навчальний приклад: окремо обробляємо відповіді на повідомлення.
class StaffMessagesController extends StaffController
{
    protected function respond(string $path): void
    {
        $db = $this->db;
        $model = new AdminModel($db);
        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $m = $model->fetchContactMessages([(int) ($_POST["id"] ?? 0)])->fetch();
            $reply = trim($_POST["reply"] ?? "");
            if (!$m || !$reply) {
                throw new RuntimeException("Write a reply first.");
            }
            $model->updateContactMessages([$reply, $m["Message_ID"]]);
            $sent = outbox($m["Email"], "thecinema · " . $m["Subject"], $reply);
            flash($sent ? "Reply sent and saved." : "Reply saved. Email delivery is not available yet.");
            go("admin/manage-messages");
        }
        $messages = $model->listMessages([])->fetchAll();
        $this->render($path, compact("messages"));
    }
}
