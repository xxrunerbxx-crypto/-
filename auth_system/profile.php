<?php
require_once 'config.php';
if (!isLoggedIn()) {
    redirect('index.php');
}
$errors = [];
$success = '';
$conn = getDBConnection();
$stmt = $conn->prepare("SELECT name, email, phone FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();
$current_name = $user['name'];
$current_email = $user['email'];
$current_phone = $user['phone'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    if (empty($name)) {
        $errors[] = "Имя обязательно для заполнения";
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Введите корректный email";
    }
    if (empty($phone)) {
        $errors[] = "Телефон обязателен для заполнения";
    }
    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE (email = ? OR phone = ?) AND id != ?");
        $stmt->bind_param("ssi", $email, $phone, $_SESSION['user_id']);
        $stmt->execute();
        $stmt->store_result();
        
        if ($stmt->num_rows > 0) {
            $stmt_email = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt_email->bind_param("si", $email, $_SESSION['user_id']);
            $stmt_email->execute();
            $stmt_email->store_result();
            
            if ($stmt_email->num_rows > 0) {
                $errors[] = "Пользователь с таким email уже существует";
            }
            $stmt_email->close();
            
            if (empty($errors)) {
                $stmt_phone = $conn->prepare("SELECT id FROM users WHERE phone = ? AND id != ?");
                $stmt_phone->bind_param("si", $phone, $_SESSION['user_id']);
                $stmt_phone->execute();
                $stmt_phone->store_result();
                
                if ($stmt_phone->num_rows > 0) {
                    $errors[] = "Пользователь с таким телефоном уже существует";
                }
                $stmt_phone->close();
            }
        }
        $stmt->close();
    }
    $password_changed = false;
    $new_hashed_password = '';
    
    if (!empty($current_password) || !empty($new_password) || !empty($confirm_password)) {
        if (empty($current_password)) {
            $errors[] = "Для смены пароля введите текущий пароль";
        } elseif (empty($new_password)) {
            $errors[] = "Введите новый пароль";
        } elseif (strlen($new_password) < 6) {
            $errors[] = "Новый пароль должен содержать минимум 6 символов";
        } elseif ($new_password !== $confirm_password) {
            $errors[] = "Новые пароли не совпадают";
        } else {
            $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->bind_param("i", $_SESSION['user_id']);
            $stmt->execute();
            $stmt->bind_result($hashed_password);
            $stmt->fetch();
            $stmt->close();
            if (!password_verify($current_password, $hashed_password)) {
                $errors[] = "Текущий пароль неверен";
            } else {
                $password_changed = true;
                $new_hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            }
        }
    }
    if (empty($errors)) {
        if ($password_changed) {
            $stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, phone = ?, password = ? WHERE id = ?");
            $stmt->bind_param("ssssi", $name, $email, $phone, $new_hashed_password, $_SESSION['user_id']);
        } else {
            $stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ?");
            $stmt->bind_param("sssi", $name, $email, $phone, $_SESSION['user_id']);
        }
        if ($stmt->execute()) {
            $_SESSION['user_name'] = $name;
            $_SESSION['user_email'] = $email;
            $_SESSION['user_phone'] = $phone;
            $success = "Данные успешно обновлены!";
            $current_name = $name;
            $current_email = $email;
            $current_phone = $phone;
        } else {
            $errors[] = "Ошибка при обновлении данных: " . $conn->error;
        }
        $stmt->close();
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Профиль</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <header>
            <div class="header-content">
                <h1>Профиль пользователя</h1>
                <nav>
                    <a href="index.php">Главная</a>
                    <a href="logout.php">Выйти</a>
                </nav>
            </div>
        </header>
        <main>
            <div class="profile-section">
                <h2>Личная информация</h2>
                
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo $error; ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                <?php if (!empty($success)): ?>
                    <div class="alert alert-success">
                        <?php echo $success; ?>
                    </div>
                <?php endif; ?>
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="name">Имя:</label>
                        <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($current_name); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email:</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($current_email); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="phone">Телефон:</label>
                        <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($current_phone); ?>" required>
                    </div>
                    <h3>Смена пароля</h3>
                    <p class="form-note">Заполняйте только если хотите сменить пароль</p>
                    <div class="form-group">
                        <label for="current_password">Текущий пароль:</label>
                        <input type="password" id="current_password" name="current_password">
                    </div>
                    <div class="form-group">
                        <label for="new_password">Новый пароль:</label>
                        <input type="password" id="new_password" name="new_password">
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Повторите новый пароль:</label>
                        <input type="password" id="confirm_password" name="confirm_password">
                    </div>
                    <button type="submit" class="btn btn-primary">Обновить данные</button>
                </form>
            </div>
        </main>
    </div>
</body>
</html>