<?php
if (empty($_SESSION['logcheck']) || ($_SESSION['type'] ?? '') !== 'student') {
	header('Location: ../index.php');
	exit;
}
?>