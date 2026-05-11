<?php
// Подключаем настройки
require_once 'config.php';

// Если пользователь был авторизован — записываем в логи
if (isLoggedIn()) {
    logAction($pdo, 'Выход из системы', 'Пользователь вышел');
}

// Очищаем все данные сессии
$_SESSION = [];

// Удаляем куки сессии
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Уничтожаем сессию
session_destroy();

// Отправляем на главную страницу
header('Location: index.php');
exit;
?>