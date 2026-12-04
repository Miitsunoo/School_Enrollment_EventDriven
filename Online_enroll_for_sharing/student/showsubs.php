<?php
session_start();
include('logcheck.php');
include('includes/conn.php');

$connection = $GLOBALS['online_enroll_student_connection'];
$accountId = (int)($_SESSION['userID'] ?? 0);
$stmt = mysqli_prepare($connection, 'SELECT studnum, course, yearlvl, fname, minitial, lname FROM studenttbl WHERE accountID = ? LIMIT 1');
if (!$stmt) {
	error_log('Unable to prepare enrollment profile query: ' . mysqli_error($connection));
	http_response_code(500);
	exit('Enrollment could not be loaded. Please try again later.');
}
mysqli_stmt_bind_param($stmt, 'i', $accountId);
if (!mysqli_stmt_execute($stmt)) {
	error_log('Unable to load student profile for enrollment: ' . mysqli_stmt_error($stmt));
	mysqli_stmt_close($stmt);
	http_response_code(500);
	exit('Enrollment could not be loaded. Please try again later.');
}
$result = mysqli_stmt_get_result($stmt);
$student = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmt);
if (!$student) {
	http_response_code(404);
	exit('The student profile linked to this account could not be found.');
}

$error = '';
$isSubmission = isset($_POST['submit_enrollment']);
$submittedToken = $_POST['csrf_token'] ?? '';
if (!isset($_SESSION['csrf_token']) || !is_string($submittedToken) || !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
	http_response_code(400);
	exit('Your session expired. Return to subject selection and try again.');
}

$requestedCodes = $isSubmission ? ($_POST['selected_subjects'] ?? array()) : ($_POST['subject'] ?? array());
if (!is_array($requestedCodes)) {
	$requestedCodes = array();
}
$requestedCodes = array_values(array_unique(array_filter(array_map(function ($code) {
	return is_string($code) ? trim($code) : '';
}, $requestedCodes), function ($code) {
	return $code !== '';
})));

$availableSubjects = array();
$result = mysqli_query($connection, 'SELECT subjectcode, subjecttitle, description, numofunits, room, time, instructor, day, islab, istutorial, course_con FROM subjecttbl ORDER BY subjectcode ASC');
if (!$result) {
	error_log('Unable to load subjects for enrollment: ' . mysqli_error($connection));
	http_response_code(500);
	exit('Subjects could not be loaded. Please try again later.');
}
while ($row = mysqli_fetch_assoc($result)) {
	if (strcasecmp($row['course_con'], $student['course']) === 0) {
		$availableSubjects[$row['subjectcode']] = $row;
	}
}

$selectedSubjects = array();
foreach ($requestedCodes as $code) {
	if (isset($availableSubjects[$code])) {
		$selectedSubjects[$code] = $availableSubjects[$code];
	} else {
		$error = 'One or more selected subjects are no longer available for your course. Please review your selection.';
		break;
	}
}
if (!$selectedSubjects && $error === '') {
	$error = 'Select at least one subject before reviewing your enrollment.';
}

$totalUnits = 0;
$extraFees = 0;
foreach ($selectedSubjects as $subject) {
	$totalUnits += (int)$subject['numofunits'];
	$extraFees += (!empty($subject['islab']) ? 1500 : 0) + (!empty($subject['istutorial']) ? 1500 : 0);
}
$tuition = $totalUnits * 296;
$total = $tuition + 2050 + 150 + 50 + $extraFees;

