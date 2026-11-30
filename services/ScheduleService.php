<?php

// Навчальний приклад: цикли й масиви створюють розклад для 65% фільмів.
// Кожному вибраному фільму додаємо до трьох майбутніх сеансів без накладок.
class ScheduleService
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function generate($days = 14)
    {
        // Database: ACID. Увесь розклад записуємо разом; при помилці нічого не залишаємо.
        $this->db->beginTransaction();
        try {
            (new ScheduleGuardModel($this->db))->lockHalls();
            $added = $this->generateLocked($days);
            $this->db->commit();
            return $added;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    private function generateLocked(int $days): int
    {
        $model = new ScheduleModel($this->db);
        $movies = $model->fetchMovie()->fetchAll(PDO::FETCH_ASSOC);
        $halls = $model->fetchCinemaHall()->fetchAll(PDO::FETCH_COLUMN);
        if (!$movies || !$halls) {
            return 0;
        }

        // Рахуємо наявні майбутні сеанси та зайнятий час кожного залу.
        $counts = array_fill_keys(array_column($movies, "Movie_ID"), 0);
        $occupied = [];
        $movieTimes = [];
        foreach ($model->fetchFutureScreenings()->fetchAll(PDO::FETCH_ASSOC) as $screening) {
            $start = strtotime($screening["ShowDate"] . " " . $screening["ShowTime"]);
            if ($start > time()) {
                $counts[$screening["Movie_ID"]] = ($counts[$screening["Movie_ID"]] ?? 0) + 1;
            }
            $movieTimes[$screening["Movie_ID"]][$start] = true;
            $occupied[$screening["CinemaHall_ID"]][] = [
                $start,
                $start + $this->durationSeconds($screening["Duration"]) + 900
            ];
        }

        // Навчальний приклад: округляємо кількість вгору, щоб охопити щонайменше 65%.
        // Зберігаємо всі зайняті години, а нові сеанси додаємо вибраним фільмам.
        $movies = array_slice($movies, 0, (int) ceil(count($movies) * 0.65));
        $selectedCounts = array_intersect_key($counts, array_flip(array_column($movies, "Movie_ID")));

        // Спершу заповнюємо фільми, яким бракує сеансів.
        $added = 0;
        $today = new DateTimeImmutable("today");
        for ($day = 0; $day < $days && min($selectedCounts) < 3; $day++) {
            $date = $today->modify("+{$day} days")->format("Y-m-d");
            foreach (["10:00:00", "14:30:00", "19:00:00"] as $time) {
                foreach ($halls as $hall) {
                    $start = strtotime($date . " " . $time);
                    if ($start <= time()) {
                        continue;
                    }

                    foreach ($movies as $movie) {
                        $id = $movie["Movie_ID"];
                        if ($counts[$id] >= 3 || isset($movieTimes[$id][$start])) {
                            continue;
                        }
                        $end = $start + $this->durationSeconds($movie["Duration"]) + 900;
                        if ($this->overlaps($occupied[$hall] ?? [], $start, $end)) {
                            continue;
                        }

                        $model->insertScreening([$date, $time, $hall, $id]);
                        $occupied[$hall][] = [$start, $end];
                        $movieTimes[$id][$start] = true;
                        $counts[$id]++;
                        $selectedCounts[$id]++;
                        $added++;
                        break;
                    }
                }
            }
        }

        return $added;
    }

    // Перетворюємо тривалість фільму на секунди.
    private function durationSeconds($duration)
    {
        $parts = array_map("intval", explode(":", $duration));
        return $parts[0] * 3600 + ($parts[1] ?? 0) * 60 + ($parts[2] ?? 0);
    }

    // Перевіряємо, чи вистачить часу в залі до або після іншого сеансу.
    private function overlaps(array $slots, $start, $end)
    {
        foreach ($slots as [$otherStart, $otherEnd]) {
            if ($start < $otherEnd && $end > $otherStart) {
                return true;
            }
        }
        return false;
    }
}
