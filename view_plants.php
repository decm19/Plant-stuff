<?php
/*
 * File:        view_plants.php
 * Author:      VWZ
 * Description: Plant management page (enhancement). Lists every plant in
 *              the plant table with search, family filter and sorting,
 *              and links to add, edit and delete plants. Changes show up
 *              straight away on the Species page and Search Plants.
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
	"id"         => "id",
	"scientific" => "scientific_name",
	"common"     => "common_name",
	"family"     => "family",
	"genus"      => "genus"
);
$sort   = (isset($_GET["sort"]) && isset($sortable[$_GET["sort"]])) ? $_GET["sort"] : "family";
$order  = (isset($_GET["order"]) && $_GET["order"] === "desc") ? "desc" : "asc";
$search = isset($_GET["search"]) ? trim($_GET["search"]) : "";
$family = isset($_GET["family"]) ? trim($_GET["family"]) : "";

/* Message shown after adding, editing or deleting a plant */
$messages = array(
	"added"   => "The new plant has been added.",
	"updated" => "The plant has been updated.",
	"deleted" => "The plant has been deleted."
);
$message = (isset($_GET["msg"]) && isset($messages[$_GET["msg"]])) ? $messages[$_GET["msg"]] : "";

/* Query string that keeps the current sort and filters */
function keep_query($sort, $order, $search, $family) {
	$q = "sort=" . urlencode($sort) . "&order=" . urlencode($order);
	if ($search !== "") { $q .= "&search=" . urlencode($search); }
	if ($family !== "") { $q .= "&family=" . urlencode($family); }
	return $q;
}

/* Build a link for a sortable column header; clicking again flips the order */
function sort_link($key, $label, $sort, $order, $search, $family) {
	$next  = ($sort === $key && $order === "asc") ? "desc" : "asc";
	$arrow = ($sort === $key) ? ($order === "asc" ? " &#9650;" : " &#9660;") : "";
	$url   = "view_plants.php?" . keep_query($key, $next, $search, $family);
	return '<a class="styleless_link styleless_link_hover" href="' . e($url) . '">' . $label . $arrow . '</a>';
}

/* Summary: number of plants in each family */
$family_counts = array();
$count_result = mysqli_query($conn, "SELECT family, COUNT(*) AS c, COUNT(DISTINCT genus) AS g FROM plant GROUP BY family ORDER BY family");
while ($row = mysqli_fetch_assoc($count_result)) {
	$family_counts[$row["family"]] = $row;
}
$total  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM plant"))["c"];
$genera = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(DISTINCT genus) AS c FROM plant"))["c"];

/* The family filter only accepts families that exist */
if ($family !== "" && !isset($family_counts[$family])) {
	$family = "";
}

/* Main query */
$sql = "SELECT id, scientific_name, common_name, family, genus, image FROM plant WHERE 1=1";
$types  = "";
$params = array();
if ($family !== "") {
	$sql .= " AND family = ?";
	$types .= "s";
	$params[] = $family;
}
if ($search !== "") {
	$sql .= " AND (scientific_name LIKE ? OR common_name LIKE ? OR genus LIKE ?)";
	$like = "%" . $search . "%";
	$types .= "sss";
	array_push($params, $like, $like, $like);
}
$sql .= " ORDER BY " . $sortable[$sort] . " " . $order . ", scientific_name ASC";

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
	<meta name="description" content="Admin plant management" />
	<meta name="keywords" content="FloraDB, admin, plants" />
	<meta name="author" content="VWZ" />
	<title>Manage Plants</title>
	<link rel="stylesheet" href="style/style.css">
</head>
<body class="page-form">
<?php include "header.php" ?>

