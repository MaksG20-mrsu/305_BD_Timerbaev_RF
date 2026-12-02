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

function pad(string $s, int $width): string
{
    $len = mb_strlen($s, 'UTF-8');
    return $s . str_repeat(' ', max(0, $width - $len));
}

function renderTable(array $rows): void
{
    $cols = [
        ['key' => 'employee_id', 'title' => '№ мастера', 'width' => 10],
        ['key' => 'full_name',   'title' => 'ФИО',        'width' => 30],
        ['key' => 'work_date',   'title' => 'Дата',       'width' => 12],
        ['key' => 'service',     'title' => 'Услуга',     'width' => 30],
        ['key' => 'cost',        'title' => 'Стоимость',  'width' => 10],
    ];
    $line = '+';
    foreach ($cols as $c) { $line .= str_repeat('-', $c['width'] + 2) . '+'; }
    echo $line . PHP_EOL;
    echo '|';
    foreach ($cols as $c) { echo ' ' . pad($c['title'], $c['width']) . ' |'; }
    echo PHP_EOL . $line . PHP_EOL;
    foreach ($rows as $r) {
        echo '|';
        foreach ($cols as $c) {
            $val = (string)$r[$c['key']];
            if ($c['key'] === 'cost') { $val = number_format((float)$r['cost'], 2, '.', ' '); }
            echo ' ' . pad($val, $c['width']) . ' |';
        }
        echo PHP_EOL;
    }
    echo $line . PHP_EOL;
    echo 'Всего записей: ' . count($rows) . PHP_EOL;
}

try {
    $pdo = connect(DB_PATH);
} catch (PDOException $e) {
    fwrite(STDERR, 'Ошибка подключения к БД: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

$masters = getMasters($pdo);
if (!$masters) {
    echo 'В базе нет выполненных работ.' . PHP_EOL;
    exit(0);
}

echo 'Доступные мастера:' . PHP_EOL;
foreach ($masters as $m) {
    printf("  %d — %s %s %s\n", $m['employee_id'], $m['last_name'], $m['first_name'], $m['middle_name'] ?? '');
}
echo PHP_EOL . 'Введите номер мастера для фильтрации или нажмите Enter для вывода по всем: ';

$input = trim((string)fgets(STDIN));
$employeeId = null;
if ($input !== '') {
    if (!ctype_digit($input)) {
        fwrite(STDERR, 'Ошибка: номер мастера должен быть целым положительным числом.' . PHP_EOL);
        exit(2);
    }
    $candidate = (int)$input;
    $validIds = array_map(static fn($m) => (int)$m['employee_id'], $masters);
    if (!in_array($candidate, $validIds, true)) {
        fwrite(STDERR, "Ошибка: мастера с номером $candidate нет в списке." . PHP_EOL);
        exit(2);
    }
    $employeeId = $candidate;
}

$works = getWorks($pdo, $employeeId);
renderTable($works);
