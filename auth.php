<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $password = trim($_POST['password'] ?? '');

    $errors = [];

    if (empty($login)) {
        $errors[] = "Введите логин";
    }

    if (empty($password)) {
        $errors[] = "Введите пароль";
    }

    if (empty($errors)) {
        try {
            $host = 'localhost';
            $dbname = 'student_grades';
            $username = 'root';
            $password_db = '';
            $dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";

            $database = new PDO($dsn, $username, $password_db);
            $database->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            $stmt = $database->prepare("SELECT * FROM users WHERE login = :login");
            $stmt->bindValue(':login', $login, PDO::PARAM_STR);
            $stmt->execute();
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_login'] = $user['login'];
                $_SESSION['user_role'] = $user['role'];
                
                if ($user['role'] === 'admin') {
                    header('Location: teacher_dashboard.php');
                } else {
                    header('Location: student_dashboard.php');
                }
                exit();
            } else {
                $errors[] = "Неверный логин или пароль";
            }
        } catch (PDOException $e) {
            $errors[] = "Ошибка базы данных: " . $e->getMessage();
        }
    }

    if (!empty($errors)) {
        $_SESSION['form_errors'] = $errors;
        header('Location: auth.php');
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход в систему</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <h1>Вход в систему</h1>
                <?php if (!empty($_SESSION['form_errors'])): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($_SESSION['form_errors'] as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php unset($_SESSION['form_errors']); ?>
                <?php endif; ?>

                <form method="POST" class="d-flex flex-column">
                    <div class="mb-2">
                        <label for="login">Логин:</label>
                        <input type="text" id="login" name="login" class="w-100 form-control" required>
                    </div>
                    <div class="mb-2">
                        <label for="password">Пароль:</label>
                        <input type="password" id="password" name="password" class="w-100 form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Войти</button>
                </form>
                <div class="mt-3">
                    <a href="index.php">Регистрация</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>