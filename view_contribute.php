<?php
/*
 * File:        view_contribute.php
 * Author:      VWZ, OYY
 * Description: Admin page that lists every contribution stored in the
 *              contributions table. Admins can search, filter by status,
 *              sort by column, and approve or reject a contribution.
 *              Only approved contributions appear on contributor.php.
 */

/* Only logged-in admins may see this page */
include "admin_check.php";

$conn = include "db/connect.php";

/* Escape a value for safe display in HTML */
function e($s) {
	return htmlspecialchars((string)$s, ENT_QUOTES, "UTF-8");
}

$STATUSES = array("pending", "approved", "rejected");

/* Columns the admin is allowed to sort by (whitelist stops SQL injection) */
$sortable = array(
	"id"     => "id",
	"date"   => "created_at",
	"name"   => "contributor_name",
	"plant"  => "plant_name",
	"status" => "status"
);
$sort   = (isset($_GET["sort"]) && isset($sortable[$_GET["sort"]])) ? $_GET["sort"] : "date";
$order  = (isset($_GET["order"]) && $_GET["order"] === "asc") ? "asc" : "desc";
$search = isset($_GET["search"]) ? trim($_GET["search"]) : "";
$status = (isset($_GET["status"]) && in_array($_GET["status"], $STATUSES, true)) ? $_GET["status"] : "";

/* Query string that keeps the current sort and filters */
function keep_query($sort, $order, $search, $status) {
	$q = "sort=" . urlencode($sort) . "&order=" . urlencode($order);
	if ($search !== "") { $q .= "&search=" . urlencode($search); }
	if ($status !== "") { $q .= "&status=" . urlencode($status); }
	return $q;
}

/* Admin approves, rejects or resets a contribution */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["id"], $_POST["new_status"])
	&& in_array($_POST["new_status"], $STATUSES, true)) {
	$id = (int)$_POST["id"];
	$new_status = $_POST["new_status"];
	$stmt = mysqli_prepare($conn, "UPDATE contributions SET status = ? WHERE id = ?");
	mysqli_stmt_bind_param($stmt, "si", $new_status, $id);
	mysqli_stmt_execute($stmt);
	mysqli_stmt_close($stmt);
	mysqli_close($conn);
	header("Location: view_contribute.php?" . keep_query($sort, $order, $search, $status));
	exit;
}

/* Build a link for a sortable column header; clicking again flips the order */
function sort_link($key, $label, $sort, $order, $search, $status) {
	$next  = ($sort === $key && $order === "desc") ? "asc" : "desc";
	$arrow = ($sort === $key) ? ($order === "asc" ? " &#9650;" : " &#9660;") : "";
	$url   = "view_contribute.php?" . keep_query($key, $next, $search, $status);
	return '<a class="styleless_link styleless_link_hover" href="' . e($url) . '">' . $label . $arrow . '</a>';
}

/* Summary figures shown above the table */
$counts = array("pending" => 0, "approved" => 0, "rejected" => 0);
$count_result = mysqli_query($conn, "SELECT status, COUNT(*) AS c FROM contributions GROUP BY status");
while ($row = mysqli_fetch_assoc($count_result)) {
	if (isset($counts[$row["status"]])) {
		$counts[$row["status"]] = $row["c"];
	}
}
$total = array_sum($counts);

/* Main query */
$sql = "SELECT id, contributor_name, plant_name, plant_photo, comments, status, created_at
        FROM contributions WHERE 1=1";
