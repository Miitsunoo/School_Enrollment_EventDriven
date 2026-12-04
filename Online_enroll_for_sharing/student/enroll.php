<?php
session_start();
include('logcheck.php');
include('includes/conn.php');

$connection = $GLOBALS['online_enroll_student_connection'];
$accountId = (int)($_SESSION['userID'] ?? 0);
$student = null;
$error = '';
$stmt = mysqli_prepare($connection, 'SELECT studnum, course, yearlvl FROM studenttbl WHERE accountID = ? LIMIT 1');
if ($stmt) {
	mysqli_stmt_bind_param($stmt, 'i', $accountId);
	if (mysqli_stmt_execute($stmt)) {
		$result = mysqli_stmt_get_result($stmt);
		$student = $result ? mysqli_fetch_assoc($result) : null;
	} else {
		error_log('Unable to load student enrollment profile: ' . mysqli_stmt_error($stmt));
		$error = 'We could not load your student profile. Please try again later.';
	}
	mysqli_stmt_close($stmt);
} else {
	error_log('Unable to prepare student enrollment profile query: ' . mysqli_error($connection));
	$error = 'We could not load your student profile. Please try again later.';
}

$subjects = array();
if ($student) {
	$result = mysqli_query($connection, 'SELECT subjectcode, subjecttitle, description, numofunits, islab, istutorial, course_con FROM subjecttbl ORDER BY subjectcode ASC');
	if ($result) {
		while ($row = mysqli_fetch_assoc($result)) {
			if (strcasecmp($row['course_con'] ?? '', $student['course']) === 0) {
				$subjects[] = $row;
			}
		}
	} else {
		error_log('Unable to load enrollment subjects: ' . mysqli_error($connection));
		$error = 'We could not load the subject list. Please try again later.';
	}
}
if (empty($_SESSION['csrf_token'])) {
	$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!doctype html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Enroll | Pinaasa National High School</title>
	<link href="style.css?v=20261204-1" rel="stylesheet" type="text/css">
</head>
<body>
<header class="site-header">
	<a class="brand" href="studentindex.php"><img src="../logo.jpg?v=20261204-1" alt="Pinaasa National High School seal"><span><strong>Pinaasa National High School</strong><small>Online Enrollment Portal</small></span></a>
</header>
<nav class="container"><?php include('includes/menu.php'); ?></nav>
<main id="main">
	<div class="shell">
		<section class="page-heading">
			<p class="eyebrow">STUDENT SERVICES</p>
			<h1>Choose your subjects</h1>
			<p>Review the subjects available for your course and submit a request for registrar approval.</p>
		</section>
		<?php if ($error !== ''): ?>
			<p class="form-error" role="alert"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
		<?php elseif (!$student): ?>
			<section class="panel"><h2>Student profile unavailable</h2><p>Please contact the registrar to link your student profile to this account.</p></section>
		<?php else: ?>
			<section class="panel enrollment-meta">
				<div><span>Course</span><strong><?php echo htmlspecialchars(strtoupper($student['course']), ENT_QUOTES, 'UTF-8'); ?></strong></div>
				<div><span>Year / Section</span><strong><?php echo htmlspecialchars($student['yearlvl'], ENT_QUOTES, 'UTF-8'); ?></strong></div>
				<div><span>Student number</span><strong><?php echo htmlspecialchars($student['studnum'], ENT_QUOTES, 'UTF-8'); ?></strong></div>
			</section>
			<?php if (!$subjects): ?>
				<section class="panel"><h2>No subjects available</h2><p>There are currently no subjects listed for your course. Please check back or contact the registrar.</p></section>
			<?php else: ?>
				<form class="panel subject-picker" method="post" action="showsubs.php">
					<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
					<div class="table-wrap">
						<table class="data-table">
							<thead><tr><th>Subject</th><th>Description</th><th>Units</th><th>Options</th><th>Select</th></tr></thead>
							<tbody>
							<?php foreach ($subjects as $subject): ?>
								<tr>
									<td><strong><?php echo htmlspecialchars($subject['subjectcode'], ENT_QUOTES, 'UTF-8'); ?></strong><br><?php echo htmlspecialchars($subject['subjecttitle'], ENT_QUOTES, 'UTF-8'); ?></td>
									<td><?php echo htmlspecialchars($subject['description'], ENT_QUOTES, 'UTF-8'); ?></td>
									<td><?php echo (int)$subject['numofunits']; ?></td>
									<td><?php echo !empty($subject['islab']) ? 'Lab ' : ''; ?><?php echo !empty($subject['istutorial']) ? 'Tutorial' : ''; ?><?php echo empty($subject['islab']) && empty($subject['istutorial']) ? '—' : ''; ?></td>
									<td><label class="subject-choice"><input type="checkbox" name="subject[]" value="<?php echo htmlspecialchars($subject['subjectcode'], ENT_QUOTES, 'UTF-8'); ?>"><span class="sr-only">Select <?php echo htmlspecialchars($subject['subjectcode'], ENT_QUOTES, 'UTF-8'); ?></span></label></td>
								</tr>
							<?php endforeach; ?>
							</tbody>
						</table>
					</div>
					<div class="form-actions"><p>Review your selection before sending it to the registrar.</p><button class="button button-primary" type="submit">Review enrollment</button></div>
				</form>
			<?php endif; ?>
		<?php endif; ?>
	</div>
</main>
<footer id="footer"><div class="shell"><span>Pinaasa National High School · Online Enrollment</span><span>Tahanan ng mga Nangangarap at Umaasa</span></div></footer>
</body>
</html>
