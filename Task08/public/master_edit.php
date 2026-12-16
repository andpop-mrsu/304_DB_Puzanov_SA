<?php
$dbPath = __DIR__ . '/../data/carwash.db';
try {
    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Ошибка подключения к БД: " . htmlspecialchars($e->getMessage()));
}

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header("Location: index.php");
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM employees WHERE id = ?");
$stmt->execute([$id]);
$employee = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$employee) {
    header("Location: index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $position = trim($_POST['position'] ?? 'Мастер');
    $salaryPercent = (float)($_POST['salary_percent'] ?? 30.0);
    $isActive = (int)($_POST['is_active'] ?? 1);
    
    if (empty($fullName)) {
        $error = 'ФИО обязательно для заполнения';
    } elseif ($salaryPercent < 0 || $salaryPercent > 100) {
        $error = 'Процент зарплаты должен быть от 0 до 100';
    } else {
        $stmt = $pdo->prepare("UPDATE employees SET full_name=?, position=?, salary_percent=?, is_active=? WHERE id=?");
        if ($stmt->execute([$fullName, $position, $salaryPercent, $isActive, $id])) {
            header("Location: index.php?updated=1");
            exit;
        } else {
            $error = 'Ошибка при обновлении';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Редактировать мастера</title>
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
        .checkbox-group { display: flex; align-items: center; gap: 10px; }
        .checkbox-group input { width: auto; }
    </style>
</head>
<body>
<div class="container">
    <h1>Редактировать мастера</h1>
    
    <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <form method="post">
        <div class="form-group">
            <label for="full_name">ФИО *</label>
            <input type="text" id="full_name" name="full_name" required value="<?= htmlspecialchars($employee['full_name']) ?>">
        </div>
        
        <div class="form-group">
            <label for="position">Должность</label>
            <input type="text" id="position" name="position" value="<?= htmlspecialchars($employee['position']) ?>">
        </div>
        
        <div class="form-group">
            <label for="salary_percent">Процент зарплаты (%)</label>
            <input type="number" id="salary_percent" name="salary_percent" min="0" max="100" step="0.1" value="<?= $employee['salary_percent'] ?>">
        </div>
        
        <div class="form-group checkbox-group">
            <input type="checkbox" id="is_active" name="is_active" value="1" <?= $employee['is_active'] ? 'checked' : '' ?>>
            <label for="is_active">Активен</label>
        </div>
        
        <button type="submit" class="btn">Сохранить</button>
        <a href="index.php" class="btn btn-cancel">Отмена</a>
    </form>
</div>
</body>
</html>