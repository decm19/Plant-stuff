<?php
/*
 * File:        explorer3.php
 * Author:      VWZ
 * Description: Species page. The species are read from the plant table and
 *              grouped by family and genus, so plants added, edited or
 *              deleted in Plant Management (view_plants.php) appear here.
 */
$conn = include "db/connect.php";
$result = mysqli_query($conn,
	"SELECT scientific_name, common_name, family, genus, description, image
	 FROM plant ORDER BY family, genus, scientific_name");

/* Group the species: $groups[family][genus] = list of species */
$groups = array();
while ($row = mysqli_fetch_assoc($result)) {
	$groups[$row["family"]][$row["genus"]][] = $row;
}
$species_count = mysqli_num_rows($result);
mysqli_close($conn);

/* Escape a value for safe display in HTML */
function e($s) {
	return htmlspecialchars((string)$s, ENT_QUOTES, "UTF-8");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
   <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="description" content="Explore the species" />
  <meta name="keywords" content="FloraDB" />
  <meta name="author" content="VWZ" />
  <title>Explore3</title>
   <link rel="stylesheet" href="style/style.css">

</head>
<body>

<?php include "header.php" ?>
<div class="layout">
  <main>

    <h1>Welcome to Species</h1>
	<section>
      <h2>What Is a Species?</h2>
      <p>
        A species is the most specific level of classification used on this website.
        It describes one distinct kind of plant that can be told apart from its
        relatives and has its own two-part scientific name. The first part is the
        genus and the second part identifies the species, so <em>Ficus variegata</em>
        is the species <em>variegata</em> inside the genus <em>Ficus</em>.
      </p>
      <p>
        This page introduces the <?php echo $species_count; ?> species in our collection, grouped by family
        and genus. Each card gives the common name and a short description based on
        published botanical sources. Use the Family and Genus buttons on a card to go
        back up to the larger groups the plant belongs to. To find a plant quickly,
        use <a href="plant_search.php">Search Plants</a>.
      </p>
    </section>

  
    <?php if (empty($groups)) { ?>
    <section>
      <p>There are no species in the collection yet.</p>
    </section>
<?php } ?>

<?php
$figure = 0;
foreach ($groups as $family_name => $genera_list) {
	$family_id = strtolower($family_name);
?>
    <section id="<?php echo e($family_id); ?>">
      <h2><?php echo e($family_name); ?></h2>

      <?php foreach ($genera_list as $genus_name => $species_list) { ?>
      <h3 id="<?php echo e(strtolower($genus_name)); ?>">Genus <?php echo e($genus_name); ?></h3>
      <div class="card-grid">

        <?php foreach ($species_list as $sp) { $figure++; ?>
        <article class="card">
          <figure>
            <?php if ($sp["image"] !== null && is_file($sp["image"])) { ?>
              <img src="<?php echo e($sp["image"]); ?>" alt="<?php echo e($sp["common_name"] !== "" ? $sp["common_name"] : $sp["scientific_name"]); ?>">
            <?php } ?>
            <figcaption>Figure <?php echo $figure; ?>: <em><?php echo e($sp["scientific_name"]); ?></em>.</figcaption>
          </figure>
          <h4><em><?php echo e($sp["scientific_name"]); ?></em></h4>
          <p class="meta"><?php echo e($sp["common_name"]); ?> &middot; Family: <?php echo e($family_name); ?></p>
          <p><?php echo e($sp["description"]); ?></p>
          <div class="family-buttons">
            <a href="explorer1.php#<?php echo e($family_id); ?>" class="family-btn">Family</a>
            <a href="explorer2.php#<?php echo e($family_id); ?>" class="family-btn">Genus</a>
          </div>
        </article>
        <?php } ?>

      </div>
      <?php } ?>
    </section>
<?php } ?>

    <section>
      <h2>Species at a Glance</h2>

      <h3>How to Read a Scientific Name</h3>
      <ol>
        <li>First word, which is the genus (for example <em>Ficus</em>).</li>
        <li>Second word, which identifies the species (for example <em>variegata</em>).</li>
      </ol>

      <h3>Key Terms</h3>
      <dl>
        <dt>Species</dt>
        <dd>A distinct kind of plant with its own scientific name.</dd>
        <dt>Endemic</dt>
        <dd>Found naturally only in one particular region, such as Borneo or Sarawak.</dd>
        <dt>Lithophyte</dt>
        <dd>A plant that grows on rock, such as slipper orchids on limestone cliffs.</dd>
        <dt>Cauliflory</dt>
        <dd>Flowers and fruits borne directly on the trunk or main branches, as in <em>Ficus variegata</em>.</dd>
      </dl>
    </section>
	
  </main>
  
  <aside>
    <h2>Conservation Note</h2>
    <p>
      Two of the slipper orchids on this page, <em>Paphiopedilum stonei</em> and
      <em>Paphiopedilum sanderianum</em>, are assessed as critically endangered,
      mainly because of collecting and habitat loss. It is best to admire rare plants
      without picking or removing them.
    </p>
	
	<h2>Quick Links</h2>
    <nav class="aside-nav" aria-label="Quick links">
      <a href="identify.php" class="aside-btn">Identify</a>
      <a href="contributor.php" class="aside-btn">Contributor</a>
      <a href="plant_search.php" class="aside-btn">Search Plants</a>
      <a href="explorer1.php" class="aside-btn">Families</a>
      <a href="explorer2.php" class="aside-btn">Genera</a>
      <a href="explorer3.php" class="aside-btn">Species</a>
    </nav>
  </aside>
  
</div>

<?php include "footer.php" ?>

</body>
</html>
