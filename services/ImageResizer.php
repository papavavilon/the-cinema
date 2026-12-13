<?php

// Навчальний приклад з OOP Lecture 04.3: PHP GD зменшує картинку без зміни пропорцій.
// Закриті поля зберігають стан об'єкта; зовнішній код користується методами.
class ImageResizer
{
    private $image;
    private int $width;
    private int $height;
    private string $mime;

    public function __construct(string $source)
    {
        $info = @getimagesize($source);
        if (
            !$info ||
            $info[0] < 1 || $info[1] < 1 ||
            $info[0] > 10000 || $info[1] > 10000 ||
            $info[0] * $info[1] > 12000000
        ) {
            throw new RuntimeException("Choose an image up to 10000 pixels per side and 12 million pixels total.");
        }
        // Стиснутий файл може вимагати значно більше пам'яті після відкриття у GD.
        // Резервуємо місце для оригіналу, нової картинки та роботи PHP.
        $limit = trim((string) ini_get("memory_limit"));
        if ($limit !== "-1" && $limit !== "") {
            $unit = strtolower(substr($limit, -1));
            $multiplier = ["k" => 1024, "m" => 1048576, "g" => 1073741824][$unit] ?? 1;
            $available = (int) $limit * $multiplier - memory_get_usage(true);
            $required = $info[0] * $info[1] * 12 + 32 * 1048576;
            if ($available < $required) {
                throw new RuntimeException("This image is too large for the server to process. Choose a smaller image.");
            }
        }
        $this->mime = $info["mime"];
        $readers = [
            "image/jpeg" => "imagecreatefromjpeg",
            "image/png" => "imagecreatefrompng",
            "image/webp" => "imagecreatefromwebp"
        ];
        $reader = $readers[$this->mime] ?? null;
        if (!$reader || !function_exists($reader)) {
            throw new RuntimeException("This image format is not supported by the server.");
        }
        $this->image = @$reader($source);
        if (!$this->image) {
            throw new RuntimeException("The image could not be read.");
        }
        $this->width = $info[0];
        $this->height = $info[1];
    }

    // Навчальний приклад: getters повертають розміри, не дозволяючи зіпсувати стан ззовні.
    public function getWidth(): int
    {
        return $this->width;
    }

    public function getHeight(): int
    {
        return $this->height;
    }

    // Зменшуємо великі файли, але не розтягуємо маленькі та зберігаємо прозорість PNG/WebP.
    public function fit(int $maxWidth, int $maxHeight): void
    {
        if ($maxWidth < 1 || $maxHeight < 1) {
            throw new InvalidArgumentException("Image dimensions must be positive.");
        }
        $ratio = min(1, $maxWidth / $this->width, $maxHeight / $this->height);
        $width = max(1, (int) round($this->width * $ratio));
        $height = max(1, (int) round($this->height * $ratio));
        $resized = imagecreatetruecolor($width, $height);
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        imagecopyresampled($resized, $this->image, 0, 0, 0, 0, $width, $height, $this->width, $this->height);
        imagedestroy($this->image);
        $this->image = $resized;
        $this->width = $width;
        $this->height = $height;
    }

    // Повторне кодування записує тільки зображення, а не довільний вміст завантаженого файлу.
    public function save(string $destination): void
    {
        switch ($this->mime) {
            case "image/jpeg":
                $saved = imagejpeg($this->image, $destination, 85);
                break;
            case "image/png":
                $saved = imagepng($this->image, $destination, 6);
                break;
            default:
                $saved = imagewebp($this->image, $destination, 85);
        }
        if (!$saved) {
            throw new RuntimeException("The image could not be saved.");
        }
    }

    // Навчальний приклад: magic method звільняє ресурс після завершення роботи об'єкта.
    public function __destruct()
    {
        if ($this->image) {
            imagedestroy($this->image);
        }
    }
}
