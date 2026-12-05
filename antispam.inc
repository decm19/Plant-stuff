<?php
/*
 * File:        antispam.inc
 * Author:      LYH
 * Description: Anti-spam helpers for the enquiry form. A visitor (by IP
 *              address) may submit at most ANTISPAM_LIMIT enquiries within
 *              ANTISPAM_WINDOW minutes. After that, access is blocked until
 *              the oldest submission falls out of the window.
 *              Uses the submission_log table created in db/init.php.
 */
define("ANTISPAM_LIMIT", 3);     /* submissions allowed ...            */
define("ANTISPAM_WINDOW", 10);   /* ... within this many minutes       */

/* Returns 0 if the visitor may submit, otherwise the minutes left to wait */
function antispam_wait_minutes($conn) {
	$ip     = isset($_SERVER["REMOTE_ADDR"]) ? $_SERVER["REMOTE_ADDR"] : "unknown";
	$window = ANTISPAM_WINDOW;

	$stmt = mysqli_prepare($conn,
		"SELECT COUNT(*),
		        TIMESTAMPDIFF(SECOND, NOW(), DATE_ADD(MIN(submitted_at), INTERVAL ? MINUTE))
		 FROM submission_log
		 WHERE ip_address = ? AND submitted_at > DATE_SUB(NOW(), INTERVAL ? MINUTE)");
	mysqli_stmt_bind_param($stmt, "isi", $window, $ip, $window);
	mysqli_stmt_execute($stmt);
	$row = mysqli_fetch_row(mysqli_stmt_get_result($stmt));
	mysqli_stmt_close($stmt);

	if ((int)$row[0] >= ANTISPAM_LIMIT) {
		return max(1, (int)ceil((int)$row[1] / 60));
	}
	return 0;
}

/* Records one successful submission for this visitor */
function antispam_record($conn) {
	$ip = isset($_SERVER["REMOTE_ADDR"]) ? $_SERVER["REMOTE_ADDR"] : "unknown";
	$stmt = mysqli_prepare($conn, "INSERT INTO submission_log (ip_address) VALUES (?)");
	mysqli_stmt_bind_param($stmt, "s", $ip);
	mysqli_stmt_execute($stmt);
	mysqli_stmt_close($stmt);
}
