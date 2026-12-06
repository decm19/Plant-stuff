<?php
/*
 * File:        view_enquiry.php
 * Author:      LYH
 * Description: Admin page that lists every enquiry stored in the enquiries
 *              table. Admins can search, filter by enquiry type and status,
 *              sort (ascending or descending) by submitted time, name,
 *              enquiry type or status, and mark an enquiry as responded.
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
	"id"     => "id",
	"date"   => "created_at",
	"name"   => "firstname",
	"type"   => "enquiry",
	"status" => "status"
);
$sort   = (isset($_GET["sort"]) && isset($sortable[$_GET["sort"]])) ? $_GET["sort"] : "date";
$order  = (isset($_GET["order"]) && $_GET["order"] === "asc") ? "asc" : "desc";
$search = isset($_GET["search"]) ? trim($_GET["search"]) : "";
$type   = (isset($_GET["type"]) && in_array($_GET["type"], array("families", "genera", "species"), true)) ? $_GET["type"] : "";
$status = (isset($_GET["status"]) && in_array($_GET["status"], array("pending", "responded"), true)) ? $_GET["status"] : "";

/* Query string that keeps the current sort and filters */
function keep_query($sort, $order, $search, $type, $status) {
	$q = "sort=" . urlencode($sort) . "&order=" . urlencode($order);
	if ($search !== "") { $q .= "&search=" . urlencode($search); }
	if ($type !== "")   { $q .= "&type=" . urlencode($type); }
	if ($status !== "") { $q .= "&status=" . urlencode($status); }
	return $q;
}

/* Admin marks an enquiry as responded (or back to pending) */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["id"], $_POST["new_status"])
	&& in_array($_POST["new_status"], array("pending", "responded"), true)) {
	$id = (int)$_POST["id"];
	$new_status = $_POST["new_status"];
	$stmt = mysqli_prepare($conn, "UPDATE enquiries SET status = ? WHERE id = ?");
	mysqli_stmt_bind_param($stmt, "si", $new_status, $id);
	mysqli_stmt_execute($stmt);
	mysqli_stmt_close($stmt);
	mysqli_close($conn);
	header("Location: view_enquiry.php?" . keep_query($sort, $order, $search, $type, $status));
	exit;
}

/* Build a link for a sortable column header; clicking again flips the order */
function sort_link($key, $label, $sort, $order, $search, $type, $status) {
	$next  = ($sort === $key && $order === "desc") ? "asc" : "desc";
	$arrow = ($sort === $key) ? ($order === "asc" ? " &#9650;" : " &#9660;") : "";
	$url   = "view_enquiry.php?" . keep_query($key, $next, $search, $type, $status);
	return '<a class="styleless_link styleless_link_hover" href="' . e($url) . '">' . $label . $arrow . '</a>';
}

/* Summary figures shown above the table */
$total   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM enquiries"))["c"];
$pending = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM enquiries WHERE status = 'pending'"))["c"];
$counts  = array("families" => 0, "genera" => 0, "species" => 0);
$count_result = mysqli_query($conn, "SELECT enquiry, COUNT(*) AS c FROM enquiries GROUP BY enquiry");
while ($row = mysqli_fetch_assoc($count_result)) {
	if (isset($counts[$row["enquiry"]])) {
		$counts[$row["enquiry"]] = $row["c"];
	}
}

/* Main query */
$sql = "SELECT id, firstname, lastname, email, phone, enquiry, comments, status, created_at
        FROM enquiries WHERE 1=1";
$types  = "";
$params = array();
if ($type !== "") {
	$sql .= " AND enquiry = ?";
	$types .= "s";
	$params[] = $type;
}
if ($status !== "") {
	$sql .= " AND status = ?";
	$types .= "s";
	$params[] = $status;
}
if ($search !== "") {
	$sql .= " AND (firstname LIKE ? OR lastname LIKE ? OR email LIKE ? OR comments LIKE ?)";
	$like = "%" . $search . "%";
	$types .= "ssss";
	array_push($params, $like, $like, $like, $like);
}
$sql .= " ORDER BY " . $sortable[$sort] . " " . $order;

