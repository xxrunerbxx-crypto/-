<?php
require_once 'config.php';
if (isLoggedIn()) {
    redirect('profile.php');
}
$errors = [];
$login = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = sanitize($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';
    if (empty($login)) {
        $errors[] = "Введите email или телефон";
    }
    if (empty($password)) {
        $errors[] = "Введите пароль";
    }
        if (empty($errors)) {
        $conn = getDBConnection();
        $stmt = $conn->prepare("SELECT id, name, email, phone, password FROM users WHERE email = ? OR phone = ?");
        $stmt->bind_param("ss", $login, $login);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_phone'] = $user['phone'];
                
                redirect('profile.php');
            } else {
                $errors[] = "Неверный пароль";
            }
        } else {
            $errors[] = "Пользователь с такими данными не найден";
        }
        $stmt->close();
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Авторизация</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <header>
            <div class="header-content">
                <h1>Авторизация</h1>
                <nav>
                    <a href="index.php">Главная</a>
                    <a href="register.php">Регистрация</a>
                </nav>
            </div>
        </header>
        <main>
            <div class="auth-form">
                <h2>Вход в систему</h2>
                
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo $error; ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="login">Email или телефон:</label>
                        <input type="text" id="login" name="login" value="<?php echo $login; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Пароль:</label>
                        <input type="password" id="password" name="password" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Войти</button>
                </form>
                <p>Нет аккаунта? <a href="register.php">Зарегистрируйтесь здесь</a></p>
            </div>
        </main>
    </div>
</body>
</html>