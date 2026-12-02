<?php
session_start();
include('logcheck.php');
include('includes/conn.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	header('Location: userreg.php');
	exit;
}
$connection = $GLOBALS['online_enroll_admin_connection'];
$token = $_POST['csrf_token'] ?? '';
$studentId = filter_var($_POST['student_id'] ?? null, FILTER_VALIDATE_INT);
if (!is_string($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
	http_response_code(400);
	exit('This request expired. Return to the student list and try again.');
}
if (!$studentId || $studentId < 1) {
	http_response_code(400);
	exit('The student ID is invalid.');
}
$stmt = mysqli_prepare($connection, 'SELECT accountID FROM studenttbl WHERE ID = ? LIMIT 1');
if (!$stmt) {
	error_log('Unable to prepare student account lookup for deletion: ' . mysqli_error($connection));
	http_response_code(500);
	exit('The student account could not be deleted.');
}
mysqli_stmt_bind_param($stmt, 'i', $studentId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$student = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmt);
if (!$student) {
	header('Location: userreg.php?missing=1');
	exit;
}
$accountId = (int)$student['accountID'];
if (!mysqli_begin_transaction($connection)) {
	error_log('Unable to begin student account deletion transaction: ' . mysqli_error($connection));
	http_response_code(500);
	exit('The student account could not be deleted.');
}
$stmt = mysqli_prepare($connection, "DELETE FROM usertbl WHERE ID = ? AND user_type = 'student'");
if (!$stmt) {
	error_log('Unable to prepare student account deletion: ' . mysqli_error($connection));
	mysqli_rollback($connection);
	http_response_code(500);
	exit('The student account could not be deleted.');
}
mysqli_stmt_bind_param($stmt, 'i', $accountId);
$accountDeleted = mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) === 1;
if (!$accountDeleted) {
	error_log('Student account deletion failed for student record ' . $studentId . ': ' . mysqli_stmt_error($stmt));
}
mysqli_stmt_close($stmt);
if (!$accountDeleted) {
	mysqli_rollback($connection);
	http_response_code(500);
	exit('The student account could not be deleted.');
}
$stmt = mysqli_prepare($connection, 'DELETE FROM studenttbl WHERE ID = ?');
if (!$stmt) {
	error_log('Unable to prepare student profile deletion: ' . mysqli_error($connection));
	mysqli_rollback($connection);
	http_response_code(500);
	exit('The student account could not be deleted.');
}
mysqli_stmt_bind_param($stmt, 'i', $studentId);
$profileDeleted = mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) === 1;
if (!$profileDeleted) {
	error_log('Student profile deletion failed for student record ' . $studentId . ': ' . mysqli_stmt_error($stmt));
}
mysqli_stmt_close($stmt);
if (!$profileDeleted) {
	mysqli_rollback($connection);
	http_response_code(500);
	exit('The student account could not be deleted.');
}
if (!mysqli_commit($connection)) {
	error_log('Unable to commit student account deletion: ' . mysqli_error($connection));
	mysqli_rollback($connection);
	http_response_code(500);
	exit('The student account could not be deleted.');
}
header('Location: userreg.php?deleted=1');
exit;
?>
