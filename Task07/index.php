<?php
declare(strict_types=1);

const DB_PATH = __DIR__ . '/sto.db';

function connect(string $path): PDO
{
    $pdo = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    return $pdo;
}

function getMasters(PDO $pdo): array
{
    $sql = "SELECT DISTINCT e.employee_id, e.last_name, e.first_name, e.middle_name
              FROM employees e
              JOIN completed_works cw ON cw.employee_id = e.employee_id
             ORDER BY e.last_name, e.first_name";
    return $pdo->query($sql)->fetchAll();
}

function getWorks(PDO $pdo, ?int $employeeId): array
{
    $sql = "SELECT e.employee_id,
                   e.last_name || ' ' || e.first_name ||
                       COALESCE(' ' || e.middle_name, '') AS full_name,
                   cw.work_date,
                   s.name AS service,
                   cw.quantity * cw.price_at_moment AS cost
              FROM completed_works cw
              JOIN employees e ON e.employee_id = cw.employee_id
              JOIN services  s ON s.service_id  = cw.service_id";
    $params = [];
    if ($employeeId !== null) {
        $sql .= " WHERE e.employee_id = :eid";
        $params[':eid'] = $employeeId;
    }
    $sql .= " ORDER BY e.last_name, e.first_name, cw.work_date";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// ----------------------- Обработка запроса -----------------------
$pdo = connect(DB_PATH);
$masters = getMasters($pdo);

$selectedId = null;
$error = null;

if (isset($_GET['employee_id']) && $_GET['employee_id'] !== '') {
    $raw = (string)$_GET['employee_id'];
    if (!ctype_digit($raw)) {
        $error = 'Некорректный номер мастера.';
    } else {
        $candidate = (int)$raw;
        $validIds = array_map(static fn($m) => (int)$m['employee_id'], $masters);
        if (!in_array($candidate, $validIds, true)) {
            $error = "Мастера с номером $candidate нет в списке.";
        } else {
            $selectedId = $candidate;
        }
    }
}

$works = $error === null ? getWorks($pdo, $selectedId) : [];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>СТО — оказанные услуги</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 2em; }
        h1 { font-size: 1.4em; }
        form { margin-bottom: 1em; }
        select, button { font-size: 1em; padding: 4px 8px; }
        table { border-collapse: collapse; }
        th, td { border: 1px solid #999; padding: 6px 10px; }
        th { background: #eee; }
        .error { color: #b00; font-weight: bold; }
    </style>
</head>
<body>
    <h1>Оказанные услуги мастеров СТО</h1>

    <?php if ($error !== null): ?>
        <p class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form method="get" action="">
        <label for="employee_id">Мастер:</label>
        <select name="employee_id" id="employee_id">
            <option value="">— все мастера —</option>
            <?php foreach ($masters as $m): ?>
                <option value="<?= (int)$m['employee_id'] ?>"
                    <?php if ($selectedId === (int)$m['employee_id']): ?>selected<?php endif; ?>>
                    <?= htmlspecialchars(
                        $m['last_name'] . ' ' . $m['first_name'] .
                        ($m['middle_name'] !== null ? ' ' . $m['middle_name'] : ''),
                        ENT_QUOTES, 'UTF-8'
                    ) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Показать</button>
    </form>

    <?php if ($works === [] && $error === null): ?>
        <p>Нет данных.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>№ мастера</th>
                    <th>ФИО</th>
                    <th>Дата</th>
                    <th>Услуга</th>
                    <th>Стоимость</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($works as $w): ?>
                    <tr>
                        <td><?= (int)$w['employee_id'] ?></td>
                        <td><?= htmlspecialchars($w['full_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($w['work_date'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($w['service'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= number_format((float)$w['cost'], 2, '.', ' ') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <p>Всего записей: <?= count($works) ?></p>
    <?php endif; ?>
</body>
</html>
