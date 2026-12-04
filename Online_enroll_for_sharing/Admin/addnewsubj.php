<?php
session_start();
include('logcheck.php');
include('includes/conn.php');

$connection = $GLOBALS['online_enroll_admin_connection'];
$editId = isset($_GET['accid']) && ctype_digit((string)$_GET['accid']) ? (int)$_GET['accid'] : 0;
$subjectRow = null;
$error = '';
if (empty($_SESSION['csrf_token'])) {
	$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
if ($editId) {
	$stmt = mysqli_prepare($connection, 'SELECT * FROM subjecttbl WHERE ID = ?');
	if ($stmt) {
		mysqli_stmt_bind_param($stmt, 'i', $editId);
		mysqli_stmt_execute($stmt);
		$result = mysqli_stmt_get_result($stmt);
		$subjectRow = $result ? mysqli_fetch_assoc($result) : null;
		mysqli_stmt_close($stmt);
	}
	if (!$subjectRow) {
		http_response_code(404);
		$error = 'The subject you requested could not be found.';
	}
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
	$postedToken = $_POST['csrf_token'] ?? '';
	$editId = isset($_POST['accid']) && ctype_digit((string)$_POST['accid']) ? (int)$_POST['accid'] : 0;
	if (!is_string($postedToken) || !hash_equals($_SESSION['csrf_token'], $postedToken)) {
		http_response_code(400);
		$error = 'This form expired. Refresh the page and try again.';
	} else {
		$course = $_POST['course'] ?? '';
		$scode = trim($_POST['scode'] ?? '');
		$stitle = trim($_POST['stitle'] ?? '');
		$numunits = filter_var($_POST['numunits'] ?? null, FILTER_VALIDATE_INT);
		$sdescription = trim($_POST['cdescription'] ?? '');
		$sroom = trim($_POST['sroom'] ?? '');
		$stime = trim($_POST['stime'] ?? '');
		$sday = trim($_POST['sday'] ?? '');
		$sinstructor = trim($_POST['sinstructor'] ?? '');
		$islab = isset($_POST['islab']) ? 1 : 0;
		$istutorial = isset($_POST['istutorial']) ? 1 : 0;

		if ($course !== 'bsit' || $scode === '' || $stitle === '' || $numunits === false || $numunits < 1 || $numunits > 6 || strlen($sdescription) > 100) {
			$error = 'Enter a subject code and title, choose 1–6 units, and keep the description within 100 characters.';
		} else {
			$stmt = $editId
				? mysqli_prepare($connection, 'UPDATE subjecttbl SET subjectcode=?, subjecttitle=?, numofunits=?, room=?, time=?, instructor=?, day=?, islab=?, istutorial=?, description=?, course_con=? WHERE ID=?')
				: mysqli_prepare($connection, 'INSERT INTO subjecttbl (subjectcode,subjecttitle,numofunits,room,time,instructor,day,islab,istutorial,description,course_con) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
			if (!$stmt) {
				error_log('Unable to prepare subject save query: ' . mysqli_error($connection));
				$error = 'The subject could not be saved. Please try again later.';
			} else {
				if ($editId) {
					mysqli_stmt_bind_param($stmt, 'sssssssiissi', $scode, $stitle, $numunits, $sroom, $stime, $sinstructor, $sday, $islab, $istutorial, $sdescription, $course, $editId);
				} else {
					mysqli_stmt_bind_param($stmt, 'sssssssiiss', $scode, $stitle, $numunits, $sroom, $stime, $sinstructor, $sday, $islab, $istutorial, $sdescription, $course);
				}
				if (mysqli_stmt_execute($stmt)) {
					mysqli_stmt_close($stmt);
					header('Location: subjectreg.php?saved=1');
					exit;
				}
				error_log('Unable to save subject: ' . mysqli_stmt_error($stmt));
				mysqli_stmt_close($stmt);
				$error = 'The subject could not be saved. Please check the details and try again.';
			}
		}
		$subjectRow = array(
			'subjectcode' => $scode, 'subjecttitle' => $stitle, 'numofunits' => $numunits,
			'description' => $sdescription, 'room' => $sroom, 'time' => $stime,
			'day' => $sday, 'instructor' => $sinstructor, 'islab' => $islab,
			'istutorial' => $istutorial, 'course_con' => $course
		);
	}
}
?>
<!doctype html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?php echo $editId ? 'Edit subject' : 'Add subject'; ?> | Pinaasa National High School</title>
	<link href="style.css?v=20261204-1" rel="stylesheet" type="text/css">
</head>
<body>
<header class="site-header">
	<a class="brand" href="adminindex.php"><img src="../logo.jpg?v=20261204-1" alt="Pinaasa National High School seal"><span><strong>Pinaasa National High School</strong><small>Enrollment Administration</small></span></a>
</header>
<nav class="container"><?php include('includes/menu1.php'); ?></nav>
<main id="main">
	<div class="shell">
		<section class="page-heading">
			<p class="eyebrow">ACADEMIC CATALOG</p>
			<h1><?php echo $editId ? 'Edit subject' : 'Add a subject'; ?></h1>
			<p>Maintain the subject details students see when preparing an enrollment request.</p>
		</section>
		<?php if ($error !== ''): ?><p class="form-error" role="alert"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
		<form class="panel cmxform" method="post">
			<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
			<input type="hidden" name="accid" value="<?php echo (int)$editId; ?>">
			<fieldset>
				<legend>Course and subject</legend>
				<div class="form-grid">
					<label>Course
						<select name="course" required><option value="bsit" <?php echo (($subjectRow['course_con'] ?? 'bsit') === 'bsit') ? 'selected' : ''; ?>>BSIT</option></select>
					</label>
					<label>Subject code
						<input type="text" name="scode" maxlength="50" required value="<?php echo htmlspecialchars($subjectRow['subjectcode'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
					</label>
					<label>Subject title
						<input type="text" name="stitle" maxlength="100" required value="<?php echo htmlspecialchars($subjectRow['subjecttitle'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
					</label>
					<label>Units
						<select name="numunits" required><?php for ($units = 1; $units <= 6; $units++): ?><option value="<?php echo $units; ?>" <?php echo ((string)($subjectRow['numofunits'] ?? '') === (string)$units) ? 'selected' : ''; ?>><?php echo $units; ?> unit<?php echo $units === 1 ? '' : 's'; ?></option><?php endfor; ?></select>
					</label>
					<label class="form-grid-wide">Description
						<textarea name="cdescription" maxlength="100"><?php echo htmlspecialchars($subjectRow['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
					</label>
				</div>
			</fieldset>
			<fieldset>
				<legend>Class details</legend>
				<div class="form-grid">
					<label>Room<input type="text" name="sroom" maxlength="100" value="<?php echo htmlspecialchars($subjectRow['room'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"></label>
					<label>Day<input type="text" name="sday" maxlength="100" value="<?php echo htmlspecialchars($subjectRow['day'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"></label>
					<label>Time<input type="text" name="stime" maxlength="100" value="<?php echo htmlspecialchars($subjectRow['time'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"></label>
					<label>Instructor<input type="text" name="sinstructor" maxlength="100" value="<?php echo htmlspecialchars($subjectRow['instructor'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"></label>
				</div>
				<div class="checkbox-row"><label><input type="checkbox" name="islab" value="1" <?php echo !empty($subjectRow['islab']) ? 'checked' : ''; ?>> Includes laboratory</label><label><input type="checkbox" name="istutorial" value="1" <?php echo !empty($subjectRow['istutorial']) ? 'checked' : ''; ?>> Includes tutorial</label></div>
			</fieldset>
			<div class="form-actions"><a class="button button-secondary" href="subjectreg.php">Cancel</a><button class="button button-primary" type="submit" name="register" value="1"><?php echo $editId ? 'Save changes' : 'Add subject'; ?></button></div>
		</form>
	</div>
</main>
<footer id="footer"><div class="shell"><span>Pinaasa National High School · Online Enrollment</span><span>Tahanan ng mga Nangangarap at Umaasa</span></div></footer>
</body>
</html>
