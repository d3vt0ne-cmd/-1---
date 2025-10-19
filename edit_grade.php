<?php
require 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: dashboard.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$grade_id = $_GET['id'] ?? null;

if (!$grade_id) {
    header('Location: dashboard.php');
    exit;
}

try {
    // Получаем оценку
    $stmt = $pdo->prepare("SELECT * FROM grades WHERE id = :id AND teacher_id = :teacher_id");
    $stmt->execute([':id' => $grade_id, ':teacher_id' => $user_id]);
    $grade = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$grade) {
        die('Оценка не найдена!');
    }

    // Получаем студентов
    $students = $pdo->query("SELECT id, name FROM students ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

    $errors = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $student_id = $_POST['student_id'];
        $subject = trim($_POST['subject'] ?? '');
        $grade_val = $_POST['grade'] ?? '';

        if (empty($subject)) $errors[] = 'Предмет обязателен';
        if (empty($grade_val) || !in_array($grade_val, [1,2,3,4,5])) $errors[] = 'Оценка от 1 до 5';

        if (empty($errors)) {
            $stmt = $pdo->prepare("UPDATE grades SET student_id = :student_id, subject = :subject, grade = :grade WHERE id = :id AND teacher_id = :teacher_id");
            if ($stmt->execute([':student_id' => $student_id, ':subject' => $subject, ':grade' => $grade_val, ':id' => $grade_id, ':teacher_id' => $user_id])) {
                $_SESSION['success_message'] = 'Оценка обновлена!';
                header('Location: dashboard.php');
                exit;
            } else {
                $errors[] = 'Ошибка обновления';
            }
        }
    }
} catch (PDOException $e) {
    die("Ошибка: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Изменить оценку</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style> body { background-color: #f8f9fa; min-height: 100vh; display: flex; align-items: center; } </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <h2>Изменить оценку</h2>
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Студент</label>
                        <select class="form-select" name="student_id" required>
                            <?php foreach ($students as $student): ?>
                                <option value="<?= $student['id'] ?>" <?= $student['id'] == $grade['student_id'] ? 'selected' : '' ?>><?= htmlspecialchars($student['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Предмет</label>
                        <input type="text" class="form-control" name="subject" value="<?= htmlspecialchars($grade['subject']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Оценка</label>
                        <select class="form-select" name="grade" required>
                            <?php for ($i=1; $i<=5; $i++): ?><option value="<?= $i ?>" <?= $i == $grade['grade'] ? 'selected' : '' ?>><?= $i ?></option><?php endfor; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary">Сохранить</button>
                    <a class="btn btn-secondary" href="dashboard.php">Отмена</a>
                </form>
            </div>
        </div>
    </div>
</body>
</html>