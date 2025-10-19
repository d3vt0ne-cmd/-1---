<?php
require 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: dashboard.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$grade_id = $_GET['id'] ?? null;

if ($grade_id) {
    $stmt = $pdo->prepare("DELETE FROM grades WHERE id = :id AND teacher_id = :teacher_id");
    $stmt->bindValue(':id', $grade_id, PDO::PARAM_INT);
    $stmt->bindValue(':teacher_id', $user_id, PDO::PARAM_INT);
    if ($stmt->execute()) {
        $_SESSION['success_message'] = 'Оценка удалена!';
    } else {
        $_SESSION['error_message'] = 'Ошибка удаления!';
    }
}

header('Location: dashboard.php');
exit;
?>