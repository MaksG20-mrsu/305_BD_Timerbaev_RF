<?php
declare(strict_types=1);
require __DIR__ . '/../src/helpers.php';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>СТО — панель управления</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 2em; max-width: 800px; }
        h1 { font-size: 1.4em; }
        ul { list-style: none; padding: 0; }
        li { margin: 0.6em 0; }
        a { font-size: 1.1em; }
    </style>
</head>
<body>
    <h1>Панель управления СТО</h1>
    <ul>
        <li><a href="master_form.php">1. Добавить мастера и привязать услуги</a></li>
        <li><a href="schedule_form.php">2. Добавить график работы мастера</a></li>
        <li><a href="appointment_form.php">3. Оформить предварительную запись</a></li>
    </ul>
</body>
</html>
