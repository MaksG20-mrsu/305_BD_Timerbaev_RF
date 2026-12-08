<?php
declare(strict_types=1);
require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/helpers.php';

$pdo = getPdo();
$errors = [];
$success = null;

$positions = $pdo->query("SELECT position_id, title FROM positions ORDER BY title")->fetchAll();
$services  = $pdo->query("SELECT service_id, name FROM services ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $positionId = (int)($_POST['position_id'] ?? 0);
    $lastName   = trim((string)($_POST['last_name'] ?? ''));
    $firstName  = trim((string)($_POST['first_name'] ?? ''));
    $middleName = trim((string)($_POST['middle_name'] ?? ''));
    $phone      = trim((string)($_POST['phone'] ?? ''));
    $percent    = (float)($_POST['salary_percent'] ?? 30);
    $serviceIds = array_map('intval', $_POST['services'] ?? []);

    if ($lastName === '')   { $errors[] = 'Введите фамилию.'; }
    if ($firstName === '')  { $errors[] = 'Введите имя.'; }
    if ($percent < 0 || $percent > 100) { $errors[] = 'Процент должен быть от 0 до 100.'; }
    if ($positionId <= 0)   { $errors[] = 'Выберите должность.'; }
    if (!$serviceIds)       { $errors[] = 'Выберите хотя бы одну услугу.'; }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                "INSERT INTO employees
                    (position_id, last_name, first_name, middle_name, phone, salary_percent, is_active)
                 VALUES (:pid, :ln, :fn, :mn, :ph, :pct, 1)"
            );
            $stmt->execute([
                ':pid' => $positionId,
                ':ln'  => $lastName,
                ':fn'  => $firstName,
                ':mn'  => $middleName !== '' ? $middleName : null,
                ':ph'  => $phone !== '' ? $phone : null,
                ':pct' => $percent,
            ]);
            $employeeId = (int)$pdo->lastInsertId();

            $ins = $pdo->prepare(
                "INSERT INTO employee_services (employee_id, service_id) VALUES (:eid, :sid)"
            );
            foreach ($serviceIds as $sid) {
                $ins->execute([':eid' => $employeeId, ':sid' => $sid]);
            }
            $pdo->commit();
            $success = "Мастер добавлен (id=$employeeId), услуг привязано: " . count($serviceIds) . '.';
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors[] = 'Ошибка сохранения: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Добавление мастера</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 2em; max-width: 700px; }
        label { display: block; margin-top: 0.7em; }
        input[type=text], input[type=number], select { width: 100%; padding: 4px; box-sizing: border-box; }
        .services { border: 1px solid #ccc; padding: 0.5em; margin-top: 0.3em; }
        .services label { display: block; margin: 0.2em 0; }
        .error { color: #b00; }
        .success { color: #070; font-weight: bold; }
        button { margin-top: 1em; padding: 6px 14px; }
        a.back { display: inline-block; margin-top: 1em; }
    </style>
</head>
<body>
    <h1>Добавление мастера и привязка услуг</h1>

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
        <label>Должность
            <select name="position_id" required>
                <option value="">— выберите —</option>
                <?php foreach ($positions as $p): ?>
                    <option value="<?= (int)$p['position_id'] ?>"
                        <?php if ((int)($_POST['position_id'] ?? 0) === (int)$p['position_id']): ?>selected<?php endif; ?>>
                        <?= h($p['title']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Фамилия <input type="text" name="last_name" value="<?= h($_POST['last_name'] ?? '') ?>" required></label>
        <label>Имя <input type="text" name="first_name" value="<?= h($_POST['first_name'] ?? '') ?>" required></label>
        <label>Отчество <input type="text" name="middle_name" value="<?= h($_POST['middle_name'] ?? '') ?>"></label>
        <label>Телефон <input type="text" name="phone" value="<?= h($_POST['phone'] ?? '') ?>"></label>
        <label>Процент от выручки <input type="number" name="salary_percent" min="0" max="100" step="0.1" value="<?= h($_POST['salary_percent'] ?? '30') ?>" required></label>

        <label>Услуги, которые оказывает мастер:</label>
        <div class="services">
            <?php foreach ($services as $s): ?>
                <?php $checked = in_array((int)$s['service_id'], array_map('intval', $_POST['services'] ?? []), true); ?>
                <label>
                    <input type="checkbox" name="services[]" value="<?= (int)$s['service_id'] ?>"
                        <?php if ($checked): ?>checked<?php endif; ?>>
                    <?= h($s['name']) ?>
                </label>
            <?php endforeach; ?>
        </div>

        <button type="submit">Сохранить</button>
    </form>

    <a class="back" href="index.php">← На главную</a>
</body>
</html>
