<?php
session_start();
include('logcheck.php');
include('includes/conn.php');

$connection = $GLOBALS['online_enroll_student_connection'];
$accountId = (int)($_SESSION['userID'] ?? 0);
$error = '';
if (empty($_SESSION['csrf_token'])) {
	$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cpass'])) {
	$token = $_POST['csrf_token'] ?? '';
	$oldPassword = $_POST['opassword'] ?? '';
	$newPassword = $_POST['password'] ?? '';
	$confirmPassword = $_POST['password2'] ?? '';
	if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
		http_response_code(400);
		$error = 'This form expired. Refresh the page and try again.';
	} elseif (strlen($newPassword) < 8) {
		$error = 'Your new password must be at least 8 characters.';
	} elseif ($newPassword !== $confirmPassword) {
		$error = 'The new passwords do not match.';
	} else {
		$stmt = mysqli_prepare($connection, 'SELECT password FROM usertbl WHERE ID = ? AND user_type = ? LIMIT 1');
		if (!$stmt) {
			error_log('Unable to prepare student password lookup: ' . mysqli_error($connection));
			$error = 'Your password could not be changed. Please try again later.';
		} else {
			$type = 'student';
			mysqli_stmt_bind_param($stmt, 'is', $accountId, $type);
			mysqli_stmt_execute($stmt);
			$result = mysqli_stmt_get_result($stmt);
			$row = $result ? mysqli_fetch_assoc($result) : null;
			mysqli_stmt_close($stmt);
			$storedPassword = $row['password'] ?? '';
			$passwordInfo = password_get_info($storedPassword);
			$validOldPassword = !empty($passwordInfo['algo'])
				? password_verify($oldPassword, $storedPassword)
				: hash_equals((string)$storedPassword, (string)$oldPassword);
			if (!$row || !$validOldPassword) {
				$error = 'The current password is incorrect.';
			} else {
				$hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
				$stmt = mysqli_prepare($connection, 'UPDATE usertbl SET password = ? WHERE ID = ? AND user_type = ?');
				if (!$stmt) {
					error_log('Unable to prepare student password update: ' . mysqli_error($connection));
					$error = 'Your password could not be changed. Please try again later.';
				} else {
					mysqli_stmt_bind_param($stmt, 'sis', $hashedPassword, $accountId, $type);
					if (mysqli_stmt_execute($stmt)) {
						mysqli_stmt_close($stmt);
						header('Location: studentprofile.php?password_updated=1');
						exit;
					}
					error_log('Unable to update student password: ' . mysqli_stmt_error($stmt));
					mysqli_stmt_close($stmt);
					$error = 'Your password could not be changed. Please try again later.';
				}
			}
		}
	}
}
?>
<!doctype html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Change password | Pinaasa National High School</title>
	<link href="style.css?v=20261204-1" rel="stylesheet" type="text/css">
</head>
<body>
<header class="site-header">
	<a class="brand" href="studentindex.php"><img src="../logo.jpg?v=20261204-1" alt="Pinaasa National High School seal"><span><strong>Pinaasa National High School</strong><small>Online Enrollment Portal</small></span></a>
</header>
<nav class="container"><?php include('includes/menu.php'); ?></nav>
<main id="main">
	<div class="shell">
		<section class="page-heading"><p class="eyebrow">ACCOUNT SETTINGS</p><h1>Change password</h1><p>Choose a password with at least 8 characters.</p></section>
		<?php if ($error !== ''): ?><p class="form-error" role="alert"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
		<form class="panel cmxform" method="post">
			<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
			<fieldset><legend>Verify your account</legend><div class="form-grid">
				<label>Current password<input type="password" name="opassword" autocomplete="current-password" required></label>
				<label>New password<input type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required></label>
				<label>Confirm new password<input type="password" name="password2" minlength="8" maxlength="72" autocomplete="new-password" required></label>
			</div></fieldset>
			<div class="form-actions"><a class="button button-secondary" href="studentprofile.php">Cancel</a><button class="button button-primary" type="submit" name="cpass" value="1">Update password</button></div>
		</form>
	</div>
</main>
<footer id="footer"><div class="shell"><span>Pinaasa National High School · Online Enrollment</span><span>Tahanan ng mga Nangangarap at Umaasa</span></div></footer>
</body>
</html>
