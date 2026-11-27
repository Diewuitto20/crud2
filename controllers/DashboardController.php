<?php

class DashboardController {

    public static function manejar(): void {
        if (isset($_GET['api'])) {
            include dirname(__DIR__) . '/views/dashboard_api.php';
            return;
        }
        include dirname(__DIR__) . '/views/dashboard.php';
    }
}
