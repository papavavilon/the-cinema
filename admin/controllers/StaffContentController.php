<?php

// Навчальний приклад MVC: CRUD лише дозволених розділів каталогу.
class StaffContentController extends StaffController
{
    protected function respond(string $path): void
    {
        $db = $this->db;
        $model = new AdminModel($db);
        $sections = require ROOT_PATH . "/config/admin_sections.php";
        $key = substr($path, strlen("admin/manage-"));
        $sec = $sections[$key];
        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $id = (int) ($_POST["id"] ?? 0);
            $table = $sec["table"];
            $pk = $sec["pk"];
            if (isset($_POST["delete"])) {
                if ($key === "company") {
                    throw new RuntimeException("Cinema details cannot be deleted.");
                }
                try {
                    $model->deleteRecords([$id], $table, $pk);
                } catch (PDOException $e) {
                    throw new RuntimeException(
                        "This item is linked to bookings or other records. Keep it to preserve booking history."
                    );
                }
            } else {
                $cols = array_keys($sec["fields"]);
                $values = (new ContentValidator())->validate($key, $sec["fields"], $_POST);
                // Database: ACID. Блокування діє до COMMIT або ROLLBACK.
                $media = new MovieMediaService($db);
                try {
                    $db->beginTransaction();
                    $guard = new ScheduleGuardModel($db);
                    if ($key === "movies" || $key === "screenings") {
                        $guard->lockHalls();
                    }
                    if ($key === "screenings") {
                        $guard->assertAvailable($_POST, (int) $id);
                    }
                    // Перевіряємо, чи нова тривалість фільму не накладає один сеанс на інший.
                    if ($key === "movies" && $id) {
                        $conflict = $model
                            ->countOverlappingScreenings([$id, $id, $_POST["Duration"], $_POST["Duration"]])
                            ->fetchColumn();
                        if ($conflict) {
                            throw new RuntimeException(
                                "This duration would overlap an existing screening. Adjust the screening times first."
                            );
                        }
                    }
                    if ($key === "screenings" && (int) substr($_POST["ShowTime"], 0, 2) > 23) {
                        throw new RuntimeException("Choose a screening time between 00:00 and 23:59.");
                    }
                    if ($key === "screenings" && $id && $model->countTicket([$id])->fetchColumn()) {
                        $old = $model->fetchScreening([$id])->fetch();
                        foreach ($cols as $c) {
                            if (
                                (string) $old[$c] !== (string) ($_POST[$c] ?? "") &&
                                !($c === "ShowTime" && substr($old[$c], 0, 5) === ($_POST[$c] ?? ""))
                            ) {
                                throw new RuntimeException(
                                    "This screening already has bookings. Cancel them before changing its film, hall or time."
                                );
                            }
                        }
                    }
                    if ($id) {
                        $model->updateRecords(array_merge($values, [$id]), $table, $cols, $pk);
                    } else {
                        $model->insertRecords($values, $table, $cols);
                        $id = $db->lastInsertId();
                    }
                    if ($key === "movies") {
                        $media->replace((int) $id);
                    }
                    $db->commit();
                } catch (Throwable $error) {
                    if ($db->inTransaction()) {
                        $db->rollBack();
                    }
                    $media->afterRollback();
                    throw $error;
                }
                $media->afterCommit();
            }
            flash("Saved.");
            go("admin/manage-" . $key);
        }
        $id = (int) ($_GET["edit"] ?? 0);
        $editing = [];
        $rows = [];
        $options = [];
        $showform = $id || isset($_GET["new"]);
        if ($sec) {
            $editing = $id ? $model->findRecord([$id], $sec)->fetch() : [];
            if ($id && !$editing) {
                throw new RuntimeException("This record no longer exists.");
            }
            $rows = $model->listRecords([], $sec)->fetchAll();
            foreach (
                ["movie" => "Movie", "hall" => "CinemaHall", "genre" => "Genre", "version" => "Version"]
                as $type => $table
            ) {
                $options[$type] = $model->listOptions([], $table)->fetchAll();
            }
        }
        $this->render($path, compact("sec", "key", "id", "editing", "rows", "options", "showform"));
    }
}
