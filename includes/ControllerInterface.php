<?php

// Навчальний приклад: інтерфейс задає спільну дію для всіх контролерів.
// Кожен контролер повинен уміти обробити адресу сторінки методом handle.
interface ControllerInterface
{
    public function handle(string $path): void;
}
