<?php
session_start();
include('logcheck.php');
include('includes/conn.php');

$connection = $GLOBALS['online_enroll_student_connection'];
$accountId = (int)($_SESSION['userID'] ?? 0);
$stmt = mysqli_prepare($connection, 'SELECT studnum, course, yearlvl, fname, minitial, lname FROM studenttbl WHERE accountID = ? LIMIT 1');
if (!$stmt) {
	error_log('Unable to prepare student dashboard profile query: ' . mysqli_error($connection));
	http_response_code(500);
	exit('Your dashboard could not be loaded. Please try again later.');
}
mysqli_stmt_bind_param($stmt, 'i', $accountId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$student = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmt);

$pending = 0;
$approved = 0;
if ($student) {
	$stmt = mysqli_prepare($connection, "SELECT SUM(approved = '0') AS pending, SUM(approved = '1') AS approved FROM student_subject WHERE studentID = ?");
	if (!$stmt) {
		error_log('Unable to prepare student dashboard enrollment query: ' . mysqli_error($connection));
		http_response_code(500);
		exit('Your enrollment summary could not be loaded. Please try again later.');
	}
	mysqli_stmt_bind_param($stmt, 's', $student['studnum']);
	mysqli_stmt_execute($stmt);
	$result = mysqli_stmt_get_result($stmt);
	$summary = $result ? mysqli_fetch_assoc($result) : null;
	mysqli_stmt_close($stmt);
	$pending = (int)($summary['pending'] ?? 0);
	$approved = (int)($summary['approved'] ?? 0);
}
?>
<!doctype html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Student portal | Pinaasa National High School</title>
	<link href="style.css?v=20261204-1" rel="stylesheet" type="text/css">
</head>
<body>
<header class="site-header">
	<a class="brand" href="studentindex.php"><img src="../logo.jpg?v=20261204-1" alt="Pinaasa National High School seal"><span><strong>Pinaasa National High School</strong><small>Online Enrollment Portal</small></span></a>
</header>
<nav class="container"><?php include('includes/menu.php'); ?></nav>
<main id="main">
	<div class="shell">
		<?php if (!$student): ?>
			<section class="panel empty-state"><h1>Student profile not linked</h1><p>Your account is active, but no student record is connected yet. Please contact the registrar.</p></section>
		<?php else: ?>
			<section class="dashboard-intro">
				<div><p class="eyebrow">STUDENT PORTAL</p><h1>Welcome, <?php echo htmlspecialchars($student['fname'], ENT_QUOTES, 'UTF-8'); ?></h1><p><?php echo htmlspecialchars(strtoupper($student['course']), ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars($student['yearlvl'], ENT_QUOTES, 'UTF-8'); ?> · Student no. <?php echo htmlspecialchars($student['studnum'], ENT_QUOTES, 'UTF-8'); ?></p></div>
				<a class="button button-primary" href="enroll.php">Start enrollment</a>
			</section>
			<section class="dashboard-stats" aria-label="Your enrollment summary">
				<article class="stat-card"><span>Pending review</span><strong><?php echo $pending; ?></strong><a href="enrollment-history.php">Track requests</a></article>
				<article class="stat-card"><span>Approved requests</span><strong><?php echo $approved; ?></strong><a href="enrollment-history.php">View status</a></article>
				<article class="stat-card"><span>Student profile</span><strong class="stat-word">Up to date</strong><a href="studentprofile.php">View profile</a></article>
			</section>
			<section class="dashboard-grid">
				<article class="panel dashboard-card">
					<p class="eyebrow">GET STARTED</p><h2>Your enrollment, step by step</h2>
					<ol class="steps-list"><li><strong>Choose your subjects</strong><span>Select available classes for your course.</span></li><li><strong>Review your request</strong><span>Check your subjects, units, and estimated fees.</span></li><li><strong>Track registrar review</strong><span>Follow progress in your Enrollment Status tab.</span></li></ol>
					<a class="button button-secondary" href="enrollment-history.php">View enrollment status</a>
				</article>
				<article class="panel dashboard-card campus-card">
					<p class="eyebrow">PINAASA NATIONAL HIGH SCHOOL</p><h2>Tahanan ng mga Nangangarap at Umaasa</h2>
					<img src="brochure.jpg?v=20261204-1" alt="Pinaasa National High School programs and enrollment information">
					<p class="muted-copy">Focused on academic excellence and the growth of our community.</p>
				</article>
			</section>
		<?php endif; ?>
	</div>
</main>
<footer id="footer"><div class="shell"><span>Pinaasa National High School · Online Enrollment</span><span>Tahanan ng mga Nangangarap at Umaasa</span></div></footer>
</body>
</html>
