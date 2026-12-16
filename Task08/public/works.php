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

$stmt = $pdo->prepare("
    SELECT a.appointment_date, a.start_time, s.name AS service, a.revenue, a.status
    FROM appointments a
    JOIN services s ON a.service_id = s.id
    WHERE a.employee_id = ? AND a.status = 'completed'
    ORDER BY a.appointment_date DESC, a.start_time DESC
");
$stmt->execute([$employeeId]);
$works = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalRevenue = array_sum(array_column($works, 'revenue'));
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Выполненные работы - <?= htmlspecialchars($employee['full_name']) ?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        h1 { color: #333; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background: #28a745; color: white; }
        .revenue { text-align: right; color: #28a745; font-weight: bold; }
        .total { font-size: 18px; font-weight: bold; margin-top: 20px; padding: 15px; background: #d4edda; border-radius: 4px; }
        .btn-back { padding: 10px 20px; background: #6c757d; color: white; border: none; border-radius: 4px; text-decoration: none; display: inline-block; }
        .no-data { text-align: center; padding: 40px; color: #666; }
    </style>
</head>
<body>
<div class="container">
    <h1>Выполненные работы: <?= htmlspecialchars($employee['full_name']) ?></h1>
    
    <?php if (empty($works)): ?>
        <div class="no-data">Нет выполненных работ</div>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Дата</th>
                    <th>Время</th>
                    <th>Услуга</th>
                    <th>Стоимость</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($works as $work): ?>
                    <tr>
                        <td><?= htmlspecialchars($work['appointment_date']) ?></td>
                        <td><?= htmlspecialchars($work['start_time']) ?></td>
                        <td><?= htmlspecialchars($work['service']) ?></td>
                        <td class="revenue"><?= number_format($work['revenue'], 2) ?> ₽</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <div class="total">
            Общая выручка: <?= number_format($totalRevenue, 2) ?> ₽
        </div>
    <?php endif; ?>
    
    <br>
    <a href="index.php" class="btn-back">Назад к списку</a>
</div>
</body>
</html>