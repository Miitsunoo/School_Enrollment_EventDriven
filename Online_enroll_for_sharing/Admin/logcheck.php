<?php
if (empty($_SESSION['logcheck']) || ($_SESSION['type'] ?? '') !== 'admin') {
	header('Location: ../index.php');
	exit;
}
?>