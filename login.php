<?php
session_start();
include 'db.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$email = trim($_POST['email'] ?? '');
	$plainPassword = $_POST['password'] ?? '';

	if ($email === '' || $plainPassword === '') {
		$error = 'Please fill in all fields.';
	} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
		$error = 'Please enter a valid email address.';
	} else {
		try {
			$stmt = $pdo->prepare('SELECT id, username, password FROM users WHERE email = :email LIMIT 1');
			$stmt->execute([':email' => $email]);
			$user = $stmt->fetch();

			if ($user) {
				// Keep parity with register.php: verify SHA-256 pre-hash against stored password_hash output.
				$sha256Password = hash('sha256', $plainPassword);

				if (password_verify($sha256Password, $user['password'])) {
					$_SESSION['user_id'] = (int) $user['id'];
					$_SESSION['username'] = $user['username'];

					header('Location: index.php');
					exit;
				}
			}

			$error = 'Invalid email or password.';
		} catch (PDOException $e) {
			$error = 'Login failed. Please try again.';
		}
	}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Login</title>
	<link rel="stylesheet" href="style.css">
</head>
<body>
	<main class="page">
		<section class="auth-card">
			<h1>Login</h1>

			<?php if ($error !== ''): ?>
				<p class="alert-error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
			<?php endif; ?>

			<form id="loginForm" class="form-grid" action="" method="post" novalidate>
				<div>
					<label for="email">Email</label>
					<input type="email" name="email" id="email" placeholder="Email">
				</div>
				<div>
					<label for="password">Password</label>
					<input type="password" name="password" id="password" placeholder="Password">
				</div>
				<button class="btn-primary" type="submit">Sign In</button>
			</form>
			<p>Hesabin yok mu? <a href="register.php">Kayit ol</a></p>
		</section>
	</main>

	<script>
		document.addEventListener('DOMContentLoaded', function () {
			var form = document.getElementById('loginForm');

			form.addEventListener('submit', function (event) {
				var email = document.getElementById('email').value.trim();
				var password = document.getElementById('password').value.trim();

				if (!email || !password) {
					event.preventDefault();
					alert('Please fill in all fields.');
				}
			});
		});
	</script>
</body>
</html>

