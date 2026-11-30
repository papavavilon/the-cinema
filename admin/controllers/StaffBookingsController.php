<?php

// Навчальний приклад: окремо обробляємо скасування бронювань.
class StaffBookingsController extends StaffController
{
    protected function respond(string $path): void
    {
        $db = $this->db;
        $model = new AdminModel($db);
        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $id = (int) ($_POST["id"] ?? 0);
            $db->beginTransaction();
            $b = $model->lockBooking([$id])->fetch();
            if (!$b) {
                throw new RuntimeException("Booking not found.");
            }
            // Database: спочатку зберігаємо історію, потім звільняємо місця.
            // Без міграції не видаляємо квитки, щоб не втратити їхні дані.
            (new TicketHistoryModel($db))->capture($id);
            $model->deleteTicket([$id]);
            $model->cancelBooking([$id]);
            $model->cancelInvoice([$b["Invoice_ID"]]);
            $db->commit();
            flash("Booking cancelled and seats released.");
            go("admin/manage-bookings");
        }
        $bookings = $model->fetchBooking([])->fetchAll();
        $this->render($path, compact("bookings"));
    }
}
