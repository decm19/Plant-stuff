<?php
/*
 * File:        view_register.php
 * Author:      VWZ
 * Description: Admin page that lists every registration stored in the
 *              register table. Admins can search by username, sort by
 *              column and jump to the other admin view pages.
 */

/* Only logged-in admins may see this page */
include "admin_check.php";

$conn = include "db/connect.php";

/* Escape a value for safe display in HTML */
function e($s) {
	return htmlspecialchars((string)$s, ENT_QUOTES, "UTF-8");
}

/* Columns the admin is allowed to sort by (whitelist stops SQL injection) */
$sortable = array(
	"id"       => "id",
	"name"     => "firstname",
	"username" => "username",
	"date"     => "reg_date"
);
$sort  = (isset($_GET["sort"]) && isset($sortable[$_GET["sort"]])) ? $_GET["sort"] : "id";
$order = (isset($_GET["order"]) && $_GET["order"] === "asc") ? "asc" : "desc";
$search = isset($_GET["search"]) ? trim($_GET["search"]) : "";

/* Build a link for a sortable column header; clicking again flips the order */
function sort_link($key, $label, $sort, $order, $search) {
	$next  = ($sort === $key && $order === "desc") ? "asc" : "desc";
	$arrow = ($sort === $key) ? ($order === "asc" ? " &#9650;" : " &#9660;") : "";
	$url   = "view_register.php?sort=" . $key . "&amp;order=" . $next;
	if ($search !== "") {
		$url .= "&amp;search=" . urlencode($search);
	}
	return '<a class="styleless_link styleless_link_hover" href="' . $url . '">' . $label . $arrow . '</a>';
}

/* Summary figures shown above the table */
$total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM register"))["c"];
$this_month = mysqli_fetch_assoc(mysqli_query($conn,
	"SELECT COUNT(*) AS c FROM register
	 WHERE YEAR(reg_date) = YEAR(CURDATE()) AND MONTH(reg_date) = MONTH(CURDATE())"))["c"];

/* Main query: password is never selected */
$sql = "SELECT id, firstname, lastname, email, username,
               address_street, address_city, address_state,
               address_postcode, phone, reg_date
        FROM register";
if ($search !== "") {
	$sql .= " WHERE username LIKE ?";
}
$sql .= " ORDER BY " . $sortable[$sort] . " " . $order;

$stmt = mysqli_prepare($conn, $sql);
if ($search !== "") {
	$like = "%" . $search . "%";
	mysqli_stmt_bind_param($stmt, "s", $like);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<meta name="description" content="Admin view of all registrations" />
	<meta name="keywords" content="FloraDB, admin, register" />
	<meta name="author" content="VWZ" />
	<title>View Registrations</title>
	<link rel="stylesheet" href="style/style.css">
</head>
<body class="page-form">
<?php include "header.php" ?>

<main class="width-100 width-max-80 margin-horizontal-auto m-vertical-2">
<section>
	<h1>Registered Users</h1>

	<!-- Admin navigation between the view pages (only reachable after admin login) -->
	<nav class="family-buttons" aria-label="Admin pages">
		<a class="family-btn" href="view_register.php" aria-current="page">Registrations</a>
		<a class="family-btn" href="view_enquiry.php">Enquiries</a>
		<a class="family-btn" href="view_contribute.php">Contributions</a>
		<a class="family-btn" href="view_users.php">Users</a>
		<a class="family-btn" href="view_plants.php">Plants</a>
		<a class="family-btn" href="logout.php">Log out</a>
	</nav>
	<br/>

	<!-- Summary -->
	<p>
		Total registered users: <strong><?php echo e($total); ?></strong><br/>
		New this month: <strong><?php echo e($this_month); ?></strong>
	</p>

	<!-- Search by username -->
	<form method="get" action="view_register.php">
		<p>
			<label for="search">Search by username:</label>
			<input type="text" id="search" name="search" maxlength="50" value="<?php echo e($search); ?>" />
			<input type="hidden" name="sort" value="<?php echo e($sort); ?>" />
			<input type="hidden" name="order" value="<?php echo e($order); ?>" />
			<button type="submit">Search</button>
			<?php if ($search !== "") { ?>
				<a href="view_register.php">Clear</a>
			<?php } ?>
		</p>
	</form>

	<?php if (mysqli_num_rows($result) > 0) { ?>
		<div class="table-wrap">
		<table>
			<caption>
				Showing <?php echo mysqli_num_rows($result); ?> record(s)<?php if ($search !== "") { echo ' matching "' . e($search) . '"'; } ?>.
				Click a column heading to sort.
			</caption>
			<thead>
				<tr>
					<th scope="col"><?php echo sort_link("id", "No", $sort, $order, $search); ?></th>
					<th scope="col"><?php echo sort_link("name", "Name", $sort, $order, $search); ?></th>
					<th scope="col">Email</th>
					<th scope="col"><?php echo sort_link("username", "Username", $sort, $order, $search); ?></th>
					<th scope="col">Address</th>
					<th scope="col">Phone</th>
					<th scope="col"><?php echo sort_link("date", "Registered On", $sort, $order, $search); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php while ($row = mysqli_fetch_assoc($result)) { ?>
				<tr>
					<td><?php echo e($row["id"]); ?></td>
					<td><?php echo e($row["firstname"] . " " . $row["lastname"]); ?></td>
					<td><?php echo e($row["email"]); ?></td>
					<td><?php echo e($row["username"]); ?></td>
					<td><?php echo e($row["address_street"] . ", " . $row["address_postcode"] . " " . $row["address_city"] . ", " . $row["address_state"]); ?></td>
					<td><?php echo e($row["phone"]); ?></td>
					<td><?php echo e($row["reg_date"]); ?></td>
				</tr>
			<?php } ?>
			</tbody>
		</table>
		</div>
	<?php } else { ?>
		<p>No registrations found.</p>
	<?php } ?>
</section>
</main>

<?php include "footer.php" ?>
</body>
</html>
<?php
mysqli_stmt_close($stmt);
mysqli_close($conn);
?>
