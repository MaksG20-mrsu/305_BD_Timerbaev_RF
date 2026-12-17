<?php
declare(strict_types=1);
require __DIR__ . '/../src/db.php';

header('Content-Type: application/json; charset=utf-8');

$pdo = getPdo();
$action = $_GET['action'] ?? '';

try {
    if ($action === 'masters') {
        $serviceId = (int)($_GET['service_id'] ?? 0);
        if ($serviceId <= 0) {
            echo json_encode(['error' => 'service_id required']);
            exit;
        }
        $stmt = $pdo->prepare(
            "SELECT e.employee_id AS id,
                    e.last_name || ' ' || e.first_name ||
                        COALESCE(' ' || e.middle_name, '') AS name
               FROM employee_services es
               JOIN employees e ON e.employee_id = es.employee_id
              WHERE es.service_id = :sid AND e.is_active = 1
              ORDER BY e.last_name, e.first_name"
        );
        $stmt->execute([':sid' => $serviceId]);
        echo json_encode($stmt->fetchAll(), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'slots') {
        $employeeId = (int)($_GET['employee_id'] ?? 0);
        $date       = (string)($_GET['date'] ?? '');
        if ($employeeId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            echo json_encode(['error' => 'employee_id and date required']);
            exit;
        }
        $weekday = (int)date('N', strtotime($date)); // 1=Пн ... 7=Вс

        // График мастера на этот день недели
        $sch = $pdo->prepare(
            "SELECT start_time, end_time FROM work_schedules
              WHERE employee_id = :eid AND weekday = :wd"
        );
        $sch->execute([':eid' => $employeeId, ':wd' => $weekday]);
        $schedules = $sch->fetchAll();

        if (!$schedules) {
            echo json_encode([], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // Уже занятые интервалы в этот день
        $busyStmt = $pdo->prepare(
            "SELECT scheduled_at FROM appointments
              WHERE employee_id = :eid
                AND date(scheduled_at) = :d
                AND status IN ('planned', 'done')"
        );
        $busyStmt->execute([':eid' => $employeeId, ':d' => $date]);
        $busy = array_map(
            static fn($r) => substr($r['scheduled_at'], 11, 5),
            $busyStmt->fetchAll()
        );

        // Генерируем слоты по 30 минут
        $slots = [];
        foreach ($schedules as $s) {
            $start = strtotime($date . ' ' . $s['start_time']);
            $end   = strtotime($date . ' ' . $s['end_time']);
            for ($t = $start; $t < $end; $t += 1800) {
                $hm = date('H:i', $t);
                if (!in_array($hm, $busy, true)) {
                    $slots[] = $hm;
                }
            }
        }
        echo json_encode(array_values(array_unique($slots)), JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode(['error' => 'unknown action']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
