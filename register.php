<?php 
// Подключаем файл с настройками базы данных
require_once 'config.php';

// Если пользователь уже вошёл — отправляем его на главную
if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = ''; // Переменная для ошибок

// Проверяем, отправил ли пользователь форму
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Получаем данные из формы и убираем лишние пробелы
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    
    // Массив для сбора ошибок
    $errors = [];
    
    // Проверка имени
    if (empty($name)) {
        $errors[] = 'Введите имя';
    } elseif (strlen($name) < 2) {
        $errors[] = 'Имя должно содержать минимум 2 символа';
    }
    
    // Проверка email
    if (empty($email)) {
        $errors[] = 'Введите email';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Некорректный формат email';
    }
    
    // Проверка пароля
    if (empty($password)) {
        $errors[] = 'Введите пароль';
    } elseif (strlen($password) < 4) {
        $errors[] = 'Пароль должен содержать минимум 4 символа';
    }
    
    // Проверка подтверждения пароля
    if ($password !== $password_confirm) {
        $errors[] = 'Пароли не совпадают';
    }
    
    // Проверяем, нет ли уже пользователя с таким email
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'Пользователь с таким email уже существует';
        }
    }
    
    // Если ошибок нет — создаём пользователя
    if (empty($errors)) {
        // Хешируем пароль (превращаем в защищённый код)
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        try {
            // Добавляем пользователя в базу данных
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
            $stmt->execute([$name, $email, $hashedPassword]);
            $userId = $pdo->lastInsertId(); // Получаем ID нового пользователя
            
            // Автоматически входим в систему
            $_SESSION['user'] = [
                'id' => $userId,
                'name' => $name,
                'email' => $email,
                'role' => 'user',
                'avatar' => 'fa-user-astronaut'
            ];
            
            // Записываем в логи
            logAction($pdo, 'Регистрация', 'Создан новый аккаунт');
            
            // Отправляем на главную
            header('Location: index.php');
            exit;
            
        } catch (PDOException $e) {
            $errors[] = 'Ошибка при регистрации. Попробуйте позже.';
        }
    }
    
    // Если были ошибки — объединяем их в одну строку
    $error = implode('<br>', $errors);
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация — Астрономический клуб «Сириус»</title>
    <!-- Подключаем иконки -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Подключаем стили -->
    <link rel="stylesheet" href="style.css">
    <style>
        /* Стили для страницы регистрации */
        .auth-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .auth-container {
            width: 100%;
            max-width: 420px;
        }
        
        .auth-card {
            padding: 40px;
            text-align: center;
        }
        
        .auth-logo {
            font-size: 50px;
            margin-bottom: 15px;
            background: linear-gradient(135deg, #f59e0b, #fbbf24);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .auth-title {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 10px;
        }
        
        .auth-subtitle {
            color: rgba(255, 255, 255, 0.7);
            margin-bottom: 30px;
            font-size: 14px;
        }
        
        /* Поля ввода */
        .input-group {
            display: flex;
            align-items: center;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 16px;
            padding: 12px 16px;
            margin-bottom: 16px;
            transition: all 0.3s ease;
        }
        
        .input-group:focus-within {
            border-color: rgba(99, 102, 241, 0.6);
            box-shadow: 0 0 20px rgba(99, 102, 241, 0.2);
        }
        
        .input-group i {
            color: rgba(255, 255, 255, 0.5);
            margin-right: 12px;
            font-size: 16px;
        }
        
        .input-group input {
            background: transparent;
            border: none;
            color: #fff;
            font-size: 16px;
            width: 100%;
            outline: none;
        }
        
        .input-group input::placeholder {
            color: rgba(255, 255, 255, 0.4);
        }
        
        /* Сообщение об ошибке */
        .error-message {
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid rgba(239, 68, 68, 0.3);
            border-radius: 12px;
            padding: 12px;
            color: #fca5a5;
            margin-bottom: 20px;
            font-size: 14px;
            text-align: left;
            line-height: 1.8;
        }
        
        /* Подсказка под паролем */
        .password-hint {
            color: rgba(255, 255, 255, 0.5);
            font-size: 12px;
            text-align: left;
            margin-top: -8px;
            margin-bottom: 16px;
            padding-left: 8px;
        }
        
        /* Кнопка отправки */
        .btn-submit {
            width: 100%;
            padding: 14px;
            font-size: 16px;
            justify-content: center;
            margin-bottom: 20px;
        }
        
        .auth-link {
            color: rgba(255, 255, 255, 0.7);
            font-size: 14px;
        }
        
        .auth-link a {
            color: #818cf8;
            text-decoration: none;
            font-weight: 600;
        }
        
        .auth-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="auth-page">
        <div class="auth-container">
            <!-- Карточка регистрации -->
            <div class="glass-card auth-card">
                
                <!-- Иконка -->
                <div class="auth-logo">
                    <i class="fas fa-user-plus"></i>
                </div>
                
                <h1 class="auth-title">Регистрация</h1>
                <p class="auth-subtitle">Создайте аккаунт и присоединяйтесь к нашему клубу</p>
                
                <!-- Если есть ошибки — показываем -->
                <?php if ($error): ?>
                    <div class="error-message">
                        <i class="fas fa-exclamation-circle"></i> 
                        <?= $error ?>
                    </div>
                <?php endif; ?>
                
                <!-- Форма регистрации -->
                <form method="POST" action="">
                    <!-- Поле Имя -->
                    <div class="input-group">
                        <i class="fas fa-user"></i>
                        <input 
                            type="text" 
                            name="name" 
                            placeholder="Ваше имя" 
                            required 
                            autocomplete="name"
                        >
                    </div>
                    
                    <!-- Поле Email -->
                    <div class="input-group">
                        <i class="fas fa-envelope"></i>
                        <input 
                            type="email" 
                            name="email" 
                            placeholder="Email" 
                            required 
                            autocomplete="email"
                        >
                    </div>
                    
                    <!-- Поле Пароль -->
                    <div class="input-group">
                        <i class="fas fa-lock"></i>
                        <input 
                            type="password" 
                            name="password" 
                            placeholder="Пароль" 
                            required 
                            minlength="4"
                            autocomplete="new-password"
                        >
                    </div>
                    <p class="password-hint">
                        <i class="fas fa-info-circle"></i> Минимум 4 символа
                    </p>
                    
                    <!-- Поле Подтверждение пароля -->
                    <div class="input-group">
                        <i class="fas fa-lock"></i>
                        <input 
                            type="password" 
                            name="password_confirm" 
                            placeholder="Подтвердите пароль" 
                            required 
                            autocomplete="new-password"
                        >
                    </div>
                    
                    <!-- Кнопка Зарегистрироваться -->
                    <button type="submit" class="btn-glass btn-primary btn-submit">
                        <i class="fas fa-user-plus"></i> Зарегистрироваться
                    </button>
                </form>
                
                <!-- Ссылка на вход -->
                <p class="auth-link">
                    Уже есть аккаунт? <a href="login.php">Войти</a>
                </p>
                
                <!-- Ссылка на главную -->
                <p class="auth-link" style="margin-top: 10px;">
                    <a href="index.php"><i class="fas fa-arrow-left"></i> На главную</a>
                </p>
                
            </div>
        </div>
    </div>
</body>
</html>