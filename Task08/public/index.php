<?php
$dbPath = __DIR__ . '/../data/carwash.db';
try {
    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Ошибка подключения к БД: " . htmlspecialchars($e->getMessage()));
}

$stmt = $pdo->query("SELECT id, full_name, position, is_active FROM employees ORDER BY full_name");
$employees = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Автомойка - Список мастеров</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        h1 { color: #333; border-bottom: 2px solid #007bff; padding-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
        th { background: #007bff; color: white; }
        tr:nth-child(even) { background: #f2f2f2; }
        .btn { padding: 6px 12px; margin: 2px; text-decoration: none; border-radius: 4px; font-size: 12px; display: inline-block; }
        .btn-edit { background: #ffc107; color: #000; }
        .btn-delete { background: #dc3545; color: white; }
        .btn-schedule { background: #17a2b8; color: white; }
        .btn-works { background: #28a745; color: white; }
        .btn-add { background: #007bff; color: white; padding: 10px 20px; font-size: 14px; margin-top: 20px; }
        .btn:hover { opacity: 0.8; }
        .inactive { color: #999; font-style: italic; }
        .actions { display: flex; flex-wrap: wrap; gap: 5px; }
    </style>
</head>
<body>
<div class="container">
    <h1>Список мастеров автомойки</h1>
    
    <table>
        <thead>
            <tr>
                <th>№</th>
                <th>ФИО</th>
                <th>Должность</th>
                <th>Статус</th>
                <th>Действия</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($employees as $emp): ?>
                <tr class="<?= $emp['is_active'] ? '' : 'inactive' ?>">
                    <td><?= $emp['id'] ?></td>
                    <td><?= htmlspecialchars($emp['full_name']) ?></td>
                    <td><?= htmlspecialchars($emp['position']) ?></td>
                    <td><?= $emp['is_active'] ? 'Активен' : 'Уволен' ?></td>
                    <td class="actions">
                        <a href="master_edit.php?id=<?= $emp['id'] ?>" class="btn btn-edit">Редактировать</a>
                        <a href="master_delete.php?id=<?= $emp['id'] ?>" class="btn btn-delete">Удалить</a>
                        <a href="schedule.php?employee_id=<?= $emp['id'] ?>" class="btn btn-schedule">График</a>
                        <a href="works.php?employee_id=<?= $emp['id'] ?>" class="btn btn-works">Выполненные работы</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <div style="margin-top: 20px;">
        <a href="appointment_add.php" class="btn btn-add">Предварительная запись</a>
        <a href="master_add.php" class="btn btn-add">Добавить мастера</a>
    </div>
</div>
</body>
</html>