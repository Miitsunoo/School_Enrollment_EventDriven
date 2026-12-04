<?php
session_start();
include('logcheck.php');
include('includes/conn.php');

$connection = $GLOBALS['online_enroll_student_connection'];
$accountId = (int)($_SESSION['userID'] ?? 0);
$stmt = mysqli_prepare($connection, 'SELECT studnum FROM studenttbl WHERE accountID = ? LIMIT 1');
if (!$stmt) {
	error_log('Unable to prepare enrollment history profile query: ' . mysqli_error($connection));
	http_response_code(500);
	exit('Enrollment history could not be loaded. Please try again later.');
}
mysqli_stmt_bind_param($stmt, 'i', $accountId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$profile = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmt);
if (!$profile) {
	http_response_code(404);
	exit('The student profile linked to this account could not be found.');
}

$stmt = mysqli_prepare($connection, 'SELECT ID, subjects, totalunits, approved FROM student_subject WHERE studentID = ? ORDER BY ID DESC');
if (!$stmt) {
	error_log('Unable to prepare enrollment history query: ' . mysqli_error($connection));
	http_response_code(500);
	exit('Enrollment history could not be loaded. Please try again later.');
}
mysqli_stmt_bind_param($stmt, 's', $profile['studnum']);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$requests = array();
if ($result) {
	while ($row = mysqli_fetch_assoc($result)) {
		$requests[] = $row;
	}
}
mysqli_stmt_close($stmt);

$subjectsByCode = array();
$subjectResult = mysqli_query($connection, 'SELECT subjectcode, subjecttitle FROM subjecttbl');
if ($subjectResult) {
	while ($subject = mysqli_fetch_assoc($subjectResult)) {
		$subjectsByCode[$subject['subjectcode']] = $subject['subjecttitle'];
	}
}
?>
<!doctype html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Enrollment status | Pinaasa National High School</title>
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
			<h1>Enrollment status</h1>
			<p>Follow each enrollment request from submission through registrar review.</p>
		</section>
		<?php if (isset($_GET['submitted'])): ?>
			<p class="success-message" role="status">Your enrollment request was sent to the registrar.</p>
		<?php endif; ?>
		<?php if (!$requests): ?>
			<section class="panel empty-state"><h2>No enrollment requests yet</h2><p>Your submitted requests will appear here with their review status.</p><a class="button button-primary" href="enroll.php">Start enrollment</a></section>
		<?php else: ?>
			<div class="request-list">
			<?php foreach ($requests as $request):
				$approved = (string)$request['approved'] === '1';
				$codes = array_values(array_filter(array_map('trim', explode(',', (string)$request['subjects']))));
			?>
				<article class="panel request-card">
					<div class="request-topline">
						<div><p class="eyebrow">REQUEST #<?php echo (int)$request['ID']; ?></p><h2><?php echo count($codes); ?> subject<?php echo count($codes) === 1 ? '' : 's'; ?> · <?php echo (int)$request['totalunits']; ?> units</h2></div>
						<span class="status-badge <?php echo $approved ? 'status-approved' : 'status-pending'; ?>"><?php echo $approved ? 'Approved' : 'Pending review'; ?></span>
					</div>
					<ul class="subject-chips">
					<?php foreach ($codes as $code): ?>
						<li><strong><?php echo htmlspecialchars($code, ENT_QUOTES, 'UTF-8'); ?></strong><?php if (isset($subjectsByCode[$code])): ?> · <?php echo htmlspecialchars($subjectsByCode[$code], ENT_QUOTES, 'UTF-8'); ?><?php endif; ?></li>
					<?php endforeach; ?>
					</ul>
					<div class="progress-track" aria-label="<?php echo $approved ? 'Approved' : 'Pending registrar review'; ?>">
						<span class="progress-step is-complete">Submitted</span><span class="progress-line <?php echo $approved ? 'is-complete' : ''; ?>"></span><span class="progress-step <?php echo $approved ? 'is-complete' : ''; ?>">Registrar review</span><span class="progress-line <?php echo $approved ? 'is-complete' : ''; ?>"></span><span class="progress-step <?php echo $approved ? 'is-complete' : ''; ?>">Approved</span>
					</div>
				</article>
			<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</main>
<footer id="footer"><div class="shell"><span>Pinaasa National High School · Online Enrollment</span><span>Tahanan ng mga Nangangarap at Umaasa</span></div></footer>
</body>
</html>
