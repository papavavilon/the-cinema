<?php

// Database: цілісність і транзакції. SQL залишається в моделі, окремо від форм.
class ScheduleGuardModel extends BaseModel
{
    // Блокуємо зали в одному порядку: два адміністратори не змінять розклад одночасно.
    public function lockHalls(): void
    {
        if (!$this->db->inTransaction()) {
            throw new LogicException("Schedule changes require a transaction.");
        }
        $this->query("SELECT CinemaHall_ID FROM CinemaHall ORDER BY CinemaHall_ID FOR UPDATE")->fetchAll();
    }

    // Перевіряємо перетин з урахуванням тривалості фільму та 15 хвилин на прибирання.
    // Працює також на хостингу, де немає права створювати тригери.
    public function assertAvailable(array $data, int $id = 0): void
    {
        $duration = $this->query(
            "SELECT TIME_TO_SEC(Duration) FROM Movie WHERE Movie_ID=?",
            [$data["Movie_ID"]]
        )->fetchColumn();
        if (!$duration || $duration < 60) {
            throw new RuntimeException("Choose a film with a valid duration.");
        }
        $start = $data["ShowDate"] . " " . $data["ShowTime"];
        $count = $this->query(
            "SELECT COUNT(*) FROM Screening s JOIN Movie m ON m.Movie_ID=s.Movie_ID " .
            "WHERE s.CinemaHall_ID=? AND s.Screening_ID<>? " .
            "AND TIMESTAMP(s.ShowDate,s.ShowTime)<DATE_ADD(?,INTERVAL ? SECOND) " .
            "AND DATE_ADD(TIMESTAMP(s.ShowDate,s.ShowTime), " .
            "INTERVAL (TIME_TO_SEC(m.Duration)+900) SECOND)>?",
            [$data["CinemaHall_ID"], $id, $start, (int) $duration + 900, $start]
        )->fetchColumn();
        if ($count) {
            throw new RuntimeException("This hall already has a screening at this time, including the 15-minute break.");
        }
    }
}
