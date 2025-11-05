<?php
require_once 'config.php';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Главная страница</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <header>
            <div class="header-content">
                <h1>Добро пожаловать</h1>
                <nav>
                    <?php if (isLoggedIn()): ?>
                        <a href="profile.php">Профиль</a>
                        <a href="logout.php">Выйти</a>
                    <?php else: ?>
                        <a href="login.php">Войти</a>
                        <a href="register.php">Регистрация</a>
                    <?php endif; ?>
                </nav>
            </div>
        </header>
        
        <main>
            <div class="welcome-section">
                <h2>Система аутентификации</h2>
                <p>Демонстрация навыков работы с нативным PHP и CSS</p>
                
                <?php if (isLoggedIn()): ?>
                    <div class="user-info">
                        <h3>Вы авторизованы как: <?php echo htmlspecialchars($_SESSION['user_name']); ?></h3>
                        <p>Перейдите в <a href="profile.php">профиль</a> для управления данными</p>
                    </div>
                <?php else: ?>
                    <div class="auth-links">
                        <a href="register.php" class="btn btn-primary">Зарегистрироваться</a>
                        <a href="login.php" class="btn btn-secondary">Войти в систему</a>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>