<?php
header('Content-Type: application/json; charset=utf-8');

include 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'error' => 'Method not allowed.',
        'busy_hours' => [],
    ]);
    exit;
}

$pitchId = filter_input(
    INPUT_GET,
    'pitch_id',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$bookingDate = trim($_GET['booking_date'] ?? '');
$date = DateTime::createFromFormat('Y-m-d', $bookingDate);
$isValidDate = $date && $date->format('Y-m-d') === $bookingDate;

if (!$pitchId || !$isValidDate) {
    http_response_code(400);
    echo json_encode([
        'error' => 'Invalid parameters.',
        'busy_hours' => [],
    ]);
    exit;
}

try {
    $stmt = $pdo->prepare(
        'SELECT start_hour FROM bookings WHERE pitch_id = :pitch_id AND booking_date = :booking_date ORDER BY start_hour ASC'
    );

    $stmt->execute([
        ':pitch_id' => $pitchId,
        ':booking_date' => $bookingDate,
    ]);

    $busyHours = [];
    while ($row = $stmt->fetch()) {
        $busyHours[] = (int) $row['start_hour'];
    }

    echo json_encode([
        'busy_hours' => $busyHours,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Database query failed.',
        'busy_hours' => [],
    ]);
}
