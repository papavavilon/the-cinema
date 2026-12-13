<?php

// Вимога викладача: separation of concerns — SQL відокремлено від HTML та обробки форм.
// Database: параметризовані запити. Передаємо значення окремо, щоб введений текст не став SQL-кодом.
// Навчальний приклад: абстрактна модель містить спільний спосіб виконання SQL-запитів.
// Конкретні моделі успадковують його, щоб не повторювати prepare та execute.
abstract class BaseModel
{
    protected PDO $db;
    private static array $availableViews = [];
    public function __construct(PDO $connection)
    {
        $this->db = $connection;
    }
    protected function query(string $sql, array $parameters = []): PDOStatement
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($parameters);
        return $statement;
    }

    // Локальна БД має views; на хостингу без них сайт читає ті самі таблиці напряму.
    protected function hasView(string $name): bool
    {
        if (!array_key_exists($name, self::$availableViews)) {
            self::$availableViews[$name] = (bool) $this->query(
                "SELECT COUNT(*) FROM information_schema.TABLES " .
                    "WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND TABLE_TYPE='VIEW'",
                [$name]
            )->fetchColumn();
        }
        return self::$availableViews[$name];
    }
}
