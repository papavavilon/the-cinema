<?php

// Навчальний приклад MVC: цей контролер лише показує форму входу працівника.
class StaffLoginController extends BaseController
{
    public function handle(string $path): void
    {
        $adminCount = (new AdminModel($this->db))->countAdmin()->fetchColumn();
        page_head("Staff sign in", true);
        require ROOT_PATH . "/admin/views/login.php";
        page_foot();
    }
}
