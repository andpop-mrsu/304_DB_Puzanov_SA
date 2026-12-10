<?php
$dbPath = __DIR__ . '/carwash.db';
try {
    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo "Ошибка подключения к БД: " . $e->getMessage() . "\n";
    exit(1);
}

// Получаем список мастеров из БД
$stmt = $pdo->query("SELECT id, full_name FROM employees ORDER BY full_name");
$employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($employees)) {
    echo "В базе нет мастеров.\n";
    exit(0);
}

echo "Доступные мастера:\n";
foreach ($employees as $emp) {
    echo "  [{$emp['id']}] {$emp['full_name']}\n";
}

echo "\nВведите номер мастера (Enter — для всех): ";
$input = trim(fgets(STDIN));

$employeeId = null;
if ($input !== '') {
    if (!ctype_digit($input)) {
        echo "Ошибка: введите целое положительное число.\n";
        exit(1);
    }
    $employeeId = (int)$input;
    $check = $pdo->prepare("SELECT id FROM employees WHERE id = ?");
    $check->execute([$employeeId]);
    if (!$check->fetch()) {
        echo "Ошибка: мастер с номером {$employeeId} не найден.\n";
        exit(1);
    }
}

// Запрос с подготовленным выражением
$sql = "SELECT e.id, e.full_name, a.appointment_date, s.name AS service, a.revenue
        FROM appointments a
        JOIN employees e ON a.employee_id = e.id
        JOIN services s ON a.service_id = s.id
        WHERE a.status = 'completed'";
$params = [];
if ($employeeId !== null) {
    $sql .= " AND e.id = ?";
    $params[] = $employeeId;
}
$sql .= " ORDER BY e.full_name, a.appointment_date";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($rows)) {
    echo "\nНет выполненных работ.\n";
    exit(0);
}

// Вывод таблицы с псевдографикой
echo "\n";
echo "┌────┬──────────────────────────┬──────────────┬──────────────────────┬───────────┐\n";
echo "│ №  │ ФИО мастера              │ Дата         │ Услуга               │ Стоимость │\n";
echo "├────┼──────────────────────────┼──────────────┼──────────────────────┼───────────┤\n";
foreach ($rows as $r) {
    $num = str_pad($r['id'], 2);
    $name = mb_substr($r['full_name'], 0, 24);
    $name = $name . str_repeat(' ', 24 - mb_strlen($name));
    $date = str_pad($r['appointment_date'], 12);
    $svc = mb_substr($r['service'], 0, 20);
    $svc = $svc . str_repeat(' ', 20 - mb_strlen($svc));
    $rev = str_pad(number_format($r['revenue'], 2), 9);
    echo "│ {$num} │ {$name} │ {$date} │ {$svc} │ {$rev} │\n";
}
echo "└────┴──────────────────────────┴──────────────┴──────────────────────┴───────────┘\n";
echo "Всего записей: " . count($rows) . "\n";