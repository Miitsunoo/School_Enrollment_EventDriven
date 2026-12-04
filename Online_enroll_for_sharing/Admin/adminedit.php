<?php
session_start();
include('logcheck.php');
include('includes/conn.php');

$connection = $GLOBALS['online_enroll_admin_connection'];
$accountId = (int)($_SESSION['userID'] ?? 0);
$error = '';
if (empty($_SESSION['csrf_token'])) {
	$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$stmt = mysqli_prepare($connection, "SELECT username FROM usertbl WHERE ID = ? AND user_type = 'admin' LIMIT 1");
if (!$stmt) {
	error_log('Unable to prepare administrator lookup: ' . mysqli_error($connection));
	http_response_code(500);
	exit('Administrator details could not be loaded.');
}
mysqli_stmt_bind_param($stmt, 'i', $accountId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$admin = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmt);
if (!$admin) {
	http_response_code(404);
	exit('The administrator account could not be found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
	$token = $_POST['csrf_token'] ?? '';
	$username = trim($_POST['username'] ?? '');
	$password = $_POST['password'] ?? '';
	if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
		http_response_code(400);
		$error = 'This form expired. Refresh the page and try again.';
	} elseif ($username === '' || strlen($username) > 11 || ($password !== '' && strlen($password) < 8)) {
		$error = 'Enter a username of up to 11 characters and, if changing it, a password of at least 8 characters.';
	} else {
		if ($password !== '') {
			$storedPassword = password_hash($password, PASSWORD_DEFAULT);
			$stmt = mysqli_prepare($connection, "UPDATE usertbl SET username = ?, password = ? WHERE ID = ? AND user_type = 'admin'");
			if ($stmt) {
				mysqli_stmt_bind_param($stmt, 'ssi', $username, $storedPassword, $accountId);
			}
		} else {
			$stmt = mysqli_prepare($connection, "UPDATE usertbl SET username = ? WHERE ID = ? AND user_type = 'admin'");
			if ($stmt) {
				mysqli_stmt_bind_param($stmt, 'si', $username, $accountId);
			}
		}
		if (!$stmt) {
			error_log('Unable to prepare administrator update: ' . mysqli_error($connection));
			$error = 'The administrator account could not be updated. Please try again.';
		} elseif (!mysqli_stmt_execute($stmt)) {
			error_log('Unable to update administrator account: ' . mysqli_stmt_error($stmt));
			$error = 'The administrator account could not be updated. Please try again.';
			mysqli_stmt_close($stmt);
		} else {
			mysqli_stmt_close($stmt);
			header('Location: adminedit.php?saved=1');
			exit;
		}
	}
	$admin['username'] = $username;
}
?>
<!doctype html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Administrator account | Pinaasa National High School</title>
	<link href="style.css?v=20261204-1" rel="stylesheet" type="text/css">
</head>
<body>
<header class="site-header">
	<a class="brand" href="adminindex.php"><img src="../logo.jpg?v=20261204-1" alt="Pinaasa National High School seal"><span><strong>Pinaasa National High School</strong><small>Enrollment Administration</small></span></a>
</header>
<nav class="container"><?php include('includes/menu1.php'); ?></nav>
<main id="main">
	<div class="shell">
		<section class="page-heading"><p class="eyebrow">ACCOUNT SETTINGS</p><h1>Administrator account</h1><p>Update your sign-in name and optionally set a new password.</p></section>
		<?php if (isset($_GET['saved'])): ?><p class="success-message" role="status">Your account details were saved.</p><?php endif; ?>
		<?php if ($error !== ''): ?><p class="form-error" role="alert"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
		<form class="panel cmxform" method="post">
			<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
			<fieldset><legend>Sign-in details</legend><div class="form-grid">
				<label>Username<input type="text" name="username" maxlength="11" required value="<?php echo htmlspecialchars($admin['username'], ENT_QUOTES, 'UTF-8'); ?>"></label>
				<label>New password<input type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" placeholder="Leave blank to keep current password"></label>
			</div></fieldset>
			<div class="form-actions"><a class="button button-secondary" href="userreg.php">Cancel</a><button class="button button-primary" type="submit" name="register" value="1">Save account</button></div>
		</form>
	</div>
</main>
<footer id="footer"><div class="shell"><span>Pinaasa National High School · Online Enrollment</span><span>Tahanan ng mga Nangangarap at Umaasa</span></div></footer>
</body>
</html>
