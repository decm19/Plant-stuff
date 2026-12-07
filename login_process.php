<?php
/*
 * File:        login_process.php
 * Author:      VWZ, OYY
 * Description: Checks the username and password against the users table.
 *              On success it starts a session and sends admins to the
 *              admin pages and normal users to the home page.
 */
session_start();

/* Only accept data coming from the login form */
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
	header("Location: login.php");
	exit;
}

/* Escape a value for safe display in HTML */
function e($s) {
	return htmlspecialchars($s, ENT_QUOTES, "UTF-8");
}

$username = trim($_POST["username"] ?? "");
$password = $_POST["password"] ?? "";

if ($username !== "" && $password !== "") {
	$conn = include "db/connect.php";

	// MySQL compares text without case by default, so "admin" also finds "Admin"
	$stmt = mysqli_prepare($conn,
		"SELECT id, username, password_hash, role FROM users WHERE username = ?");
	mysqli_stmt_bind_param($stmt, "s", $username);
	mysqli_stmt_execute($stmt);
	$result = mysqli_stmt_get_result($stmt);
	$user = mysqli_fetch_assoc($result);
	mysqli_stmt_close($stmt);
	mysqli_close($conn);

	if ($user) {
		// The admin password is case-insensitive, so compare it in lowercase
		$typed = ($user["role"] === "admin") ? strtolower($password) : $password;

		if (password_verify($typed, $user["password_hash"])) {
			session_regenerate_id(true);   // new session id after login
			$_SESSION["user_id"]  = $user["id"];
			$_SESSION["username"] = $user["username"];
			$_SESSION["role"]     = $user["role"];

			if ($user["role"] === "admin") {
				header("Location: view_register.php");
			} else {
				header("Location: index.php");
			}
			exit;
		}
	}
}

/* Reaching this point means the login failed */
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<meta name="description" content="Login result" />
	<meta name="keywords" content="FloraDB" />
	<meta name="author" content="VWZ" />
	<title>Login Failed</title>
	<link rel="stylesheet" href="style/style.css">
</head>
<body class="page-form">
<?php include "header.php" ?>

<main class="form-main">
<section>
	<h1>Login Failed</h1>
	<p>The username or password is incorrect. Please try again.</p>
	<p><a href="login.php">Back to Login</a></p>
</section>
</main>

<?php include "footer.php" ?>
</body>
</html>
