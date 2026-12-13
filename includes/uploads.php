<?php

// Навчальний приклад: перевіряємо HTTP-завантаження та передаємо картинку класу з лекцій.
function upload_image(string $field, string $folder): ?string
{
    if (!in_array($folder, ["poster", "gallery"], true)) {
        throw new InvalidArgumentException("Unknown image folder.");
    }
    $file = $_FILES[$field] ?? null;
    if (!$file || ($file["error"] ?? null) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (
        !is_array($file) ||
        !is_string($file["tmp_name"] ?? null) ||
        ($file["error"] ?? null) !== UPLOAD_ERR_OK ||
        !is_uploaded_file($file["tmp_name"]) ||
        ($bytes = filesize($file["tmp_name"])) === false ||
        $bytes > 8 * 1024 * 1024
    ) {
        throw new RuntimeException("Upload a JPG, PNG or WebP image smaller than 8 MB.");
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file["tmp_name"]);
    $extension = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp"][$mime] ?? null;
    if (!$extension) {
        throw new RuntimeException("Please choose a valid JPG, PNG or WebP image.");
    }
    $image = new ImageResizer($file["tmp_name"]);
    $image->fit($folder === "poster" ? 1000 : 1920, $folder === "poster" ? 1500 : 1080);
    $name = bin2hex(random_bytes(12)) . "." . $extension;
    $destination = ROOT_PATH . "/uploads/" . $folder . "/" . $name;
    try {
        $image->save($destination);
    } catch (Throwable $error) {
        if (is_file($destination)) {
            unlink($destination);
        }
        throw $error;
    }
    return $name;
}
