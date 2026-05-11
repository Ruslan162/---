<?php 
require_once 'config.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = 'Пожалуйста, заполните все поля';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
            $stmt->execute([$user['id']]);
            
            $_SESSION['user'] = [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role'],
                'avatar' => $user['avatar']
            ];
            
            logAction($pdo, 'Вход в систему', 'Успешная аутентификация');
            
            header('Location: index.php');
            exit;
        } else {
            $error = 'Неверный email или пароль';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход — Астрономический клуб «Сириус»</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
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
        .error-message {
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid rgba(239, 68, 68, 0.3);
            border-radius: 12px;
            padding: 12px;
            color: #fca5a5;
            margin-bottom: 20px;
            font-size: 14px;
        }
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
            <div class="glass-card auth-card">
                <div class="auth-logo">
                    <i class="fas fa-globe fa-spin-pulse"></i>
                </div>
                <h1 class="auth-title">С возвращением!</h1>
                <p class="auth-subtitle">Войдите в свой аккаунт, чтобы продолжить</p>
                
                <?php if ($error): ?>
                    <div class="error-message">
                        <i class="fas fa-exclamation-circle"></i> 
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="input-group">
                        <i class="fas fa-envelope"></i>
                        <input type="email" name="email" placeholder="Email" required>
                    </div>
                    <div class="input-group">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="password" placeholder="Пароль" required>
                    </div>
                    <button type="submit" class="btn-glass btn-primary btn-submit">
                        <i class="fas fa-sign-in-alt"></i> Войти
                    </button>
                </form>
                
                <p class="auth-link">
                    Нет аккаунта? <a href="register.php">Зарегистрироваться</a>
                </p>
                <p class="auth-link" style="margin-top: 10px;">
                    <a href="index.php"><i class="fas fa-arrow-left"></i> На главную</a>
                </p>
            </div>
        </div>
    </div>
</body>
</html>