<?php
session_start();
include 'db.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$username = trim($_POST['username'] ?? '');
	$email = trim($_POST['email'] ?? '');
	$plainPassword = $_POST['password'] ?? '';

	if ($username === '' || $email === '' || $plainPassword === '') {
		$error = 'Please fill in all fields.';
	} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
		$error = 'Please enter a valid email address.';
	} else {
		// Pre-hash with SHA-256, then store with password_hash for safer storage.
		$sha256Password = hash('sha256', $plainPassword);
		$hashedPassword = password_hash($sha256Password, PASSWORD_DEFAULT);

		try {
			$stmt = $pdo->prepare(
				'INSERT INTO users (username, email, password, created_at) VALUES (:username, :email, :password, NOW())'
			);

			$stmt->execute([
				':username' => $username,
				':email' => $email,
				':password' => $hashedPassword,
			]);

			header('Location: login.php');
			exit;
		} catch (PDOException $e) {
			if ($e->getCode() === '23000') {
				$error = 'Username or email already exists.';
			} else {
				$error = 'Registration failed. Please try again.';
			}
		}
	}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Register</title>
	<link rel="stylesheet" href="style.css">
</head>
<body>
	<main class="page">
		<section class="auth-card">
			<h1>Register</h1>

			<?php if ($error !== ''): ?>
				<p class="alert-error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
			<?php endif; ?>

			<form id="registerForm" class="form-grid" action="" method="post" novalidate>
				<div>
					<label for="username">Username</label>
					<input type="text" name="username" id="username" placeholder="Username">
				</div>
				<div>
					<label for="email">Email</label>
					<input type="email" name="email" id="email" placeholder="Email">
				</div>
				<div>
					<label for="password">Password</label>
					<input type="password" name="password" id="password" placeholder="Password">
				</div>
				<button class="btn-primary" type="submit">Sign Up</button>
			</form>
			<p>Zaten hesabin var mi? <a href="login.php">Giris yap</a></p>
		</section>
	</main>

	<script>
		document.addEventListener('DOMContentLoaded', function () {
			var form = document.getElementById('registerForm');

			form.addEventListener('submit', function (event) {
				var username = document.getElementById('username').value.trim();
				var email = document.getElementById('email').value.trim();
				var password = document.getElementById('password').value.trim();

				if (!username || !email || !password) {
					event.preventDefault();
					alert('Please fill in all fields.');
				}
			});
		});
	</script>
</body>
</html>
