<?php
require_once __DIR__ . '/../config/config.php';
function require_login(): void { if (empty($_SESSION['user'])) redirect('login.php'); }
function is_logged_in(): bool { return !empty($_SESSION['user']); }
