<?php
declare(strict_types=1);
require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/helpers.php';

$pdo = getPdo();
$errors = [];
$success = null;

$services = $pdo->query("SELECT service_id, name FROM services ORDER BY name")->fetchAll();
$clients  = $pdo->query("SELECT client_id, last_name, first_name FROM clients ORDER BY last_name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $serviceId  = (int)($_POST['service_id'] ?? 0);
    $employeeId = (int)($_POST['employee_id'] ?? 0);
    $clientId   = (int)($_POST['client_id'] ?? 0);
    $date       = trim((string)($_POST['date'] ?? ''));
    $time       = trim((string)($_POST['time'] ?? ''));

    if ($serviceId <= 0)                       { $errors[] = 'Выберите услугу.'; }
    if ($employeeId <= 0)                      { $errors[] = 'Выберите мастера.'; }
    if ($clientId <= 0)                        { $errors[] = 'Выберите клиента.'; }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) { $errors[] = 'Выберите дату.'; }
    if (!preg_match('/^\d{2}:\d{2}$/', $time))       { $errors[] = 'Выберите время.'; }

    if (!$errors) {
        // Проверяем, что мастер действительно оказывает услугу
        $check = $pdo->prepare(
            "SELECT 1 FROM employee_services WHERE employee_id = :eid AND service_id = :sid"
        );
        $check->execute([':eid' => $employeeId, ':sid' => $serviceId]);
        if (!$check->fetchColumn()) {
            $errors[] = 'Выбранный мастер не оказывает эту услугу.';
        }
    }

    if (!$errors) {
        try {
            $scheduledAt = $date . ' ' . $time;
            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                "INSERT INTO appointments (client_id, employee_id, scheduled_at, status)
                 VALUES (:cid, :eid, :sat, 'planned')"
            );
            $stmt->execute([
                ':cid' => $clientId,
                ':eid' => $employeeId,
                ':sat' => $scheduledAt,
            ]);
            $appointmentId = (int)$pdo->lastInsertId();

            $ins = $pdo->prepare(
                "INSERT INTO appointment_services (appointment_id, service_id, quantity)
                 VALUES (:aid, :sid, 1)"
            );
            $ins->execute([':aid' => $appointmentId, ':sid' => $serviceId]);

            $pdo->commit();
            $success = "Запись создана (id=$appointmentId) на $scheduledAt.";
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
    <title>Предварительная запись</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 2em; max-width: 600px; }
        label { display: block; margin-top: 0.7em; }
        input, select { width: 100%; padding: 4px; box-sizing: border-box; }
        .error { color: #b00; }
        .success { color: #070; font-weight: bold; }
        button { margin-top: 1em; padding: 6px 14px; }
        a.back { display: inline-block; margin-top: 1em; }
        .hint { color: #666; font-size: 0.9em; }
    </style>
</head>
<body>
    <h1>Предварительная запись к мастеру</h1>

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

    <form method="post" action="" id="appointment-form">
        <label>Клиент
            <select name="client_id" required>
                <option value="">— выберите —</option>
                <?php foreach ($clients as $c): ?>
                    <option value="<?= (int)$c['client_id'] ?>"
                        <?php if ((int)($_POST['client_id'] ?? 0) === (int)$c['client_id']): ?>selected<?php endif; ?>>
                        <?= h($c['last_name'] . ' ' . $c['first_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>1. Услуга
            <select name="service_id" id="service_id" required>
                <option value="">— выберите —</option>
                <?php foreach ($services as $s): ?>
                    <option value="<?= (int)$s['service_id'] ?>"
                        <?php if ((int)($_POST['service_id'] ?? 0) === (int)$s['service_id']): ?>selected<?php endif; ?>>
                        <?= h($s['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>2. Мастер <span class="hint">(доступны только мастера, оказывающие выбранную услугу)</span>
            <select name="employee_id" id="employee_id" required>
                <option value="">— сначала выберите услугу —</option>
            </select>
        </label>

        <label>3. Дата
            <input type="date" name="date" id="date" value="<?= h($_POST['date'] ?? '') ?>" required>
        </label>

        <label>4. Время
            <select name="time" id="time" required>
                <option value="">— сначала выберите мастера и дату —</option>
            </select>
        </label>

        <button type="submit">Записать</button>
    </form>

    <a class="back" href="index.php">← На главную</a>

    <script>
    (function () {
        const serviceSel = document.getElementById('service_id');
        const employeeSel = document.getElementById('employee_id');
        const dateInput = document.getElementById('date');
        const timeSel = document.getElementById('time');

        const prevEmployee = <?= json_encode((int)($_POST['employee_id'] ?? 0)) ?>;
        const prevTime = <?= json_encode((string)($_POST['time'] ?? '')) ?>;

        async function loadMasters() {
            employeeSel.innerHTML = '<option value="">— загрузка… —</option>';
            timeSel.innerHTML = '<option value="">— сначала выберите мастера и дату —</option>';
            const sid = serviceSel.value;
            if (!sid) {
                employeeSel.innerHTML = '<option value="">— сначала выберите услугу —</option>';
                return;
            }
            const res = await fetch('api.php?action=masters&service_id=' + encodeURIComponent(sid));
            const data = await res.json();
            employeeSel.innerHTML = '<option value="">— выберите —</option>';
            data.forEach(m => {
                const o = document.createElement('option');
                o.value = m.id;
                o.textContent = m.name;
                if (prevEmployee && m.id === prevEmployee) o.selected = true;
                employeeSel.appendChild(o);
            });
            if (employeeSel.value) loadSlots();
        }

        async function loadSlots() {
            timeSel.innerHTML = '<option value="">— загрузка… —</option>';
            const eid = employeeSel.value;
            const d = dateInput.value;
            if (!eid || !d) {
                timeSel.innerHTML = '<option value="">— сначала выберите мастера и дату —</option>';
                return;
            }
            const res = await fetch('api.php?action=slots&employee_id=' + encodeURIComponent(eid) + '&date=' + encodeURIComponent(d));
            const data = await res.json();
            if (!data.length) {
                timeSel.innerHTML = '<option value="">— нет свободных слотов —</option>';
                return;
            }
            timeSel.innerHTML = '<option value="">— выберите —</option>';
            data.forEach(t => {
                const o = document.createElement('option');
                o.value = t;
                o.textContent = t;
                if (prevTime && t === prevTime) o.selected = true;
                timeSel.appendChild(o);
            });
        }

        serviceSel.addEventListener('change', loadMasters);
        employeeSel.addEventListener('change', loadSlots);
        dateInput.addEventListener('change', loadSlots);

        if (serviceSel.value) loadMasters();
    })();
    </script>
</body>
</html>
