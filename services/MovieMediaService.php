<?php

// Навчальний приклад: узгоджуємо файли з транзакцією MySQL.
// ROLLBACK не видаляє файли автоматично, тому нові картинки прибираємо окремо.
class MovieMediaService
{
    private AdminModel $model;
    private array $created = [];
    private array $replaced = [];

    public function __construct(PDO $db)
    {
        $this->model = new AdminModel($db);
    }

    public function replace(int $movieId): void
    {
        foreach (["poster" => 1, "gallery" => 0] as $folder => $featured) {
            $name = upload_image($folder, $folder);
            if (!$name) {
                continue;
            }
            $this->created[] = [$folder, $name];
            foreach ($this->model->fetchMedia([$movieId, $featured])->fetchAll() as $old) {
                $this->replaced[] = [$folder, $old["FileName"]];
            }
            $this->model->deleteMedia([$movieId, $featured]);
            $this->model->insertMedia([$name, $featured, pathinfo($name, PATHINFO_EXTENSION), $movieId]);
        }
    }

    // Викликаємо лише після COMMIT: старе зображення вже не потрібне запису фільму.
    public function afterCommit(): void
    {
        foreach ($this->replaced as [$folder, $name]) {
            if (!$this->model->countMediaFile([$name])->fetchColumn()) {
                $this->remove($folder, $name);
            }
        }
    }

    public function afterRollback(): void
    {
        foreach ($this->created as [$folder, $name]) {
            $this->remove($folder, $name);
        }
    }

    // Видаляємо лише файли з випадковим ім'ям нашого завантажувача в дозволених папках.
    private function remove(string $folder, string $name): void
    {
        if (!preg_match('/^[a-f0-9]{24}\\.(jpg|png|webp)$/D', $name)) {
            return;
        }
        $path = ROOT_PATH . "/uploads/" . $folder . "/" . $name;
        if (is_file($path) && !unlink($path)) {
            error_log("Could not remove an unused uploaded image.");
        }
    }
}
