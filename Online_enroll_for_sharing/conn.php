<?php
mysqli_report(MYSQLI_REPORT_OFF);

$databaseHost = getenv('ONLINE_ENROLL_DB_HOST');
$databaseUser = getenv('ONLINE_ENROLL_DB_USER');
$databasePassword = getenv('ONLINE_ENROLL_DB_PASSWORD');
$databaseName = getenv('ONLINE_ENROLL_DB_NAME');

$databaseHost = $databaseHost !== false && $databaseHost !== '' ? $databaseHost : 'localhost';
$databaseUser = $databaseUser !== false && $databaseUser !== '' ? $databaseUser : 'root';
$databasePassword = $databasePassword !== false ? $databasePassword : '';
$databaseName = $databaseName !== false && $databaseName !== '' ? $databaseName : 'online_enroll';

$GLOBALS['online_enroll_connection'] = mysqli_connect($databaseHost, $databaseUser, $databasePassword, $databaseName);
if (!$GLOBALS['online_enroll_connection']) {
	error_log('Online enrollment database connection failed: ' . mysqli_connect_error());
	http_response_code(500);
	exit('Database connection unavailable. Check the enrollment database settings.');
}
if (!mysqli_set_charset($GLOBALS['online_enroll_connection'], 'utf8')) {
	error_log('Unable to set database connection character set: ' . mysqli_error($GLOBALS['online_enroll_connection']));
	http_response_code(500);
	exit('Database connection could not be initialized.');
}
$passwordColumn = mysqli_query(
	$GLOBALS['online_enroll_connection'],
	"SELECT CHARACTER_MAXIMUM_LENGTH AS column_length FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usertbl' AND COLUMN_NAME = 'password'"
);
$passwordColumnRow = $passwordColumn ? mysqli_fetch_assoc($passwordColumn) : null;
if (!$passwordColumnRow || (int)$passwordColumnRow['column_length'] < 255) {
	error_log('The usertbl.password column must be VARCHAR(255). Apply the password hash capacity migration.');
	http_response_code(500);
	exit('Database schema is not ready. Import the schema and apply the password migration.');
}

if (!function_exists('mysql_connect')) {
	function mysql_connect($server = null, $username = null, $password = null)
	{
		return $GLOBALS['online_enroll_connection'];
	}

	function mysql_select_db($database_name, $link_identifier = null)
	{
		$connection = $link_identifier ?: $GLOBALS['online_enroll_connection'];
		$selected = mysqli_select_db($connection, $database_name);
		if (!$selected) {
			error_log('Database selection failed: ' . mysqli_error($connection));
			trigger_error('Database selection failed.', E_USER_ERROR);
		}
		return $selected;
	}

	function mysql_query($query, $link_identifier = null)
	{
		$connection = $link_identifier ?: $GLOBALS['online_enroll_connection'];
		$result = mysqli_query($connection, $query);
		if ($result === false) {
			error_log('Database query failed: ' . mysqli_error($connection));
			trigger_error('Database query failed.', E_USER_ERROR);
		}
		return $result;
	}

	function mysql_fetch_array($result, $result_type = MYSQLI_BOTH)
	{
		return mysqli_fetch_array($result, $result_type);
	}

	function mysql_num_rows($result)
	{
		return mysqli_num_rows($result);
	}
}
?>