$stmt = mysqli_prepare($conn, $sql);
if ($types !== "") {
	mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<meta name="description" content="Admin view of all enquiries" />
	<meta name="keywords" content="FloraDB, admin, enquiry" />
	<meta name="author" content="LYH" />
	<title>View Enquiries</title>
	<link rel="stylesheet" href="style/style.css">
</head>
<body class="page-form">
<?php include "header.php" ?>

<main class="width-100 width-max-80 margin-horizontal-auto m-vertical-2">
<section>
	<h1>Enquiries</h1>

	<!-- Admin navigation between the view pages (only reachable after admin login) -->
	<nav class="family-buttons" aria-label="Admin pages">
		<a class="family-btn" href="view_register.php">Registrations</a>
		<a class="family-btn" href="view_enquiry.php" aria-current="page">Enquiries</a>
		<a class="family-btn" href="view_contribute.php">Contributions</a>
		<a class="family-btn" href="view_users.php">Users</a>
		<a class="family-btn" href="view_plants.php">Plants</a>
		<a class="family-btn" href="logout.php">Log out</a>
	</nav>
	<br/>

	<!-- Summary -->
	<p>
		Total enquiries: <strong><?php echo e($total); ?></strong>
		(Pending: <strong><?php echo e($pending); ?></strong>)<br/>
		Families: <strong><?php echo e($counts["families"]); ?></strong> |
		Genera: <strong><?php echo e($counts["genera"]); ?></strong> |
		Species: <strong><?php echo e($counts["species"]); ?></strong>
	</p>

	<!-- Search and filters -->
	<form method="get" action="view_enquiry.php">
		<p>
			<label for="search">Search name, email or comments:</label>
			<input type="text" id="search" name="search" maxlength="50" value="<?php echo e($search); ?>" />

			<label for="type">Type:</label>
			<select id="type" name="type">
				<option value="">All</option>
				<option value="families" <?php if ($type === "families") echo "selected"; ?>>Families</option>
				<option value="genera" <?php if ($type === "genera") echo "selected"; ?>>Genera</option>
				<option value="species" <?php if ($type === "species") echo "selected"; ?>>Species</option>
			</select>

			<label for="status">Status:</label>
			<select id="status" name="status">
				<option value="">All</option>
				<option value="pending" <?php if ($status === "pending") echo "selected"; ?>>Pending</option>
				<option value="responded" <?php if ($status === "responded") echo "selected"; ?>>Responded</option>
			</select>

			<input type="hidden" name="sort" value="<?php echo e($sort); ?>" />
			<input type="hidden" name="order" value="<?php echo e($order); ?>" />
			<button type="submit">Apply</button>
			<?php if ($search !== "" || $type !== "" || $status !== "") { ?>
				<a href="view_enquiry.php">Clear</a>
			<?php } ?>
		</p>
	</form>

	<?php if (mysqli_num_rows($result) > 0) { ?>
		<div class="table-wrap">
		<table>
			<caption>
				Showing <?php echo e(mysqli_num_rows($result)); ?> enquiry record(s).
				Click a column heading to sort.
			</caption>
			<thead>
				<tr>
					<th scope="col"><?php echo sort_link("id", "No", $sort, $order, $search, $type, $status); ?></th>
					<th scope="col"><?php echo sort_link("name", "Name", $sort, $order, $search, $type, $status); ?></th>
					<th scope="col">Email</th>
					<th scope="col">Phone</th>
					<th scope="col"><?php echo sort_link("type", "Enquiry Type", $sort, $order, $search, $type, $status); ?></th>
					<th scope="col">Comments</th>
					<th scope="col"><?php echo sort_link("status", "Status", $sort, $order, $search, $type, $status); ?></th>
					<th scope="col"><?php echo sort_link("date", "Submitted On", $sort, $order, $search, $type, $status); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php while ($row = mysqli_fetch_assoc($result)) { ?>
				<tr>
					<td><?php echo e($row["id"]); ?></td>
					<td><?php echo e($row["firstname"] . " " . $row["lastname"]); ?></td>
					<td><?php echo e($row["email"]); ?></td>
					<td><?php echo e($row["phone"]); ?></td>
					<td><?php echo e(ucfirst($row["enquiry"])); ?></td>
					<td>
						<details>
							<summary><?php echo e(mb_strimwidth($row["comments"], 0, 40, "...")); ?></summary>
							<?php echo nl2br(e($row["comments"])); ?>
						</details>
					</td>
					<td>
						<?php echo e(ucfirst($row["status"])); ?>
						<form method="post" action="view_enquiry.php?<?php echo e(keep_query($sort, $order, $search, $type, $status)); ?>">
							<input type="hidden" name="id" value="<?php echo e($row["id"]); ?>" />
							<?php if ($row["status"] === "pending") { ?>
								<input type="hidden" name="new_status" value="responded" />
								<button type="submit">Mark responded</button>
							<?php } else { ?>
								<input type="hidden" name="new_status" value="pending" />
								<button type="submit">Mark pending</button>
							<?php } ?>
						</form>
					</td>
					<td><?php echo e($row["created_at"]); ?></td>
				</tr>
			<?php } ?>
			</tbody>
		</table>
		</div>
	<?php } else { ?>
		<p>No enquiries found.</p>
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
