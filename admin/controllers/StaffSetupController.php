<?php

// Навчальний приклад: окремий контролер створює першого працівника лише локально.
class StaffSetupController extends BaseController
{
    public function handle(string $path): void
    {
        $db = $this->db;
        $model = new AdminModel($db);
        if (!local_request() || $model->countAdmin([])->fetchColumn()) {
            http_response_code(403);
            throw new RuntimeException(
                "Setup is available only on localhost before the first administrator is created."
            );
        }
        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $email = trim($_POST["email"] ?? "");
            $pass = $_POST["password"] ?? "";
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !password_ok($pass)) {
                throw new RuntimeException(
                    "Enter a valid email and a password of at least 10 characters."
                );
            }
            $model->insertAdmin([$email, password_hash($pass, PASSWORD_DEFAULT)]);
            $_SESSION["admin_id"] = $db->lastInsertId();
            session_regenerate_id(true);
            flash("Your staff account is ready.");
            go("admin/dashboard");
        }

        // Передаємо підготовлені дані до шаблону сторінки.
        page_head("Set up your cinema", true);
        require ROOT_PATH . "/admin/views/setup.php";
        page_foot();
        return;
    }
}
