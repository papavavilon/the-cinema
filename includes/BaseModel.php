<?php

// Вимога викладача: separation of concerns — SQL відокремлено від HTML та обробки форм.
// Database: параметризовані запити. Передаємо значення окремо, щоб введений текст не став SQL-кодом.
// Навчальний приклад: абстрактна модель містить спільний спосіб виконання SQL-запитів.
// Конкретні моделі успадковують його, щоб не повторювати prepare та execute.
abstract class BaseModel
{
    protected PDO $db;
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
}
