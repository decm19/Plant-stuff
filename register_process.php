<?php
// If this page is opened directly (not by submitting the form), go back to the form
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
	header("Location: register.php");
	exit;
}

$conn = include "db/connect.php";   
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$errors  = [];
$success = false;

$fname    = trim($_POST["fname"] ?? "");
$lname    = trim($_POST["lname"] ?? "");
$email    = trim($_POST["email"] ?? "");
$username = trim($_POST["username"] ?? "");
$password = $_POST["password"] ?? "";
$address  = trim($_POST["address"] ?? "");
$city     = trim($_POST["cityname"] ?? "");
$state    = trim($_POST["state"] ?? "");
$postcode = trim($_POST["postcode"] ?? "");
$phone    = trim($_POST["phone"] ?? "");

$valid_states = ["Johor","Kedah","Kelantan","Melaka","Negeri Sembilan","Pahang",
	"Penang","Perak","Perlis","Selangor","Terengganu","Kuala Lumpur",
	"Putrajaya","Sabah","Sarawak","Labuan"];

// 1. Server-side validation
if (!preg_match('/^[A-Za-z]{1,25}$/', $fname))    $errors[] = "First name must be 1-25 letters only.";
if (!preg_match('/^[A-Za-z]{1,25}$/', $lname))    $errors[] = "Last name must be 1-25 letters only.";
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100)
                                                  $errors[] = "Please enter a valid email address.";
if (!preg_match('/^[A-Za-z]{1,25}$/', $username)) $errors[] = "Username must be 1-25 letters only.";
if (strlen($password) < 8)                        $errors[] = "Password must be at least 8 characters.";
if ($address === "" || strlen($address) > 40)     $errors[] = "Street address is required (max 40 characters).";
if ($city === "" || strlen($city) > 20)           $errors[] = "City is required (max 20 characters).";
if (!in_array($state, $valid_states, true))       $errors[] = "Please select a valid state.";
if (!preg_match('/^\d{5}$/', $postcode))          $errors[] = "Postcode must be 5 digits.";
if (!preg_match('/^\(\d{2}\) +\d{4}-\d{4}$/', $phone))
                                                  $errors[] = "Phone must be in the format (##) ####-####.";

// 2. Check whether the username / email is already used (users and register tables)
if (empty($errors)) {
	$stmt = mysqli_prepare($conn,
		"SELECT username, email FROM users WHERE username = ? OR email = ?
		 UNION
		 SELECT username, email FROM register WHERE username = ? OR email = ?");
	mysqli_stmt_bind_param($stmt, "ssss", $username, $email, $username, $email);
	mysqli_stmt_execute($stmt);
	mysqli_stmt_store_result($stmt);
	if (mysqli_stmt_num_rows($stmt) > 0) {
		$errors[] = "That username or email is already registered.";
	}
	mysqli_stmt_close($stmt);
}

// 3. Insert into register and users (transaction)
if (empty($errors)) {
	mysqli_begin_transaction($conn);
	try {
		$stmt = mysqli_prepare($conn,
			"INSERT INTO register (firstname, lastname, email, username,
			                       address_street, address_city, address_state,
			                       address_postcode, phone)
			 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
		mysqli_stmt_bind_param($stmt, "sssssssss",
			$fname, $lname, $email, $username,
			$address, $city, $state, $postcode, $phone);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_close($stmt);

		$hash = password_hash($password, PASSWORD_DEFAULT);
		$stmt = mysqli_prepare($conn,
			"INSERT INTO users (firstname, lastname, email, username, password_hash)
			 VALUES (?, ?, ?, ?, ?)");
		mysqli_stmt_bind_param($stmt, "sssss",
			$fname, $lname, $email, $username, $hash);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_close($stmt);

		mysqli_commit($conn);
		$success = true;
	} catch (mysqli_sql_exception $ex) {
		mysqli_rollback($conn);
		$errors[] = "Could not save your registration. Please try again later.";
	}
}
mysqli_close($conn);

function e($s) { return htmlspecialchars($s, ENT_QUOTES, "UTF-8"); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<meta name="description" content="Register Process" />
	<meta name="keywords" content="FloraDB" />
	<meta name="author" content="VWZ" />
	<title>Register Process</title>
	<link rel="stylesheet" href="style/style.css">
</head>
<body class="page-form">
<?php include "header.php" ?>

<main class="form-main">
<section>

<?php if ($success): ?>
	<h1>Registration Successful</h1>
	<p>
	Welcome <?php echo e($fname); ?> <?php echo e($lname); ?><br/>
	Your username is: <?php echo e($username); ?><br/>
	Your email address is: <?php echo e($email); ?><br/>
	Telephone: <?php echo e($phone); ?><br/>
	Your address is: <?php echo e($address); ?>, <?php echo e($postcode); ?> <?php echo e($city); ?>, <?php echo e($state); ?>
	</p>
<?php else: ?>
	<h1>Registration Failed</h1>
	<p>Please fix the following problems:</p>
	<ul>
	<?php foreach ($errors as $err): ?>
		<li><?php echo e($err); ?></li>
	<?php endforeach; ?>
	</ul>
	<p><a href="register.php">Back to the registration form</a></p>
<?php endif; ?>

</section>
</main>

<?php include "footer.php" ?>
</body>
</html>