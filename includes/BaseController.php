<?php

// Навчальний приклад: абстрактний клас зберігає спільний код контролерів.
// Дочірні класи отримують підключення до бази через наслідування.
abstract class BaseController implements ControllerInterface
{
    protected PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    abstract public function handle(string $path): void;
}
