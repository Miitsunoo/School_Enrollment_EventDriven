<?php
session_start();
include('logcheck.php');
include('includes/conn.php');

$connection = $GLOBALS['online_enroll_admin_connection'];
if (empty($_SESSION['csrf_token'])) {
	$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$result = mysqli_query($connection, 'SELECT ID, subjectcode, subjecttitle, numofunits, course_con FROM subjecttbl ORDER BY subjectcode ASC');
if (!$result) {
	error_log('Unable to load subjects: ' . mysqli_error($connection));
	http_response_code(500);
	exit('The subject list could not be loaded. Please try again later.');
}
?>
<!doctype html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Manage subjects | Pinaasa National High School</title>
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
			<div><p class="eyebrow">ACADEMIC CATALOG</p><h1>Manage subjects</h1><p>Keep the catalog and class details up to date for student enrollment.</p></div>
			<a class="button button-primary" href="addnewsubj.php">Add subject</a>
		</section>
		<?php if (isset($_GET['saved'])): ?><p class="success-message" role="status">Subject details saved.</p><?php endif; ?>
		<?php if (isset($_GET['deleted'])): ?><p class="success-message" role="status">Subject deleted.</p><?php endif; ?>
		<?php if (isset($_GET['missing'])): ?><p class="notice" role="status">That subject was already removed.</p><?php endif; ?>
		<section class="panel">
			<div class="table-wrap">
				<table class="data-table">
					<thead><tr><th>Subject code</th><th>Subject title</th><th>Course</th><th>Units</th><th>Actions</th></tr></thead>
					<tbody>
					<?php if (mysqli_num_rows($result) === 0): ?>
						<tr><td colspan="5" class="empty-cell">No subjects have been added yet.</td></tr>
					<?php else: while ($subject = mysqli_fetch_assoc($result)): ?>
						<tr>
							<td><strong><?php echo htmlspecialchars($subject['subjectcode'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
							<td><?php echo htmlspecialchars($subject['subjecttitle'], ENT_QUOTES, 'UTF-8'); ?></td>
							<td><?php echo htmlspecialchars(strtoupper($subject['course_con']), ENT_QUOTES, 'UTF-8'); ?></td>
							<td><?php echo (int)$subject['numofunits']; ?></td>
							<td class="table-actions">
								<a class="button button-secondary" href="addnewsubj.php?accid=<?php echo (int)$subject['ID']; ?>">Edit</a>
								<form method="post" action="deletecurrsubj.php" onsubmit="return confirm('Delete this subject?');">
									<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
									<input type="hidden" name="subject_id" value="<?php echo (int)$subject['ID']; ?>">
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
