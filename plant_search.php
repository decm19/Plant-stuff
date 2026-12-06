<?php
/*
 * File:        plant_search.php
 * Author:      VWZ
 * Description: Search Plants (enhancement). Anyone can search the plant
 *              table by keyword (scientific name, common name, genus or
 *              description), filter by family and genus, and choose how
 *              the results are sorted. Results are shown as plant cards.
 */
$conn = include "db/connect.php";

/* Escape a value for safe display in HTML */
function e($s) {
	return htmlspecialchars((string)$s, ENT_QUOTES, "UTF-8");
}

/* Families and genera that exist, for the drop-down lists */
$families = array();
$genera = array();          // genus => family
$list = mysqli_query($conn, "SELECT DISTINCT family, genus FROM plant ORDER BY family, genus");
while ($row = mysqli_fetch_assoc($list)) {
	$families[$row["family"]] = true;
	$genera[$row["genus"]] = $row["family"];
}

/* Read the search options; filters only accept values that exist */
$q      = isset($_GET["q"]) ? trim($_GET["q"]) : "";
$family = (isset($_GET["family"]) && isset($families[$_GET["family"]])) ? $_GET["family"] : "";
$genus  = (isset($_GET["genus"]) && isset($genera[$_GET["genus"]])) ? $_GET["genus"] : "";
$sorts  = array(
	"scientific" => array("Scientific name (A-Z)", "scientific_name ASC"),
	"common"     => array("Common name (A-Z)", "common_name ASC, scientific_name ASC"),
	"family"     => array("Family, then genus", "family ASC, genus ASC, scientific_name ASC")
);
$sort = (isset($_GET["sort"]) && isset($sorts[$_GET["sort"]])) ? $_GET["sort"] : "scientific";
$searched = ($q !== "" || $family !== "" || $genus !== "");

if (strlen($q) > 50) {
	$q = substr($q, 0, 50);
}

/* Build the query from the options that were filled in */
$sql = "SELECT scientific_name, common_name, family, genus, description, image FROM plant WHERE 1=1";
$types  = "";
$params = array();
if ($q !== "") {
	$sql .= " AND (scientific_name LIKE ? OR common_name LIKE ? OR genus LIKE ? OR description LIKE ?)";
	$like = "%" . $q . "%";
	$types .= "ssss";
	array_push($params, $like, $like, $like, $like);
}
if ($family !== "") {
	$sql .= " AND family = ?";
	$types .= "s";
	$params[] = $family;
}
if ($genus !== "") {
	$sql .= " AND genus = ?";
	$types .= "s";
	$params[] = $genus;
}
$sql .= " ORDER BY " . $sorts[$sort][1];

$stmt = mysqli_prepare($conn, $sql);
if ($types !== "") {
	mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$count = mysqli_num_rows($result);
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<meta name="description" content="Search the FloraDB plant collection" />
	<meta name="keywords" content="FloraDB, search, plants" />
	<meta name="author" content="VWZ" />
	<title>Search Plants</title>
	<link rel="stylesheet" href="style/style.css">
</head>
<body class="page-form">
<?php include "header.php" ?>

<main class="width-100 width-max-80 margin-horizontal-auto m-vertical-2">
<section>
	<h1>Search Plants</h1>
	<p>Search our plant collection by name or keyword, or narrow it down by family and genus.
	   Leave everything empty to see all plants.</p>

	<form method="get" action="plant_search.php">
		<p>
			<label for="q">Keyword:</label>
			<input type="text" id="q" name="q" maxlength="50" placeholder="e.g. orchid, fig, Ficus" value="<?php echo e($q); ?>" />

			<label for="family">Family:</label>
			<select id="family" name="family">
				<option value="">Any family</option>
				<?php foreach ($families as $name => $yes) { ?>
					<option value="<?php echo e($name); ?>"<?php if ($family === $name) { echo ' selected="selected"'; } ?>><?php echo e($name); ?></option>
				<?php } ?>
			</select>

			<label for="genus">Genus:</label>
			<select id="genus" name="genus">
				<option value="">Any genus</option>
				<?php foreach ($genera as $name => $fam) { ?>
					<option value="<?php echo e($name); ?>"<?php if ($genus === $name) { echo ' selected="selected"'; } ?>><?php echo e($name . " (" . $fam . ")"); ?></option>
				<?php } ?>
			</select>

			<label for="sort">Sort by:</label>
			<select id="sort" name="sort">
				<?php foreach ($sorts as $key => $s) { ?>
					<option value="<?php echo e($key); ?>"<?php if ($sort === $key) { echo ' selected="selected"'; } ?>><?php echo e($s[0]); ?></option>
				<?php } ?>
			</select>

			<button type="submit">Search</button>
			<?php if ($searched) { ?>
				<a href="plant_search.php">Clear</a>
			<?php } ?>
		</p>
	</form>
</section>

<section>
	<h2><?php echo $searched ? "Results" : "All Plants"; ?></h2>
	<p>
		<?php echo e($count); ?> plant(s) found<?php
		if ($q !== "") { echo ' for "' . e($q) . '"'; }
		if ($family !== "") { echo " in family " . e($family); }
		if ($genus !== "") { echo " in genus " . e($genus); }
		?>.
	</p>

	<?php if ($count > 0) { ?>
		<div class="card-grid">
		<?php while ($sp = mysqli_fetch_assoc($result)) { ?>
			<article class="card">
				<figure>
					<?php if ($sp["image"] !== null && is_file($sp["image"])) { ?>
						<img src="<?php echo e($sp["image"]); ?>" alt="Picture of <?php echo e($sp["scientific_name"]); ?>" />
					<?php } ?>
				</figure>
				<h3><em><?php echo e($sp["scientific_name"]); ?></em></h3>
				<p class="meta">
					<?php echo e($sp["common_name"]); ?><br/>
					Family: <?php echo e($sp["family"]); ?> &middot; Genus: <?php echo e($sp["genus"]); ?>
				</p>
				<p><?php echo e($sp["description"]); ?></p>
				<div class="family-buttons">
					<a href="explorer3.php#<?php echo e(strtolower($sp["family"])); ?>" class="family-btn">View in Species</a>
				</div>
			</article>
		<?php } ?>
		</div>
	<?php } else { ?>
		<p>No plants match your search. Try a shorter keyword or choose "Any" for family and genus.</p>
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
