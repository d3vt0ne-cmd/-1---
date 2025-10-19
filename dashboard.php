<?php
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$success_message = $_SESSION['success_message'] ?? '';
unset($_SESSION['success_message']);

try {
    // Получаем оценки
    if ($role === 'user') {
        // Студент: свои оценки
        $stmt = $pdo->prepare("
            SELECT g.*, s.name as student_name 
            FROM grades g 
            JOIN students s ON g.student_id = s.id 
            WHERE s.user_id = :user_id 
            ORDER BY g.created_at DESC
        ");
        $stmt->execute([':user_id' => $user_id]);
        $grades = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $title = 'Мои оценки';
    } else {
        // Admin: свои оценки (поставленные им)
        $stmt = $pdo->prepare("
            SELECT g.*, s.name as student_name 
            FROM grades g 
            JOIN students s ON g.student_id = s.id 
            WHERE g.teacher_id = :user_id 
            ORDER BY g.created_at DESC
        ");
        $stmt->execute([':user_id' => $user_id]);
        $grades = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $title = 'Мои оценки студентов';

        // Список студентов для добавления
        $students = $pdo->query("SELECT id, name FROM students ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
    }

    // Обработка добавления (только admin)
    if ($role === 'admin' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_grade'])) {
        $student_id = $_POST['student_id'];
        $subject = trim($_POST['subject']);
        $grade = $_POST['grade'];
        $errors = [];
        if (empty($subject)) $errors[] = 'Предмет обязателен';
        if (empty($grade) || !in_array($grade, [1,2,3,4,5])) $errors[] = 'Оценка от 1 до 5';
        if (empty($errors)) {
            $stmt = $pdo->prepare("INSERT INTO grades (student_id, subject, grade, teacher_id) VALUES (:student_id, :subject, :grade, :teacher_id)");
            if ($stmt->execute([':student_id' => $student_id, ':subject' => $subject, ':grade' => $grade, ':teacher_id' => $user_id])) {
                $success_message = 'Оценка добавлена!';
                header('Location: dashboard.php');
                exit;
            } else {
                $errors[] = 'Ошибка добавления';
            }
        }
        if (!empty($errors)) $_SESSION['error_message'] = implode(', ', $errors);
    }

} catch (PDOException $e) {
    die("Ошибка: " . $e->getMessage());
}

if (isset($_GET['logout'])) {
    logout();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style> body { background-color: #f8f9fa; } </style>
</head>
<body>
    <div class="container mt-4">
        <nav class="navbar navbar-light bg-light mb-3">
            <div class="container-fluid">
                <span class="navbar-brand">Учёт оценок: <?= htmlspecialchars($_SESSION['user_name']) ?> (<?= ucfirst($role) ?>)</span>
                <a href="?logout=1" class="btn btn-outline-danger">Выход</a>
            </div>
        </nav>

        <?php if ($success_message): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success_message) ?></div>
        <?php endif; ?>
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($_SESSION['error_message']) ?></div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>

        <h2><?= $title ?></h2>

        <?php if ($role === 'admin'): ?>
            <!-- Форма добавления (как в index.php у препода) -->
            <div class="card mb-3">
                <div class="card-header">Добавить оценку</div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="add_grade" value="1">
                        <div class="row">
                            <div class="col-md-3">
                                <label class="form-label">Студент</label>
                                <select class="form-select" name="student_id" required>
                                    <option value="">Выберите</option>
                                    <?php foreach ($students as $student): ?>
                                        <option value="<?= $student['id'] ?>"><?= htmlspecialchars($student['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Предмет</label>
                                <input type="text" class="form-control" name="subject" required placeholder="Математика">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Оценка</label>
                                <select class="form-select" name="grade" required>
                                    <option value="">?</option>
                                    <?php for ($i=1; $i<=5; $i++): ?><option value="<?= $i ?>"><?= $i ?></option><?php endfor; ?>
                                </select>
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <button type="submit" class="btn btn-success">Добавить</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <!-- Таблица (как users.php у препода) -->
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>Студент</th>
                    <th>Предмет</th>
                    <th>Оценка</th>
                    <th>Дата</th>
                    <?php if ($role === 'admin'): ?><th>Действия</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($grades)): ?>
                    <tr><td colspan="<?= $role === 'admin' ? 5 : 4 ?>" class="text-center">Оценок нет.</td></tr>
                <?php else: ?>
                    <?php foreach ($grades as $grade): ?>
                        <tr>
                            <td><?= htmlspecialchars($grade['student_name']) ?></td>
                            <td><?= htmlspecialchars($grade['subject']) ?></td>
                            <td><?= $grade['grade'] ?></td>
                            <td><?= date('d.m.Y', strtotime($grade['created_at'])) ?></td>
                            <?php if ($role === 'admin'): ?>
                                <td>
                                    <a class="btn btn-warning btn-sm" href="edit_grade.php?id=<?= $grade['id'] ?>">Редактировать</a>
                                    <button class="btn btn-danger btn-sm" onclick="confirmDelete(<?= $grade['id'] ?>)">Удалить</button>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function confirmDelete(id) {
            if (confirm('Удалить оценку?')) {
                window.location.href = 'delete_grade.php?id=' + id;
            }
        }
    </script>
</body>
</html>