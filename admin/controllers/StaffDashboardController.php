<?php

// Навчальний приклад: контролер огляду викликає сервіс розкладу та модель статистики.
class StaffDashboardController extends StaffController
{
    protected function respond(string $path): void
    {
        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            if (!isset($_POST["refresh_schedule"])) {
                throw new RuntimeException("Unknown dashboard action.");
            }
            $added = (new ScheduleService($this->db))->generate(14);
            flash("Added " . $added . " screenings within the next 14 days.");
            go("admin/dashboard");
        }
        $model = new AdminModel($this->db);
        $stats = [];
        foreach (["Movie", "Screening", "Booking"] as $table) {
            $stats[$table] = $model->countRecords([], $table)->fetchColumn();
        }
        $this->render($path, compact("stats"));
    }
}
