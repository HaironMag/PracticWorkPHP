<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'user') {
    header('Location: auth.php');
    exit();
}

try {
    $host = 'localhost';
    $dbname = 'student_grades';
    $username = 'root';
    $password_db = '';
    $dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";

    $database = new PDO($dsn, $username, $password_db);
    $database->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Получаем оценки только этого студента
    $stmt = $database->prepare("
        SELECT g.*, u.name as teacher_name 
        FROM grades g 
        JOIN users u ON g.teacher_id = u.id 
        WHERE g.student_id = :student_id 
        ORDER BY g.created_at DESC
    ");
    $stmt->bindValue(':student_id', $_SESSION['user_id'], PDO::PARAM_INT);
    $stmt->execute();
    $grades = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Ошибка подключения к базе данных: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Мои оценки</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Мои оценки</h1>
            <div>
                <span class="me-3">Привет, <?= htmlspecialchars($_SESSION['user_name']) ?></span>
                <a href="logout.php" class="btn btn-outline-danger">Выйти</a>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <?php if (empty($grades)): ?>
                    <p class="text-muted">У вас пока нет оценок.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Предмет</th>
                                    <th>Оценка</th>
                                    <th>Преподаватель</th>
                                    <th>Дата</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($grades as $grade): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($grade['subject']) ?></td>
                                        <td>
                                            <span class="badge bg-<?= $grade['grade'] >= 4 ? 'success' : ($grade['grade'] == 3 ? 'warning' : 'danger') ?>">
                                                <?= $grade['grade'] ?>
                                            </span>
                                        </td>
                                        <td><?= htmlspecialchars($grade['teacher_name']) ?></td>
                                        <td><?= date('d.m.Y H:i', strtotime($grade['created_at'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>