<?php
// Запусти один раз в браузере!
$host = 'localhost';
$port = '5432';
$dbname = 'test';
$username = 'postgres';
$password_db = '1452';  // Твой пароль

try {
    $dsn = "pgsql:host=$host;port=$port;dbname=$dbname";
    $pdo = new PDO($dsn, $username, $password_db);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Таблицы
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id SERIAL PRIMARY KEY,
        name TEXT NOT NULL,
        login TEXT UNIQUE NOT NULL,
        password TEXT NOT NULL,
        role TEXT NOT NULL CHECK (role IN ('admin', 'user')),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS students (
        id SERIAL PRIMARY KEY,
        user_id INTEGER NOT NULL UNIQUE,
        name TEXT NOT NULL,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS grades (
        id SERIAL PRIMARY KEY,
        student_id INTEGER NOT NULL,
        subject TEXT NOT NULL,
        grade INTEGER NOT NULL CHECK (grade BETWEEN 1 AND 5),
        teacher_id INTEGER NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
        FOREIGN KEY (teacher_id) REFERENCES users(id)
    )");

    // Тестовые данные
    $hashed_pass = password_hash('123', PASSWORD_DEFAULT);
    $pdo->exec("INSERT INTO users (name, login, password, role) VALUES ('Иван Иванов', 'student1', '$hashed_pass', 'user') ON CONFLICT (login) DO NOTHING");
    $student_id = $pdo->query("SELECT id FROM users WHERE login='student1'")->fetchColumn();
    $pdo->exec("INSERT INTO students (user_id, name) VALUES ($student_id, 'Иван Иванов') ON CONFLICT DO NOTHING");

    $pdo->exec("INSERT INTO users (name, login, password, role) VALUES ('Петр Петров', 'teacher1', '$hashed_pass', 'admin') ON CONFLICT (login) DO NOTHING");
    $teacher_id = $pdo->query("SELECT id FROM users WHERE login='teacher1'")->fetchColumn();

    $pdo->exec("INSERT INTO grades (student_id, subject, grade, teacher_id) VALUES ($student_id, 'Математика', 4, $teacher_id) ON CONFLICT DO NOTHING");

    echo "БД готова! Аккаунты: student1/123 (студент), teacher1/123 (преподаватель).";
} catch (PDOException $e) {
    die("Ошибка: " . $e->getMessage());
}
?>