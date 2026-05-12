<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];
$pitchId = filter_input(
    INPUT_POST,
    'pitch_id',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);
$bookingDate = trim($_POST['date'] ?? '');
$hour = filter_input(
    INPUT_POST,
    'hour',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 0, 'max_range' => 23]]
);

$dateObject = DateTime::createFromFormat('Y-m-d', $bookingDate);
$isValidDate = $dateObject && $dateObject->format('Y-m-d') === $bookingDate;

if (!$pitchId || !$isValidDate || $hour === false || $hour === null) {
    header('Location: index.php');
    exit;
}

try {
    $checkStmt = $pdo->prepare(
        'SELECT id FROM bookings WHERE pitch_id = :pitch_id AND booking_date = :booking_date AND start_hour = :start_hour LIMIT 1'
    );
    $checkStmt->execute([
        ':pitch_id' => $pitchId,
        ':booking_date' => $bookingDate,
        ':start_hour' => $hour,
    ]);

    if ($checkStmt->fetch()) {
        header('Location: index.php');
        exit;
    }

    $insertStmt = $pdo->prepare(
        'INSERT INTO bookings (user_id, pitch_id, booking_date, start_hour) VALUES (:user_id, :pitch_id, :booking_date, :start_hour)'
    );
    $insertStmt->execute([
        ':user_id' => $userId,
        ':pitch_id' => $pitchId,
        ':booking_date' => $bookingDate,
        ':start_hour' => $hour,
    ]);

    header('Location: my_bookings.php');
    exit;
} catch (PDOException $e) {
    http_response_code(500);
    echo 'Reservation could not be completed.';
}
