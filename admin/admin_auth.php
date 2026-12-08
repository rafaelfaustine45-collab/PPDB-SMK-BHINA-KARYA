<?php
require_once dirname(__DIR__) . '/config/database.php';
init_secure_session();

if (empty($_SESSION['admin_id'])) {
    header('Location: ' . app_base_url() . '/login');
    exit;
}
