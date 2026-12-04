<?php
session_start();
include('logcheck.php');
include('includes/conn.php');

$connection = $GLOBALS['online_enroll_admin_connection'];
if (empty($_SESSION['csrf_token'])) {
	$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve'])) {
	$submittedToken = $_POST['csrf_token'] ?? '';
	$requestId = filter_var($_POST['request_id'] ?? null, FILTER_VALIDATE_INT);
	if (!is_string($submittedToken) || !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
		http_response_code(400);
		$message = 'This request expired. Refresh the page and try again.';
	} elseif (!$requestId || $requestId < 1) {
		http_response_code(400);
		$message = 'The enrollment request ID is invalid.';
	} else {
		$stmt = mysqli_prepare($connection, "UPDATE student_subject SET approved = '1' WHERE ID = ? AND approved = '0'");
		if (!$stmt) {
			error_log('Unable to prepare enrollment approval: ' . mysqli_error($connection));
			$message = 'The enrollment request could not be updated. Please try again.';
		} else {
			mysqli_stmt_bind_param($stmt, 'i', $requestId);
			$updated = mysqli_stmt_execute($stmt);
			$changed = mysqli_stmt_affected_rows($stmt);
			if (!$updated) {
				error_log('Unable to approve enrollment request: ' . mysqli_stmt_error($stmt));
				$message = 'The enrollment request could not be updated. Please try again.';
			} elseif ($changed === 0) {
				$message = 'This request is no longer pending review.';
			} else {
				$message = 'Enrollment request approved.';
			}
			mysqli_stmt_close($stmt);
		}
	}
}

$query = "SELECT ss.ID, ss.studentID, ss.subjects, ss.totalunits, ss.approved, st.fname, st.minitial, st.lname, st.course, st.yearlvl FROM student_subject ss LEFT JOIN studenttbl st ON st.studnum = ss.studentID ORDER BY (ss.approved = '0') DESC, ss.ID DESC";
$result = mysqli_query($connection, $query);
if (!$result) {
	error_log('Unable to load enrollment requests: ' . mysqli_error($connection));
	http_response_code(500);
	exit('Enrollment requests could not be loaded. Please try again later.');
}
$requests = array();
while ($row = mysqli_fetch_assoc($result)) {
	$requests[] = $row;
}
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
	<title>Enrollment requests | Pinaasa National High School</title>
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
			<p class="eyebrow">REGISTRAR WORKSPACE</p>
			<h1>Enrollment requests</h1>
			<p>Review student subject selections and approve completed requests.</p>
		</section>
		<?php if ($message !== ''): ?><p class="success-message" role="status"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
		<?php if (!$requests): ?>
			<section class="panel empty-state"><h2>All caught up</h2><p>There are no enrollment requests to review.</p></section>
		<?php else: ?>
			<div class="request-list">
			<?php foreach ($requests as $request):
				$approved = (string)$request['approved'] === '1';
				$codes = array_values(array_filter(array_map('trim', explode(',', (string)$request['subjects']))));
				$studentName = trim(($request['fname'] ?? '').' '.($request['minitial'] ?? '').' '.($request['lname'] ?? ''));
			?>
				<article class="panel request-card">
					<div class="request-topline">
						<div><p class="eyebrow">REQUEST #<?php echo (int)$request['ID']; ?></p><h2><?php echo htmlspecialchars($studentName !== '' ? $studentName : 'Student record unavailable', ENT_QUOTES, 'UTF-8'); ?></h2><p><?php echo htmlspecialchars($request['studentID'], ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars(strtoupper($request['course'] ?? ''), ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars($request['yearlvl'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p></div>
						<span class="status-badge <?php echo $approved ? 'status-approved' : 'status-pending'; ?>"><?php echo $approved ? 'Approved' : 'Pending review'; ?></span>
					</div>
					<ul class="subject-chips">
					<?php foreach ($codes as $code): ?>
						<li><strong><?php echo htmlspecialchars($code, ENT_QUOTES, 'UTF-8'); ?></strong><?php if (isset($subjectsByCode[$code])): ?> · <?php echo htmlspecialchars($subjectsByCode[$code], ENT_QUOTES, 'UTF-8'); ?><?php endif; ?></li>
					<?php endforeach; ?>
					</ul>
					<div class="request-bottom"><span><?php echo (int)$request['totalunits']; ?> units · <?php echo count($codes); ?> subjects</span>
						<?php if (!$approved): ?>
							<form method="post"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>"><input type="hidden" name="request_id" value="<?php echo (int)$request['ID']; ?>"><button class="button button-primary" type="submit" name="approve" value="1">Approve request</button></form>
						<?php endif; ?>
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
