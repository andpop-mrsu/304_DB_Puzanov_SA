<?php
$dbPath = __DIR__ . '/../data/carwash.db';
try {
    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Ошибка подключения к БД: " . htmlspecialchars($e->getMessage()));
}

$employeeId = (int)($_GET['employee_id'] ?? 0);
if ($employeeId <= 0) {
    header("Location: index.php");
    exit;
}

$stmt = $pdo->prepare("SELECT full_name FROM employees WHERE id = ?");
$stmt->execute([$employeeId]);
$employee = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$employee) {
    header("Location: index.php");
    exit;
}

// Обработка добавления/удаления графика
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $dayOfWeek = (int)$_POST['day_of_week'];
            $startTime = $_POST['start_time'];
            $endTime = $_POST['end_time'];
            
            $stmt = $pdo->prepare("INSERT INTO schedules (employee_id, day_of_week, start_time, end_time) VALUES (?, ?, ?, ?)");
            $stmt->execute([$employeeId, $dayOfWeek, $startTime, $endTime]);
        } elseif ($_POST['action'] === 'delete') {
            $scheduleId = (int)$_POST['schedule_id'];
            $stmt = $pdo->prepare("DELETE FROM schedules WHERE id = ? AND employee_id = ?");
            $stmt->execute([$scheduleId, $employeeId]);
        }
    }
}

// Получение графика
$stmt = $pdo->prepare("SELECT * FROM schedules WHERE employee_id = ? ORDER BY day_of_week");
$stmt->execute([$employeeId]);
$schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);

$days = ['', 'Понедельник', 'Вторник', 'Среда', 'Четверг', 'Пятница', 'Суббота', 'Воскресенье'];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>График работы - <?= htmlspecialchars($employee['full_name']) ?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        h1 { color: #333; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background: #17a2b8; color: white; }
        .btn { padding: 6px 12px; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; display: inline-block; }
        .btn-add { background: #28a745; color: white; }
        .btn-delete { background: #dc3545; color: white; }
        .btn-back { background: #6c757d; color: white; }
        .form-inline { display: flex; gap: 10px; align-items: end; margin: 20px 0; padding: 15px; background: #f8f9fa; border-radius: 4px; }
        .form-group { display: flex; flex-direction: column; }
        label { font-weight: bold; margin-bottom: 5px; }
        select, input { padding: 6px; border: 1px solid #ddd; border-radius: 4px; }
    </style>
</head>
<body>
<div class="container">
    <h1>График работы: <?= htmlspecialchars($employee['full_name']) ?></h1>
    
    <table>
        <thead>
            <tr>
                <th>День недели</th>
                <th>Начало</th>
                <th>Конец</th>
                <th>Действия</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($schedules)): ?>
                <tr><td colspan="4" style="text-align:center;">График не установлен</td></tr>
            <?php else: ?>
                <?php foreach ($schedules as $sch): ?>
                    <tr>
                        <td><?= $days[$sch['day_of_week']] ?></td>
                        <td><?= $sch['start_time'] ?></td>
                        <td><?= $sch['end_time'] ?></td>
                        <td>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="schedule_id" value="<?= $sch['id'] ?>">
                                <button type="submit" class="btn btn-delete" onclick="return confirm('Удалить?')">Удалить</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    
    <h3>Добавить рабочий день</h3>
    <form method="post" class="form-inline">
        <input type="hidden" name="action" value="add">
        <div class="form-group">
            <label>День недели</label>
            <select name="day_of_week" required>
                <?php for ($i = 1; $i <= 7; $i++): ?>
                    <option value="<?= $i ?>"><?= $days[$i] ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Начало</label>
            <input type="time" name="start_time" required value="09:00">
        </div>
        <div class="form-group">
            <label>Конец</label>
            <input type="time" name="end_time" required value="18:00">
        </div>
        <button type="submit" class="btn btn-add">Добавить</button>
    </form>
    
    <a href="index.php" class="btn btn-back">Назад к списку</a>
</div>
</body>
</html>