$types  = "";
$params = array();
if ($status !== "") {
	$sql .= " AND status = ?";
	$types .= "s";
	$params[] = $status;
}
if ($search !== "") {
	$sql .= " AND (contributor_name LIKE ? OR plant_name LIKE ? OR comments LIKE ?)";
	$like = "%" . $search . "%";
	$types .= "sss";
	array_push($params, $like, $like, $like);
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
	<meta name="description" content="Admin view of all contributions" />
	<meta name="keywords" content="FloraDB, admin, contribute" />
	<meta name="author" content="VWZ" />
	<title>View Contributions</title>
	<link rel="stylesheet" href="style/style.css">
</head>
<body class="page-form">
<?php include "header.php" ?>

<main class="width-100 width-max-80 margin-horizontal-auto m-vertical-2">
<section>
	<h1>Contributions</h1>

	<!-- Admin navigation between the view pages (only reachable after admin login) -->
	<nav class="family-buttons" aria-label="Admin pages">
		<a class="family-btn" href="view_register.php">Registrations</a>
		<a class="family-btn" href="view_enquiry.php">Enquiries</a>
		<a class="family-btn" href="view_contribute.php" aria-current="page">Contributions</a>
		<a class="family-btn" href="view_users.php">Users</a>
		<a class="family-btn" href="view_plants.php">Plants</a>
		<a class="family-btn" href="logout.php">Log out</a>
	</nav>
	<br/>

	<!-- Summary -->
	<p>
		Total contributions: <strong><?php echo e($total); ?></strong><br/>
		Pending: <strong><?php echo e($counts["pending"]); ?></strong> |
		Approved: <strong><?php echo e($counts["approved"]); ?></strong> |
		Rejected: <strong><?php echo e($counts["rejected"]); ?></strong>
	</p>

	<!-- Search and filter -->
	<form method="get" action="view_contribute.php">
		<p>
			<label for="search">Search contributor, plant or comments:</label>
			<input type="text" id="search" name="search" maxlength="50" value="<?php echo e($search); ?>" />

			<label for="status">Status:</label>
			<select id="status" name="status">
				<option value="">All</option>
				<?php foreach ($STATUSES as $s) { ?>
					<option value="<?php echo e($s); ?>"<?php if ($status === $s) { echo ' selected="selected"'; } ?>><?php echo e(ucfirst($s)); ?></option>
				<?php } ?>
			</select>

			<input type="hidden" name="sort" value="<?php echo e($sort); ?>" />
			<input type="hidden" name="order" value="<?php echo e($order); ?>" />
			<button type="submit">Apply</button>
			<?php if ($search !== "" || $status !== "") { ?>
				<a href="view_contribute.php">Clear</a>
			<?php } ?>
		</p>
	</form>

	<?php if (mysqli_num_rows($result) > 0) { ?>
		<div class="table-wrap">
		<table>
			<caption>
				Showing <?php echo e(mysqli_num_rows($result)); ?> contribution(s).
				Click a column heading to sort. Only approved contributions are shown on the Contributor page.
			</caption>
			<thead>
				<tr>
					<th scope="col"><?php echo sort_link("id", "No", $sort, $order, $search, $status); ?></th>
					<th scope="col">Photo</th>
					<th scope="col"><?php echo sort_link("name", "Contributor", $sort, $order, $search, $status); ?></th>
					<th scope="col"><?php echo sort_link("plant", "Plant", $sort, $order, $search, $status); ?></th>
					<th scope="col">Comments</th>
					<th scope="col"><?php echo sort_link("date", "Submitted On", $sort, $order, $search, $status); ?></th>
					<th scope="col"><?php echo sort_link("status", "Status", $sort, $order, $search, $status); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php while ($row = mysqli_fetch_assoc($result)) { ?>
				<tr>
					<td><?php echo e($row["id"]); ?></td>
					<td>
						<?php if ($row["plant_photo"] !== null && is_file($row["plant_photo"])) { ?>
							<a href="<?php echo e($row["plant_photo"]); ?>">
								<img class="contribution-thumb" src="<?php echo e($row["plant_photo"]); ?>" alt="Photo of <?php echo e($row["plant_name"]); ?>" />
							</a>
						<?php } else { ?>
							No photo
						<?php } ?>
					</td>
					<td><?php echo e($row["contributor_name"]); ?></td>
					<td><?php echo e($row["plant_name"]); ?></td>
					<td>
						<?php if ((string)$row["comments"] === "") { ?>
							-
						<?php } else { ?>
							<details>
								<summary><?php echo e(mb_strimwidth($row["comments"], 0, 40, "...")); ?></summary>
								<?php echo nl2br(e($row["comments"])); ?>
							</details>
						<?php } ?>
					</td>
					<td><?php echo e($row["created_at"]); ?></td>
					<td>
						<strong><?php echo e(ucfirst($row["status"])); ?></strong>
						<?php foreach ($STATUSES as $s) {
							if ($s === $row["status"]) { continue; }
							$labels = array("pending" => "Set pending", "approved" => "Approve", "rejected" => "Reject"); ?>
							<form method="post" action="view_contribute.php?<?php echo e(keep_query($sort, $order, $search, $status)); ?>">
								<input type="hidden" name="id" value="<?php echo e($row["id"]); ?>" />
								<input type="hidden" name="new_status" value="<?php echo e($s); ?>" />
								<button type="submit"><?php echo e($labels[$s]); ?></button>
							</form>
						<?php } ?>
					</td>
				</tr>
			<?php } ?>
			</tbody>
		</table>
		</div>
	<?php } else { ?>
		<p>No contributions found.</p>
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
