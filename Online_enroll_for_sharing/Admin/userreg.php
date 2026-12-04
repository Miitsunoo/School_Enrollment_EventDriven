<?php
session_start();
include('logcheck.php');
include('includes/conn.php');

$connection = $GLOBALS['online_enroll_admin_connection'];
if (empty($_SESSION['csrf_token'])) {
	$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$result = mysqli_query($connection, 'SELECT ID, accountID, studnum, fname, minitial, lname, course, yearlvl FROM studenttbl ORDER BY studnum ASC');
if (!$result) {
	error_log('Unable to load student accounts: ' . mysqli_error($connection));
	http_response_code(500);
	exit('The student list could not be loaded. Please try again later.');
}
?>
<!doctype html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Manage students | Pinaasa National High School</title>
	<link href="style.css?v=20261204-1" rel="stylesheet" type="text/css">
</head>
<body>
<header class="site-header">
	<a class="brand" href="adminindex.php"><img src="../logo.jpg?v=20261204-1" alt="Pinaasa National High School seal"><span><strong>Pinaasa National High School</strong><small>Enrollment Administration</small></span></a>
</header>
<nav class="container"><?php include('includes/menu1.php'); ?></nav>
<main id="main">
	<div class="shell">
		<section class="page-heading page-heading-row">
			<div><p class="eyebrow">STUDENT DIRECTORY</p><h1>Manage students</h1><p>Maintain student records and enrollment portal access.</p></div>
			<div class="heading-actions"><a class="button button-secondary" href="adminedit.php">Administrator account</a><a class="button button-primary" href="addnewuser.php">Add student</a></div>
		</section>
		<?php if (isset($_GET['saved'])): ?><p class="success-message" role="status">Student account saved.</p><?php endif; ?>
		<?php if (isset($_GET['deleted'])): ?><p class="success-message" role="status">Student account deleted.</p><?php endif; ?>
		<?php if (isset($_GET['missing'])): ?><p class="notice" role="status">That student account was already removed.</p><?php endif; ?>
		<section class="panel">
			<div class="table-wrap">
				<table class="data-table">
					<thead><tr><th>Student number</th><th>Student name</th><th>Year / Section</th><th>Course</th><th>Actions</th></tr></thead>
					<tbody>
					<?php if (mysqli_num_rows($result) === 0): ?>
						<tr><td colspan="5" class="empty-cell">No student accounts have been added yet.</td></tr>
					<?php else: while ($student = mysqli_fetch_assoc($result)):
						$studentName = trim($student['fname'].' '.$student['minitial'].' '.$student['lname']);
					?>
						<tr>
							<td><strong><?php echo htmlspecialchars($student['studnum'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
							<td><?php echo htmlspecialchars($studentName, ENT_QUOTES, 'UTF-8'); ?></td>
							<td><?php echo htmlspecialchars($student['yearlvl'], ENT_QUOTES, 'UTF-8'); ?></td>
							<td><?php echo htmlspecialchars(strtoupper($student['course']), ENT_QUOTES, 'UTF-8'); ?></td>
							<td class="table-actions">
								<a class="button button-secondary" href="addnewuser.php?accid=<?php echo (int)$student['ID']; ?>">Edit</a>
								<form method="post" action="deletecurruser.php" onsubmit="return confirm('Delete this student account?');">
									<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
									<input type="hidden" name="student_id" value="<?php echo (int)$student['ID']; ?>">
									<button class="button button-danger" type="submit">Delete</button>
								</form>
							</td>
						</tr>
					<?php endwhile; endif; ?>
					</tbody>
				</table>
			</div>
		</section>
	</div>
</main>
<footer id="footer"><div class="shell"><span>Pinaasa National High School · Online Enrollment</span><span>Tahanan ng mga Nangangarap at Umaasa</span></div></footer>
</body>
</html>
