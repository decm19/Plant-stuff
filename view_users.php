<?php
/*
 * File:        view_users.php
 * Author:      VWZ
 * Description: User management page. Lists every account in the users
 *              table, with search and sorting, and links to add, edit and
 *              delete users. The admin account is view only.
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
	"role"     => "role"
);
$sort   = (isset($_GET["sort"]) && isset($sortable[$_GET["sort"]])) ? $_GET["sort"] : "id";
$order  = (isset($_GET["order"]) && $_GET["order"] === "asc") ? "asc" : "desc";
$search = isset($_GET["search"]) ? trim($_GET["search"]) : "";

/* Message shown after adding, editing or deleting a user */
$messages = array(
	"added"   => "The new user has been added.",
	"updated" => "The user's details have been updated.",
	"deleted" => "The user has been deleted."
);
$message = (isset($_GET["msg"]) && isset($messages[$_GET["msg"]])) ? $messages[$_GET["msg"]] : "";

/* Build a link for a sortable column header; clicking again flips the order */
function sort_link($key, $label, $sort, $order, $search) {
	$next  = ($sort === $key && $order === "desc") ? "asc" : "desc";
	$arrow = ($sort === $key) ? ($order === "asc" ? " &#9650;" : " &#9660;") : "";
	$url   = "view_users.php?sort=" . $key . "&amp;order=" . $next;
	if ($search !== "") {
		$url .= "&amp;search=" . urlencode($search);
	}
	return '<a class="styleless_link styleless_link_hover" href="' . $url . '">' . $label . $arrow . '</a>';
}

/* Summary figures shown above the table */
$total  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM users"))["c"];
$admins = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM users WHERE role = 'admin'"))["c"];
$normal = $total - $admins;

/* Main query: the password hash is never selected */
$sql = "SELECT id, firstname, lastname, email, username, role FROM users";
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
	<meta name="description" content="Admin view of all user accounts" />
	<meta name="keywords" content="FloraDB, admin, users" />
	<meta name="author" content="VWZ" />
	<title>View Users</title>
	<link rel="stylesheet" href="style/style.css">
</head>
<body class="page-form">
<?php include "header.php" ?>

<main class="width-100 width-max-80 margin-horizontal-auto m-vertical-2">
<section>
	<h1>User Accounts</h1>

	<!-- Admin navigation between the view pages (only reachable after admin login) -->
	<nav class="family-buttons" aria-label="Admin pages">
		<a class="family-btn" href="view_register.php">Registrations</a>
		<a class="family-btn" href="view_enquiry.php">Enquiries</a>
		<a class="family-btn" href="view_contribute.php">Contributions</a>
		<a class="family-btn" href="view_users.php" aria-current="page">Users</a>
		<a class="family-btn" href="view_plants.php">Plants</a>
		<a class="family-btn" href="logout.php">Log out</a>
	</nav>
	<br/>

	<?php if ($message !== "") { ?>
		<p><strong><?php echo e($message); ?></strong></p>
	<?php } ?>

	<!-- Summary -->
	<p>
		Total accounts: <strong><?php echo e($total); ?></strong><br/>
		Users: <strong><?php echo e($normal); ?></strong> &middot;
		Admins: <strong><?php echo e($admins); ?></strong>
	</p>

	<p><a class="family-btn" href="user_add.php">+ Add User</a></p>

	<!-- Search by username -->
	<form method="get" action="view_users.php">
		<p>
			<label for="search">Search by username:</label>
			<input type="text" id="search" name="search" maxlength="50" value="<?php echo e($search); ?>" />
			<input type="hidden" name="sort" value="<?php echo e($sort); ?>" />
			<input type="hidden" name="order" value="<?php echo e($order); ?>" />
			<button type="submit">Search</button>
			<?php if ($search !== "") { ?>
				<a href="view_users.php">Clear</a>
			<?php } ?>
		</p>
	</form>

	<?php if (mysqli_num_rows($result) > 0) { ?>
		<div class="table-wrap">
		<table>
			<caption>
				Showing <?php echo mysqli_num_rows($result); ?> account(s)<?php if ($search !== "") { echo ' matching "' . e($search) . '"'; } ?>.
				Click a column heading to sort.
			</caption>
			<thead>
				<tr>
					<th scope="col"><?php echo sort_link("id", "No", $sort, $order, $search); ?></th>
					<th scope="col"><?php echo sort_link("name", "Name", $sort, $order, $search); ?></th>
					<th scope="col">Email</th>
					<th scope="col"><?php echo sort_link("username", "Username", $sort, $order, $search); ?></th>
					<th scope="col"><?php echo sort_link("role", "Role", $sort, $order, $search); ?></th>
					<th scope="col">Action</th>
				</tr>
			</thead>
			<tbody>
			<?php while ($row = mysqli_fetch_assoc($result)) { ?>
				<tr>
					<td><?php echo e($row["id"]); ?></td>
					<td><?php echo e($row["firstname"] . " " . $row["lastname"]); ?></td>
					<td><?php echo e($row["email"]); ?></td>
					<td><?php echo e($row["username"]); ?></td>
					<td><?php echo e(ucfirst($row["role"])); ?></td>
					<td>
						<?php if ($row["role"] === "admin") { ?>
							View only
						<?php } else { ?>
							<a href="user_edit.php?id=<?php echo e($row["id"]); ?>">Edit</a> |
							<a href="user_delete.php?id=<?php echo e($row["id"]); ?>">Delete</a>
						<?php } ?>
					</td>
				</tr>
			<?php } ?>
			</tbody>
		</table>
		</div>
	<?php } else { ?>
		<p>No accounts found.</p>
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
