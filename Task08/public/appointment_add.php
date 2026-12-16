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

// Получение списков для форм
$services = $pdo->query("SELECT id, name, duration_min FROM services ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$boxes = $pdo->query("SELECT id, number FROM boxes ORDER BY number")->fetchAll(PDO::FETCH_ASSOC);
$clients = $pdo->query("SELECT id, full_name FROM clients ORDER BY full_name")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $clientId = (int)($_POST['client_id'] ?? 0);
    $serviceId = (int)($_POST['service_id'] ?? 0);
    $boxId = (int)($_POST['box_id'] ?? 0);
    $appointmentDate = $_POST['appointment_date'] ?? '';
    $startTime = $_POST['start_time'] ?? '';

    if (!$clientId || !$serviceId || !$boxId || !$appointmentDate || !$startTime) {
        $error = 'Все поля обязательны для заполнения';
    } else {
        // День недели: 1=Пн ... 7=Вс
        $dayOfWeek = (int)date('N', strtotime($appointmentDate));

        // Ищем активного мастера, который работает в этот день в нужное время
        $stmt = $pdo->prepare("
            SELECT DISTINCT e.id, e.full_name
            FROM employees e
            JOIN schedules s ON e.id = s.employee_id
            WHERE e.is_active = 1
              AND s.day_of_week = ?
              AND s.start_time <= ?
              AND s.end_time >= ?
            ORDER BY e.full_name
            LIMIT 1
        ");
        $stmt->execute([$dayOfWeek, $startTime, $startTime]);
        $employee = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($employee) {
            $ins = $pdo->prepare("
                INSERT INTO appointments (client_id, service_id, employee_id, box_id, appointment_date, start_time, status)
                VALUES (?, ?, ?, ?, ?, ?, 'planned')
            ");
            if ($ins->execute([$clientId, $serviceId, $employee['id'], $boxId, $appointmentDate, $startTime])) {
                $success = "Запись создана! Мастер: {$employee['full_name']}";
            } else {
                $error = 'Ошибка при создании записи';
            }
        } else {
            $error = 'Нет доступных мастеров в это время (проверь день недели и график)';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Предварительная запись</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        h1 { color: #333; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        select, input { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
        .btn { padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; margin-right: 10px; }
        .btn-cancel { background: #6c757d; }
        .error { color: #dc3545; background: #f8d7da; padding: 10px; border-radius: 4px; margin-bottom: 15px; }
        .success { color: #155724; background: #d4edda; padding: 10px; border-radius: 4px; margin-bottom: 15px; }
    </style>
</head>
<body>
<div class="container">
    <h1>Предварительная запись</h1>

    <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <form method="post">
        <div class="form-group">
            <label for="client_id">Клиент *</label>
            <select id="client_id" name="client_id" required>
                <option value="">-- Выберите клиента --</option>
                <?php foreach ($clients as $client): ?>
                    <option value="<?= $client['id'] ?>"><?= htmlspecialchars($client['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="service_id">Услуга *</label>
            <select id="service_id" name="service_id" required>
                <option value="">-- Выберите услугу --</option>
                <?php foreach ($services as $service): ?>
                    <option value="<?= $service['id'] ?>"><?= htmlspecialchars($service['name']) ?> (<?= $service['duration_min'] ?> мин)</option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="box_id">Бокс *</label>
            <select id="box_id" name="box_id" required>
                <option value="">-- Выберите бокс --</option>
                <?php foreach ($boxes as $box): ?>
                    <option value="<?= $box['id'] ?>">Бокс №<?= $box['number'] ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="appointment_date">Дата *</label>
            <input type="date" id="appointment_date" name="appointment_date" required>
        </div>

        <div class="form-group">
            <label for="start_time">Время начала *</label>
            <input type="time" id="start_time" name="start_time" required>
        </div>

        <button type="submit" class="btn">Создать запись</button>
        <a href="index.php" class="btn btn-cancel">Отмена</a>
    </form>
</div>
</body>
</html>