<?php
session_start();
require_once __DIR__ . '/conn.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$usernameValue = $_POST['username'] ?? '';
	$username = is_string($usernameValue) ? trim($usernameValue) : '';
	$passwordValue = $_POST['password'] ?? '';
	$password = is_string($passwordValue) ? $passwordValue : '';
	$connection = $GLOBALS['online_enroll_connection'];
	$stmt = mysqli_prepare($connection, 'SELECT ID, username, password, user_type FROM usertbl WHERE username = ? LIMIT 1');
	$user = null;
	if ($stmt) {
		mysqli_stmt_bind_param($stmt, 's', $username);
		if (!mysqli_stmt_execute($stmt)) {
			error_log('Unable to verify login credentials: ' . mysqli_stmt_error($stmt));
		} else {
			$result = mysqli_stmt_get_result($stmt);
			$user = $result ? mysqli_fetch_assoc($result) : null;
		}
		mysqli_stmt_close($stmt);
	} else {
		error_log('Unable to prepare login query: ' . mysqli_error($connection));
	}

	$verified = false;
	if ($user) {
		$passwordInfo = password_get_info((string)$user['password']);
		if (!empty($passwordInfo['algo'])) {
			$verified = password_verify((string)$password, (string)$user['password']);
		} else {
			$verified = hash_equals((string)$user['password'], (string)$password);
			if ($verified) {
				$upgradedPassword = password_hash((string)$password, PASSWORD_DEFAULT);
				$upgrade = mysqli_prepare($connection, 'UPDATE usertbl SET password = ? WHERE ID = ? AND password = ?');
				if ($upgrade) {
					$userId = (int)$user['ID'];
					mysqli_stmt_bind_param($upgrade, 'sis', $upgradedPassword, $userId, $user['password']);
					if (!mysqli_stmt_execute($upgrade)) {
						error_log('Unable to upgrade legacy password for account ' . $userId . ': ' . mysqli_stmt_error($upgrade));
					}
					mysqli_stmt_close($upgrade);
				} else {
					error_log('Unable to prepare legacy password upgrade: ' . mysqli_error($connection));
				}
			}
		}
	}
	if ($verified) {
		session_regenerate_id(true);
		$_SESSION['username'] = $user['username'];
		$_SESSION['type'] = $user['user_type'];
		$_SESSION['userID'] = (int)$user['ID'];
		$_SESSION['logcheck'] = 1;
		header('Location: ' . ($user['user_type'] === 'admin' ? 'Admin/adminindex.php' : 'student/studentindex.php'));
		exit;
	}
	$error = 'The username or password was not recognized. Please try again.';
}
?>
<!doctype html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Sign in | Pinaasa National High School</title>
	<link href="style.css?v=20261204-1" rel="stylesheet" type="text/css">
</head>
<body class="login-page">
	<main class="login-card">
		<div class="login-brand">
			<img src="logo.jpg?v=20261204-1" alt="Pinaasa National High School seal">
			<p class="eyebrow">PINAASA NATIONAL HIGH SCHOOL</p>
			<h1>Welcome back</h1>
			<p>Sign in to continue to the online enrollment portal.</p>
		</div>
		<form method="post" class="login-form">
			<?php if ($error !== ''): ?>
				<p class="form-error" role="alert"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
			<?php endif; ?>
			<label for="username">Username</label>
			<input id="username" name="username" type="text" autocomplete="username" required>
			<label for="password">Password</label>
			<input id="password" name="password" type="password" autocomplete="current-password" required>
			<button class="button button-primary" type="submit">Sign in</button>
			<p class="login-note">Student and administrator accounts</p>
		</form>
	</main>
</body>
</html>
