<?php
session_start();

// Настройки базы данных
$host = 'localhost';
$dbname = 'astronomy_club';
$username = 'root';
$password = '';

// Подключаемся к базе данных
try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    die("Ошибка подключения к базе данных: " . $e->getMessage());
}

// Проверка: авторизован ли пользователь
function isLoggedIn() {
    return isset($_SESSION['user']);
}

// Проверка: админ ли пользователь
function isAdmin() {
    return isset($_SESSION['user']) && $_SESSION['user']['role'] === 'admin';
}

// Запись действий в логи
function logAction($pdo, $action, $details = '') {
    if (isLoggedIn()) {
        $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, user_name, action, details, ip_address) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([
            $_SESSION['user']['id'],
            $_SESSION['user']['name'],
            $action,
            $details,
            $_SERVER['REMOTE_ADDR']
        ]);
    }
}
?>