<?php

// Навчальний приклад: асоціативний масив пов'язує адресу з її обробником.
$staffRoutes = [
    "setup" => "StaffSetupController",
    "admin/login" => "StaffLoginController",
    "admin/dashboard" => "StaffDashboardController",
    "admin/manage-bookings" => "StaffBookingsController",
    "admin/manage-messages" => "StaffMessagesController",
    "admin/outbox" => "StaffOutboxController"
];
foreach (array_keys(require __DIR__ . "/admin_sections.php") as $section) {
    $staffRoutes["admin/manage-" . $section] = "StaffContentController";
}
return $staffRoutes;
