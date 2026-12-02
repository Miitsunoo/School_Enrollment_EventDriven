<?php
session_start();
include('logcheck.php');
include('includes/conn.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	header('Location: subjectreg.php');
	exit;
}
$connection = $GLOBALS['online_enroll_admin_connection'];
$token = $_POST['csrf_token'] ?? '';
$subjectId = filter_var($_POST['subject_id'] ?? null, FILTER_VALIDATE_INT);
if (!is_string($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
	http_response_code(400);
	exit('This request expired. Return to the subject list and try again.');
}
if (!$subjectId || $subjectId < 1) {
	http_response_code(400);
	exit('The subject ID is invalid.');
}
$stmt = mysqli_prepare($connection, 'DELETE FROM subjecttbl WHERE ID = ?');
if (!$stmt) {
	error_log('Unable to prepare subject deletion: ' . mysqli_error($connection));
	http_response_code(500);
	exit('The subject could not be deleted.');
}
mysqli_stmt_bind_param($stmt, 'i', $subjectId);
$deleted = mysqli_stmt_execute($stmt);
$affected = mysqli_stmt_affected_rows($stmt);
if (!$deleted) {
	error_log('Unable to delete subject: ' . mysqli_stmt_error($stmt));
	mysqli_stmt_close($stmt);
	http_response_code(500);
	exit('The subject could not be deleted.');
}
mysqli_stmt_close($stmt);
header('Location: subjectreg.php?' . ($affected === 1 ? 'deleted=1' : 'missing=1'));
exit;
?>
