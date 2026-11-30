<?php

// Єдина точка входу. Приймаємо запит, перевіряємо форму й запускаємо потрібний контролер.
require __DIR__ . "/includes/bootstrap.php";
$path = trim($_GET["path"] ?? "", "/");
if ($path === "landing") {
    $path = "";
}
try {
    // Навчальний приклад: Front Controller приймає запит, Factory обирає обробник.
    $method = $_SERVER["REQUEST_METHOD"];
    if ($method === "POST") {
        check_csrf();
    }
    (new ControllerFactory($db))->create($path, $method)->handle($path);
} catch (Throwable $error) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    error_log((string) $error);
    if (http_response_code() < 400) {
        http_response_code(400);
    }
    $message =
        $error instanceof PDOException
            ? "The request could not be completed. Please check your details and try again."
            : $error->getMessage();
    page_head("Please try again");
    require ROOT_PATH . "/frontend/views/error.php";
    page_foot();
}
