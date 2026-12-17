<?php
declare(strict_types=1);
require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/helpers.php';

$pdo = getPdo();
$errors = [];
$success = null;

$employees = $pdo->query(
    "SELECT employee_id, last_name, first_name, middle_name
       FROM employees WHERE is_active = 1
      ORDER BY last_name, first_name"
)->fetchAll();

$weekdays = [
    1 => 'Понедельник', 2 => 'Вторник', 3 => 'Среда', 4 => 'Четверг',
    5 => 'Пятница', 6 => 'Суббота', 7 => 'Воскресенье',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $employeeId = (int)($_POST['employee_id'] ?? 0);
    $weekday    = (int)($_POST['weekday'] ?? 0);
    $start      = trim((string)($_POST['start_time'] ?? ''));
    $end        = trim((string)($_POST['end_time'] ?? ''));

    if ($employeeId <= 0)                    { $errors[] = 'Выберите мастера.'; }
    if ($weekday < 1 || $weekday > 7)        { $errors[] = 'Выберите день недели.'; }
    if (!preg_match('/^\d{2}:\d{2}$/', $start)) { $errors[] = 'Неверное время начала.'; }
    if (!preg_match('/^\d{2}:\d{2}$/', $end))   { $errors[] = 'Неверное время окончания.'; }
    if (!$errors && $end <= $start)          { $errors[] = 'Время окончания должно быть больше начала.'; }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO work_schedules (employee_id, weekday, start_time, end_time)
                 VALUES (:eid, :wd, :st, :en)"
            );
            $stmt->execute([
                ':eid' => $employeeId,
                ':wd'  => $weekday,
                ':st'  => $start,
                ':en'  => $end,
            ]);
            $success = 'Запись графика добавлена.';
        } catch (Throwable $e) {
            $errors[] = 'Ошибка сохранения: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>График работы мастера</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 2em; max-width: 600px; }
        label { display: block; margin-top: 0.7em; }
        input, select { width: 100%; padding: 4px; box-sizing: border-box; }
        .error { color: #b00; }
        .success { color: #070; font-weight: bold; }
        button { margin-top: 1em; padding: 6px 14px; }
        a.back { display: inline-block; margin-top: 1em; }
    </style>
</head>
<body>
    <h1>Добавление графика работы мастера</h1>

    <?php if ($success !== null): ?>
        <p class="success"><?= h($success) ?></p>
    <?php endif; ?>

    <?php if ($errors): ?>
        <ul class="error">
            <?php foreach ($errors as $e): ?>
                <li><?= h($e) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="post" action="">
        <label>Мастер
            <select name="employee_id" required>
                <option value="">— выберите —</option>
                <?php foreach ($employees as $emp): ?>
                    <option value="<?= (int)$emp['employee_id'] ?>"
                        <?php if ((int)($_POST['employee_id'] ?? 0) === (int)$emp['employee_id']): ?>selected<?php endif; ?>>
                        <?= h($emp['last_name'] . ' ' . $emp['first_name'] . ($emp['middle_name'] ? ' ' . $emp['middle_name'] : '')) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>День недели
            <select name="weekday" required>
                <option value="">— выберите —</option>
                <?php foreach ($weekdays as $num => $name): ?>
                    <option value="<?= $num ?>"
                        <?php if ((int)($_POST['weekday'] ?? 0) === $num): ?>selected<?php endif; ?>>
                        <?= h($name) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Начало <input type="time" name="start_time" value="<?= h($_POST['start_time'] ?? '09:00') ?>" required></label>
        <label>Окончание <input type="time" name="end_time" value="<?= h($_POST['end_time'] ?? '18:00') ?>" required></label>

        <button type="submit">Сохранить</button>
    </form>

    <a class="back" href="index.php">← На главную</a>
</body>
</html>
