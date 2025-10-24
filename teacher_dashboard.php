<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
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

    // Получаем всех студентов
    $stmt = $database->query("SELECT * FROM users WHERE role = 'user' ORDER BY name");
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Получаем оценки, которые выставил этот преподаватель
    $stmt = $database->prepare("
        SELECT g.*, s.name as student_name 
        FROM grades g 
        JOIN users s ON g.student_id = s.id 
        WHERE g.teacher_id = :teacher_id 
        ORDER BY g.created_at DESC
    ");
    $stmt->bindValue(':teacher_id', $_SESSION['user_id'], PDO::PARAM_INT);
    $stmt->execute();
    $grades = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Обработка добавления оценки
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_grade'])) {
        $student_id = $_POST['student_id'];
        $subject = trim($_POST['subject']);
        $grade = $_POST['grade'];

        if ($student_id && $subject && $grade >= 1 && $grade <= 5) {
            $stmt = $database->prepare("
                INSERT INTO grades (student_id, teacher_id, subject, grade) 
                VALUES (:student_id, :teacher_id, :subject, :grade)
            ");
            $stmt->bindValue(':student_id', $student_id, PDO::PARAM_INT);
            $stmt->bindValue(':teacher_id', $_SESSION['user_id'], PDO::PARAM_INT);
            $stmt->bindValue(':subject', $subject, PDO::PARAM_STR);
            $stmt->bindValue(':grade', $grade, PDO::PARAM_INT);
            $stmt->execute();

            header('Location: teacher_dashboard.php');
            exit();
        }
    }

    // Обработка удаления оценки
    if (isset($_GET['delete_grade'])) {
        $grade_id = $_GET['delete_grade'];
        $stmt = $database->prepare("DELETE FROM grades WHERE id = :id AND teacher_id = :teacher_id");
        $stmt->bindValue(':id', $grade_id, PDO::PARAM_INT);
        $stmt->bindValue(':teacher_id', $_SESSION['user_id'], PDO::PARAM_INT);
        $stmt->execute();

        header('Location: teacher_dashboard.php');
        exit();
    }

} catch (PDOException $e) {
    die("Ошибка подключения к базе данных: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Панель преподавателя</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Панель преподавателя</h1>
            <div>
                <span class="me-3">Привет, <?= htmlspecialchars($_SESSION['user_name']) ?></span>
                <a href="logout.php" class="btn btn-outline-danger">Выйти</a>
            </div>
        </div>

        <!-- Форма добавления оценки -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Добавить оценку</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row">
                        <div class="col-md-3">
                            <select name="student_id" class="form-select" required>
                                <option value="">Выберите студента</option>
                                <?php foreach ($students as $student): ?>
                                    <option value="<?= $student['id'] ?>"><?= htmlspecialchars($student['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <input type="text" name="subject" class="form-control" placeholder="Предмет" required>
                        </div>
                        <div class="col-md-2">
                            <select name="grade" class="form-select" required>
                                <option value="">Оценка</option>
                                <option value="5">5</option>
                                <option value="4">4</option>
                                <option value="3">3</option>
                                <option value="2">2</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" name="add_grade" class="btn btn-primary">Добавить оценку</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Список оценок -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Выставленные оценки</h5>
            </div>
            <div class="card-body">
                <?php if (empty($grades)): ?>
                    <p class="text-muted">Вы еще не выставили ни одной оценки.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Студент</th>
                                    <th>Предмет</th>
                                    <th>Оценка</th>
                                    <th>Дата</th>
                                    <th>Действия</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($grades as $grade): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($grade['student_name']) ?></td>
                                        <td><?= htmlspecialchars($grade['subject']) ?></td>
                                        <td>
                                            <span class="badge bg-<?= $grade['grade'] >= 4 ? 'success' : ($grade['grade'] == 3 ? 'warning' : 'danger') ?>">
                                                <?= $grade['grade'] ?>
                                            </span>
                                        </td>
                                        <td><?= date('d.m.Y H:i', strtotime($grade['created_at'])) ?></td>
                                        <td>
                                            <a href="edit_grade.php?id=<?= $grade['id'] ?>" class="btn btn-sm btn-warning">Изменить</a>
                                            <a href="teacher_dashboard.php?delete_grade=<?= $grade['id'] ?>" 
                                               class="btn btn-sm btn-danger" 
                                               onclick="return confirm('Удалить эту оценку?')">Удалить</a>
                                        </td>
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