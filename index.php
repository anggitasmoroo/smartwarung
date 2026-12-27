<?php
require_once 'config/config.php';

if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    switch ($_SESSION['role']) {
        case 'manager':
            header('Location: manager/index.php');
            exit;
        case 'cashier':
            header('Location: cashier/index.php');
            exit;
        case 'kitchen':
            header('Location: kitchen/index.php');
            exit;
        case 'waiter':
            header('Location: waiter/index.php');
            exit;
    }
}

// Default: arahkan ke halaman login staf
header('Location: auth/login.php');
exit;