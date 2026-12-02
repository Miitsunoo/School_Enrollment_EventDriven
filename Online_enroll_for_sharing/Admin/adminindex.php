<?php
session_start();
include('logcheck.php');
include('includes/conn.php');

$connection = $GLOBALS['online_enroll_admin_connection'];
$queries = array(
	'students' => 'SELECT COUNT(*) AS total FROM studenttbl',
	'subjects' => 'SELECT COUNT(*) AS total FROM subjecttbl',
	'pending' => "SELECT COUNT(*) AS total FROM student_subject WHERE approved = '0'"
);
$stats = array();
foreach ($queries as $name => $query) {
	$result = mysqli_query($connection, $query);
	if (!$result) {
		error_log('Unable to load admin dashboard statistic: ' . mysqli_error($connection));
		http_response_code(500);
		exit('The dashboard could not be loaded. Please try again later.');
	}
	$row = mysqli_fetch_assoc($result);
	$stats[$name] = (int)$row['total'];
}
?>
<!doctype html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Administration | John Paul College</title>
	<link href="style.css" rel="stylesheet" type="text/css">
</head>
<body>
<header class="site-header">
	<a class="brand" href="adminindex.php"><img src="../logo.jpg" alt="John Paul College crest"><span><strong>John Paul College</strong><small>Enrollment Administration</small></span></a>
</header>
<nav class="container"><?php include('includes/menu1.php'); ?></nav>
<main id="main">
	<div class="shell">
		<section class="dashboard-intro">
			<div><p class="eyebrow">REGISTRAR WORKSPACE</p><h1>Good day, <?php echo htmlspecialchars($_SESSION['username'] ?? 'Administrator', ENT_QUOTES, 'UTF-8'); ?></h1><p>Keep student records, academic subjects, and enrollment requests moving smoothly.</p></div>
			<a class="button button-primary" href="enrollment-requests.php">Review enrollments</a>
		</section>
		<section class="dashboard-stats" aria-label="System overview">
			<article class="stat-card"><span>Pending requests</span><strong><?php echo $stats['pending']; ?></strong><a href="enrollment-requests.php">View queue</a></article>
			<article class="stat-card"><span>Registered students</span><strong><?php echo $stats['students']; ?></strong><a href="userreg.php">Manage students</a></article>
			<article class="stat-card"><span>Available subjects</span><strong><?php echo $stats['subjects']; ?></strong><a href="subjectreg.php">Manage catalog</a></article>
		</section>
		<section class="dashboard-grid">
			<article class="panel dashboard-card">
				<p class="eyebrow">QUICK ACTIONS</p><h2>Manage the essentials</h2>
				<div class="quick-links"><a href="enrollment-requests.php"><span>Enrollment requests</span><small>Review submitted student choices</small></a><a href="userreg.php"><span>Student accounts</span><small>Update student records and access</small></a><a href="subjectreg.php"><span>Subject catalog</span><small>Maintain offerings and schedules</small></a></div>
			</article>
			<article class="panel dashboard-card">
				<p class="eyebrow">CAMPUS LIFE</p><h2>Our school community</h2>
				<div class="photo-pair"><img src="news1.jpg" alt="John Paul College administrators"><img src="news2.jpg" alt="Students gathered for a school event"></div>
				<p class="muted-copy">A welcoming learning community in Odiong, Roxas, Oriental Mindoro.</p>
			</article>
		</section>
	</div>
</main>
<footer id="footer"><div class="shell"><span>John Paul College · Online Enrollment</span><span>Learning with purpose</span></div></footer>
</body>
</html>