<main class="width-100 width-max-80 margin-horizontal-auto m-vertical-2">
<section>
	<h1>Plant Management</h1>

	<!-- Admin navigation between the admin pages (only reachable after admin login) -->
	<nav class="family-buttons" aria-label="Admin pages">
		<a class="family-btn" href="view_register.php">Registrations</a>
		<a class="family-btn" href="view_enquiry.php">Enquiries</a>
		<a class="family-btn" href="view_contribute.php">Contributions</a>
		<a class="family-btn" href="view_users.php">Users</a>
		<a class="family-btn" href="view_plants.php" aria-current="page">Plants</a>
		<a class="family-btn" href="logout.php">Log out</a>
	</nav>
	<br/>

	<?php if ($message !== "") { ?>
		<p><strong><?php echo e($message); ?></strong></p>
	<?php } ?>

	<!-- Summary -->
	<p>
		Total plants: <strong><?php echo e($total); ?></strong> in
		<strong><?php echo e(count($family_counts)); ?></strong> families and
		<strong><?php echo e($genera); ?></strong> genera
	</p>
	<details>
		<summary>Plants per family</summary>
		<ul>
		<?php foreach ($family_counts as $name => $fc) { ?>
			<li><?php echo e($name); ?>: <?php echo e($fc["c"]); ?> plant(s) in <?php echo e($fc["g"]); ?> genus/genera</li>
		<?php } ?>
		</ul>
	</details>

	<p><a class="family-btn" href="plant_add.php">+ Add Plant</a></p>

	<!-- Search and filter -->
	<form method="get" action="view_plants.php">
		<p>
			<label for="search">Search scientific name, common name or genus:</label>
			<input type="text" id="search" name="search" maxlength="50" value="<?php echo e($search); ?>" />

			<label for="family">Family:</label>
			<select id="family" name="family">
				<option value="">All</option>
				<?php foreach ($family_counts as $name => $fc) { ?>
					<option value="<?php echo e($name); ?>"<?php if ($family === $name) { echo ' selected="selected"'; } ?>><?php echo e($name); ?></option>
				<?php } ?>
			</select>

			<input type="hidden" name="sort" value="<?php echo e($sort); ?>" />
			<input type="hidden" name="order" value="<?php echo e($order); ?>" />
			<button type="submit">Apply</button>
			<?php if ($search !== "" || $family !== "") { ?>
				<a href="view_plants.php">Clear</a>
			<?php } ?>
		</p>
	</form>

	<?php if (mysqli_num_rows($result) > 0) { ?>
		<div class="table-wrap">
		<table>
			<caption>
				Showing <?php echo e(mysqli_num_rows($result)); ?> plant(s). Click a column heading to sort.
			</caption>
			<thead>
				<tr>
					<th scope="col"><?php echo sort_link("id", "No", $sort, $order, $search, $family); ?></th>
					<th scope="col">Picture</th>
					<th scope="col"><?php echo sort_link("scientific", "Scientific Name", $sort, $order, $search, $family); ?></th>
					<th scope="col"><?php echo sort_link("common", "Common Name", $sort, $order, $search, $family); ?></th>
					<th scope="col"><?php echo sort_link("family", "Family", $sort, $order, $search, $family); ?></th>
					<th scope="col"><?php echo sort_link("genus", "Genus", $sort, $order, $search, $family); ?></th>
					<th scope="col">Action</th>
				</tr>
			</thead>
			<tbody>
			<?php while ($row = mysqli_fetch_assoc($result)) { ?>
				<tr>
					<td><?php echo e($row["id"]); ?></td>
					<td>
						<?php if ($row["image"] !== null && is_file($row["image"])) { ?>
							<img class="contribution-thumb" src="<?php echo e($row["image"]); ?>" alt="Picture of <?php echo e($row["scientific_name"]); ?>" />
						<?php } else { ?>
							No picture
						<?php } ?>
					</td>
					<td><em><?php echo e($row["scientific_name"]); ?></em></td>
					<td><?php echo e($row["common_name"]); ?></td>
					<td><?php echo e($row["family"]); ?></td>
					<td><?php echo e($row["genus"]); ?></td>
					<td>
						<a href="plant_edit.php?id=<?php echo e($row["id"]); ?>">Edit</a> |
						<a href="plant_delete.php?id=<?php echo e($row["id"]); ?>">Delete</a>
					</td>
				</tr>
			<?php } ?>
			</tbody>
		</table>
		</div>
	<?php } else { ?>
		<p>No plants found.</p>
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
