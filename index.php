<?php
session_start();
include 'db.php';

$isLoggedIn = isset($_SESSION['user_id']);
$username = $_SESSION['username'] ?? '';

try {
    $stmt = $pdo->query('SELECT id, name, location, price_per_hour FROM pitches ORDER BY id ASC');
    $pitches = $stmt->fetchAll();
} catch (PDOException $e) {
    die('Sahalar yuklenemedi.');
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hali Saha Rezervasyon</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="page">
        <div class="topbar">
            <div>
                <h1>Hali Saha Rezervasyon</h1>
                <?php if ($isLoggedIn): ?>
                    <p>Hos geldin, <?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>.</p>
                <?php else: ?>
                    <p>Rezervasyon icin giris yapman gerekir.</p>
                <?php endif; ?>
            </div>
            <nav class="topbar-links">
                <a href="index.php">Ana Sayfa</a>
                <?php if ($isLoggedIn): ?>
                    <a href="my_bookings.php">Rezervasyonlarim</a>
                    <a href="logout.php">Cikis Yap</a>
                <?php else: ?>
                    <a href="login.php">Giris Yap</a>
                    <a href="register.php">Kayit Ol</a>
                <?php endif; ?>
            </nav>
        </div>

        <div class="controls">
            <div>
                <label for="pitchSelect">Saha</label>
                <select id="pitchSelect" name="pitch_id">
                    <option value="">Saha secin</option>
                    <?php foreach ($pitches as $pitch): ?>
                        <option value="<?php echo (int) $pitch['id']; ?>">
                            <?php
                            echo htmlspecialchars(
                                $pitch['name'] . ' - ' . $pitch['location'] . ' (' . number_format((float) $pitch['price_per_hour'], 2) . ' TL/saat)',
                                ENT_QUOTES,
                                'UTF-8'
                            );
                            ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="bookingDate">Tarih</label>
                <input type="date" id="bookingDate" name="booking_date" min="<?php echo date('Y-m-d'); ?>">
            </div>
        </div>

        <div class="slot-legend">
            <span class="legend-item"><span class="legend-dot open"></span> Bos saat (aktif)</span>
            <span class="legend-item"><span class="legend-dot busy"></span> Dolu saat (pasif)</span>
        </div>

        <p id="status" class="status">Saha ve tarih secin.</p>
        <div id="slotGrid" class="slot-grid"></div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var pitchSelect = document.getElementById('pitchSelect');
            var bookingDate = document.getElementById('bookingDate');
            var statusEl = document.getElementById('status');
            var slotGridEl = document.getElementById('slotGrid');

            var allHours = [];
            for (var hour = 9; hour <= 23; hour += 1) {
                allHours.push(hour);
            }

            function formatHour(hour) {
                return String(hour).padStart(2, '0') + ':00';
            }

            function createHiddenInput(name, value) {
                var input = document.createElement('input');
                input.type = 'hidden';
                input.name = name;
                input.value = value;
                return input;
            }

            function renderSlots(busyHours, selectedPitch, selectedDate) {
                slotGridEl.innerHTML = '';
                var busySet = new Set(busyHours);

                allHours.forEach(function (hourValue) {
                    var form = document.createElement('form');
                    form.className = 'slot-form';
                    form.method = 'post';
                    form.action = 'book.php';

                    form.appendChild(createHiddenInput('pitch_id', selectedPitch));
                    form.appendChild(createHiddenInput('date', selectedDate));
                    form.appendChild(createHiddenInput('hour', String(hourValue)));

                    var button = document.createElement('button');
                    button.type = 'submit';
                    button.className = 'slot-btn';

                    if (busySet.has(hourValue)) {
                        button.disabled = true;
                        button.classList.add('busy');
                        button.textContent = formatHour(hourValue) + ' Dolu';
                    } else {
                        button.classList.add('available');
                        button.textContent = formatHour(hourValue) + ' Rezervasyon';
                    }

                    form.appendChild(button);
                    slotGridEl.appendChild(form);
                });
            }

            async function loadSlots() {
                var selectedPitch = pitchSelect.value;
                var selectedDate = bookingDate.value;

                slotGridEl.innerHTML = '';

                if (!selectedPitch || !selectedDate) {
                    statusEl.textContent = 'Saha ve tarih secin.';
                    return;
                }

                statusEl.textContent = 'Saatler yukleniyor...';

                try {
                    var params = new URLSearchParams({
                        pitch_id: selectedPitch,
                        booking_date: selectedDate
                    });

                    var response = await fetch('check_slots.php?' + params.toString(), {
                        headers: {
                            Accept: 'application/json'
                        }
                    });

                    if (!response.ok) {
                        throw new Error('Istek basarisiz oldu.');
                    }

                    var data = await response.json();
                    var busyHours = Array.isArray(data.busy_hours)
                        ? data.busy_hours.map(function (hourValue) {
                            return Number(hourValue);
                        })
                        : [];

                    if (busyHours.length >= allHours.length) {
                        statusEl.textContent = 'Secilen tarih dolu. Baska bir tarih deneyin.';
                    } else {
                        statusEl.textContent = 'Saat secerek rezervasyon yapabilirsin.';
                    }

                    renderSlots(busyHours, selectedPitch, selectedDate);
                } catch (error) {
                    statusEl.textContent = 'Saatler getirilirken hata olustu.';
                }
            }

            pitchSelect.addEventListener('change', loadSlots);
            bookingDate.addEventListener('change', loadSlots);
        });
    </script>
</body>
</html>
