<?php
$dbPath = __DIR__ . '/carwash.db';
try {
    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Ошибка подключения к БД: " . htmlspecialchars($e->getMessage()));
}

$stmt = $pdo->query("SELECT id, full_name FROM employees ORDER BY full_name");
$employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

$selectedId = isset($_GET['employee_id']) && $_GET['employee_id'] !== '' 
    ? (int)$_GET['employee_id'] 
    : null;

$sql = "SELECT e.id, e.full_name, a.appointment_date, s.name AS service, a.revenue
        FROM appointments a
        JOIN employees e ON a.employee_id = e.id
        JOIN services s ON a.service_id = s.id
        WHERE a.status = 'completed'";
$params = [];
if ($selectedId !== null) {
    $sql .= " AND e.id = ?";
    $params[] = $selectedId;
}
$sql .= " ORDER BY e.full_name, a.appointment_date";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Список оказанных услуг</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 1000px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        h1 { color: #333; border-bottom: 2px solid #007bff; padding-bottom: 10px; }
        form { margin-bottom: 20px; padding: 15px; background: #f8f9fa; border-radius: 4px; }
        select, button { padding: 8px; font-size: 14px; margin-right: 10px; }
        button { background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background: #007bff; color: white; }
        tr:nth-child(even) { background: #f2f2f2; }
        .revenue { text-align: right; color: #28a745; font-weight: bold; }
    </style>
</head>
<body>
<div class="container">
    <h1>Список оказанных услуг</h1>
    <form method="get">
        <label>Мастер:</label>
        <select name="employee_id">
            <option value="">Все мастера</option>
            <?php foreach ($employees as $emp): ?>
                <option value="<?= $emp['id'] ?>" <?= $selectedId == $emp['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($emp['full_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Показать</button>
    </form>

    <?php if (empty($rows)): ?>
        <p>Нет выполненных работ<?= $selectedId ? ' для выбранного мастера' : '' ?>.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>№ мастера</th>
                    <th>ФИО мастера</th>
                    <th>Дата работы</th>
                    <th>Услуга</th>
                    <th>Стоимость</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><?= $r['id'] ?></td>
                        <td><?= htmlspecialchars($r['full_name']) ?></td>
                        <td><?= htmlspecialchars($r['appointment_date']) ?></td>
                        <td><?= htmlspecialchars($r['service']) ?></td>
                        <td class="revenue"><?= number_format($r['revenue'], 2) ?> ₽</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <p><strong>Всего записей: <?= count($rows) ?></strong></p>
    <?php endif; ?>
</div>
</body>
</html>