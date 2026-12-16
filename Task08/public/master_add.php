<?php
$dbPath = __DIR__ . '/../data/carwash.db';
try {
    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Ошибка подключения к БД: " . htmlspecialchars($e->getMessage()));
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $position = trim($_POST['position'] ?? 'Мастер');
    $salaryPercent = (float)($_POST['salary_percent'] ?? 30.0);
    
    if (empty($fullName)) {
        $error = 'ФИО обязательно для заполнения';
    } elseif ($salaryPercent < 0 || $salaryPercent > 100) {
        $error = 'Процент зарплаты должен быть от 0 до 100';
    } else {
        $stmt = $pdo->prepare("INSERT INTO employees (full_name, position, salary_percent) VALUES (?, ?, ?)");
        if ($stmt->execute([$fullName, $position, $salaryPercent])) {
            $success = 'Мастер успешно добавлен!';
            header("Location: index.php?success=1");
            exit;
        } else {
            $error = 'Ошибка при добавлении мастера';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Добавить мастера</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        h1 { color: #333; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input, select { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
        .btn { padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; margin-right: 10px; }
        .btn-cancel { background: #6c757d; }
        .error { color: #dc3545; background: #f8d7da; padding: 10px; border-radius: 4px; margin-bottom: 15px; }
        .success { color: #155724; background: #d4edda; padding: 10px; border-radius: 4px; margin-bottom: 15px; }
    </style>
</head>
<body>
<div class="container">
    <h1>Добавить мастера</h1>
    
    <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    
    <form method="post">
        <div class="form-group">
            <label for="full_name">ФИО *</label>
            <input type="text" id="full_name" name="full_name" required value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>">
        </div>
        
        <div class="form-group">
            <label for="position">Должность</label>
            <input type="text" id="position" name="position" value="<?= htmlspecialchars($_POST['position'] ?? 'Мастер') ?>">
        </div>
        
        <div class="form-group">
            <label for="salary_percent">Процент зарплаты (%)</label>
            <input type="number" id="salary_percent" name="salary_percent" min="0" max="100" step="0.1" value="<?= htmlspecialchars($_POST['salary_percent'] ?? '30.0') ?>">
        </div>
        
        <button type="submit" class="btn">Добавить</button>
        <a href="index.php" class="btn btn-cancel">Отмена</a>
    </form>
</div>
</body>
</html>