<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $bookingId = filter_input(
        INPUT_POST,
        'booking_id',
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if (!$bookingId) {
        $error = 'Gecersiz rezervasyon secimi.';
    } else {
        try {
            if ($action === 'delete') {
                $deleteStmt = $pdo->prepare('DELETE FROM bookings WHERE id = :booking_id AND user_id = :user_id');
                $deleteStmt->execute([
                    ':booking_id' => $bookingId,
                    ':user_id' => $userId,
                ]);

                if ($deleteStmt->rowCount() > 0) {
                    $message = 'Rezervasyon iptal edildi.';
                } else {
                    $error = 'Rezervasyon bulunamadi veya bu islem icin yetkiniz yok.';
                }
            } elseif ($action === 'update') {
                $newHour = filter_input(
                    INPUT_POST,
                    'new_hour',
                    FILTER_VALIDATE_INT,
                    ['options' => ['min_range' => 0, 'max_range' => 23]]
                );

                if ($newHour === false || $newHour === null) {
                    $error = 'Gecersiz saat secimi.';
                } else {
                    $bookingStmt = $pdo->prepare(
                        'SELECT pitch_id, booking_date, start_hour FROM bookings WHERE id = :booking_id AND user_id = :user_id LIMIT 1'
                    );
                    $bookingStmt->execute([
                        ':booking_id' => $bookingId,
                        ':user_id' => $userId,
                    ]);
                    $booking = $bookingStmt->fetch();

                    if (!$booking) {
                        $error = 'Rezervasyon bulunamadi veya bu islem icin yetkiniz yok.';
                    } elseif ((int) $booking['start_hour'] === (int) $newHour) {
                        $message = 'Ayni saat secildigi icin degisiklik yapilmadi.';
                    } else {
                        $conflictStmt = $pdo->prepare(
                            'SELECT id FROM bookings WHERE pitch_id = :pitch_id AND booking_date = :booking_date AND start_hour = :start_hour AND id <> :booking_id LIMIT 1'
                        );
                        $conflictStmt->execute([
                            ':pitch_id' => (int) $booking['pitch_id'],
                            ':booking_date' => $booking['booking_date'],
                            ':start_hour' => $newHour,
                            ':booking_id' => $bookingId,
                        ]);

                        if ($conflictStmt->fetch()) {
                            $error = 'Bu saat dolu. Lutfen farkli bir saat secin.';
                        } else {
                            $updateStmt = $pdo->prepare(
                                'UPDATE bookings SET start_hour = :start_hour WHERE id = :booking_id AND user_id = :user_id'
                            );
                            $updateStmt->execute([
                                ':start_hour' => $newHour,
                                ':booking_id' => $bookingId,
                                ':user_id' => $userId,
                            ]);

                            if ($updateStmt->rowCount() > 0) {
                                $message = 'Rezervasyon saati guncellendi.';
                            } else {
                                $error = 'Saat guncellenemedi.';
                            }
                        }
                    }
                }
            } else {
                $error = 'Gecersiz islem turu.';
            }
        } catch (PDOException $e) {
            $error = 'Islem sirasinda bir hata olustu.';
        }
    }
}

try {
    $listStmt = $pdo->prepare(
        'SELECT b.id, b.booking_date, b.start_hour, p.name AS pitch_name, p.location AS pitch_location
         FROM bookings b
         INNER JOIN pitches p ON p.id = b.pitch_id
         WHERE b.user_id = :user_id
         ORDER BY b.booking_date ASC, b.start_hour ASC'
    );
    $listStmt->execute([':user_id' => $userId]);
    $bookings = $listStmt->fetchAll();
} catch (PDOException $e) {
    $bookings = [];
    $error = 'Rezervasyonlar listelenemedi.';
}

function formatHourLabel($hour)
{
    return str_pad((string) $hour, 2, '0', STR_PAD_LEFT) . ':00';
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rezervasyonlarim</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="page">
        <div class="topbar">
            <h1>Rezervasyonlarim</h1>
            <nav class="topbar-links">
                <a href="index.php">Ana Sayfa</a>
                <a href="logout.php">Cikis Yap</a>
            </nav>
        </div>

        <?php if ($message !== ''): ?>
            <p class="alert-success"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <p class="alert-error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>

        <?php if (count($bookings) === 0): ?>
            <p>Henuz rezervasyonunuz yok. <a href="index.php">Saha secmek icin tiklayin</a>.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Saha</th>
                        <th>Konum</th>
                        <th>Tarih</th>
                        <th>Saat</th>
                        <th>Islemler</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $booking): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($booking['pitch_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($booking['pitch_location'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($booking['booking_date'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars(formatHourLabel((int) $booking['start_hour']), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td>
                                <div class="actions">
                                    <form method="post" action="">
                                        <input type="hidden" name="action" value="update">
                                        <input type="hidden" name="booking_id" value="<?php echo (int) $booking['id']; ?>">
                                        <select name="new_hour" aria-label="Yeni saat sec">
                                            <?php for ($hour = 0; $hour <= 23; $hour++): ?>
                                                <option value="<?php echo $hour; ?>" <?php echo ((int) $booking['start_hour'] === $hour) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars(formatHourLabel($hour), ENT_QUOTES, 'UTF-8'); ?>
                                                </option>
                                            <?php endfor; ?>
                                        </select>
                                        <button class="btn-secondary" type="submit">Saati Guncelle</button>
                                    </form>

                                    <form method="post" action="" onsubmit="return confirm('Bu rezervasyonu iptal etmek istiyor musunuz?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="booking_id" value="<?php echo (int) $booking['id']; ?>">
                                        <button class="btn-danger" type="submit">Iptal Et</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </main>
</body>
</html>