if ($isSubmission && $error === '') {
	$subjectCodes = implode(',', array_keys($selectedSubjects));
	$status = '0';
	$insert = mysqli_prepare($connection, 'INSERT INTO student_subject (studentID, subjects, totalunits, approved) VALUES (?, ?, ?, ?)');
	if (!$insert) {
		error_log('Unable to prepare enrollment submission: ' . mysqli_error($connection));
		$error = 'Your enrollment request could not be saved. Please try again later.';
	} else {
		mysqli_stmt_bind_param($insert, 'ssis', $student['studnum'], $subjectCodes, $totalUnits, $status);
		$saved = mysqli_stmt_execute($insert);
		if (!$saved) {
			error_log('Unable to save enrollment submission: ' . mysqli_stmt_error($insert));
			$error = 'Your enrollment request could not be saved. Please try again later.';
		}
		mysqli_stmt_close($insert);
		if ($saved) {
			header('Location: enrollment-history.php?submitted=1');
			exit;
		}
	}
}
?>
<!doctype html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Review enrollment | Pinaasa National High School</title>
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
			<p class="eyebrow">ENROLLMENT REQUEST</p>
			<h1>Review your selection</h1>
			<p>Confirm your subject list and estimated fees before sending the request.</p>
		</section>
		<?php if ($error !== ''): ?>
			<p class="form-error" role="alert"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
			<a class="button button-secondary" href="enroll.php">Back to subjects</a>
		<?php else: ?>
			<section class="panel student-summary">
				<p><strong><?php echo htmlspecialchars(trim($student['fname'].' '.$student['minitial'].' '.$student['lname']), ENT_QUOTES, 'UTF-8'); ?></strong></p>
				<p><?php echo htmlspecialchars(strtoupper($student['course']), ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars($student['yearlvl'], ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars($student['studnum'], ENT_QUOTES, 'UTF-8'); ?></p>
			</section>
			<section class="panel">
				<div class="table-wrap">
					<table class="data-table">
						<thead><tr><th>Subject</th><th>Units</th><th>Room / Schedule</th><th>Instructor</th><th>Estimated fee</th></tr></thead>
						<tbody>
						<?php foreach ($selectedSubjects as $code => $subject):
							$subjectFee = ((int)$subject['numofunits'] * 296) + (!empty($subject['islab']) ? 1500 : 0) + (!empty($subject['istutorial']) ? 1500 : 0);
							$scheduleParts = array_filter(array($subject['room'], trim($subject['day'].' '.$subject['time'])), function ($part) { return trim($part) !== ''; });
						?>
							<tr>
								<td><strong><?php echo htmlspecialchars($code, ENT_QUOTES, 'UTF-8'); ?></strong><br><?php echo htmlspecialchars($subject['subjecttitle'], ENT_QUOTES, 'UTF-8'); ?></td>
								<td><?php echo (int)$subject['numofunits']; ?></td>
								<td><?php echo htmlspecialchars(implode(' · ', $scheduleParts), ENT_QUOTES, 'UTF-8'); ?></td>
								<td><?php echo htmlspecialchars($subject['instructor'], ENT_QUOTES, 'UTF-8'); ?></td>
								<td>&#8369;<?php echo number_format($subjectFee, 2); ?></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				</div>
				<div class="fee-summary">
					<p><?php echo $totalUnits; ?> total units · Tuition at &#8369;296 per unit</p>
					<p>Entrance, internet, and miscellaneous fees: &#8369;2,250.00</p>
					<strong>Estimated total: &#8369;<?php echo number_format($total, 2); ?></strong>
				</div>
				<p class="notice">This is an estimate based on the rates currently configured in the system. The registrar will review your request.</p>
				<form method="post" class="form-actions">
					<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
					<?php foreach (array_keys($selectedSubjects) as $code): ?>
						<input type="hidden" name="selected_subjects[]" value="<?php echo htmlspecialchars($code, ENT_QUOTES, 'UTF-8'); ?>">
					<?php endforeach; ?>
					<a class="button button-secondary" href="enroll.php">Edit selection</a>
					<button class="button button-primary" type="submit" name="submit_enrollment" value="1">Send to registrar</button>
				</form>
			</section>
		<?php endif; ?>
	</div>
</main>
<footer id="footer"><div class="shell"><span>Pinaasa National High School · Online Enrollment</span><span>Tahanan ng mga Nangangarap at Umaasa</span></div></footer>
</body>
</html>
