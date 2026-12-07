<?php
/*
 * File:        contributor.php
 * Author:      LYH, VWZ, OYY
 * Description: Contributor page. Shows the featured contributors and every
 *              contribution that an admin has approved in view_contribute.php.
 */
$conn = include "db/connect.php";

/* Only approved contributions are public */
$approved = mysqli_query($conn,
	"SELECT contributor_name, plant_name, plant_photo, comments, created_at
	 FROM contributions WHERE status = 'approved' ORDER BY created_at DESC");

/* Escape a value for safe display in HTML */
function e($s) {
	return htmlspecialchars((string)$s, ENT_QUOTES, "UTF-8");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta name="author" content="LYH">
<meta name="description" content="FloraDB contributors and their approved plant contributions" />
<title>Contributors</title>
<link rel="stylesheet" href="style/style.css">

</head>
<body>

<?php include "header.php" ?>

<div class="layout">
  <main>
  
<h1>Contributors</h1>

<section>
  <h2>Meet Our Contributors</h2>
  <p>Click on a card to see the plant data each contributor has shared with us. Click again to flip it back.</p>

  <ul class="card-list">

    <!-- Contributor 1 -->
    <li>
      <input type="checkbox" id="flip1" class="flip-toggle">
      <div class="card">
        <div class="card-front">
          <img class="avatar" src="images/contributor1.png" alt="Photo of Sarah Lim">
          <h3>Sarah Lim</h3>
          <p>Botanist</p>
          <p>7 Nov, 2023</p>
          <div class="plant-names">
            <div>Common Name:<br>Swiss Cheese Plant</div>
            <div>Scientific Name:<br>Monstera deliciosa</div>
          </div>
          <label for="flip1" class="flip-label"><span class="sr-only">Flip card to see Sarah Lim's plant data</span></label>
        </div>
        <div class="card-back">
          <div class="photo-row">
            <figure>
              <img src="images/plant-monstera.jpg" alt="Monstera leaves with natural splits">
              <figcaption>Monstera found in 2023</figcaption>
            </figure>
            <figure>
              <img src="images/plant-monstera-2.jpg" alt="Monstera climbing a tree trunk">
              <figcaption>Climbing a tree trunk</figcaption>
            </figure>
          </div>
          <h4>&#128221; Observational Comments:</h4>
          <ul>
            <li>Climbing plant native to Central America</li>
            <li>Leaves develop splits as the plant matures</li>
            <li>Found climbing a tree trunk in a shaded area</li>
            <li>Aerial roots help it cling to supports</li>
            <li>Produces an edible fruit when ripe</li>
          </ul>
          <div class="stats">
            <span>&#9825; 42.4k</span>
            <span>&#128488; 20.3k</span>
            <span>&#10150; 32.1k</span>
          </div>
          <label for="flip1" class="flip-label"><span class="sr-only">Flip card back to Sarah Lim's profile</span></label>
        </div>
      </div>
    </li>

    <!-- Contributor 2 -->
    <li>
      <input type="checkbox" id="flip2" class="flip-toggle">
      <div class="card">
        <div class="card-front">
          <img class="avatar" src="images/contributor2.jpg" alt="Photo of Ahmad Faizal">
          <h3>Ahmad Faizal</h3>
          <p>Citizen Scientist</p>
          <p>14 Nov, 2023</p>
          <div class="plant-names">
            <div>Common Name:<br>Mexican Snowball</div>
            <div>Scientific Name:<br>Echeveria elegans</div>
          </div>
          <label for="flip2" class="flip-label"><span class="sr-only">Flip card to see Ahmad Faizal's plant data</span></label>
        </div>
        <div class="card-back">
          <div class="photo-row">
            <figure>
              <img src="images/plant-succulent.jpg" alt="Echeveria rosette">
              <figcaption>Echeveria rosette</figcaption>
            </figure>
            <figure>
              <img src="images/plant-succulent-2.jpg" alt="Echeveria flowers on a tall stem">
              <figcaption>Flowering stem</figcaption>
            </figure>
          </div>
          <h4>&#128221; Observational Comments:</h4>
          <ul>
            <li>Rosette of pale blue-green fleshy leaves</li>
            <li>Native to semi-desert areas of Mexico</li>
            <li>Thick leaves store water for dry periods</li>
            <li>Grows best in bright light and well-drained soil</li>
            <li>Pink and yellow flowers on tall stems</li>
          </ul>
          <div class="stats">
            <span>&#9825; 18.9k</span>
            <span>&#128488; 6.2k</span>
            <span>&#10150; 9.8k</span>
          </div>
          <label for="flip2" class="flip-label"><span class="sr-only">Flip card back to Ahmad Faizal's profile</span></label>
        </div>
      </div>
    </li>

    <!-- Contributor 3 -->
    <li>
      <input type="checkbox" id="flip3" class="flip-toggle">
      <div class="card">
        <div class="card-front">
          <img class="avatar" src="images/contributor3.jpg" alt="Photo of Priya Nair">
          <h3>Priya Nair</h3>
          <p>Park Ranger</p>
          <p>21 Nov, 2023</p>
          <div class="plant-names">
            <div>Common Name:<br>Boston Fern</div>
            <div>Scientific Name:<br>Nephrolepis exaltata</div>
          </div>
          <label for="flip3" class="flip-label"><span class="sr-only">Flip card to see Priya Nair's plant data</span></label>
        </div>
        <div class="card-back">
          <div class="photo-row">
            <figure>
              <img src="images/plant-fern.jpg" alt="Boston fern fronds">
              <figcaption>Fern found in 2023</figcaption>
            </figure>
            <figure>
              <img src="images/plant-fern-2.jpg" alt="Close-up of fern leaflets">
              <figcaption>Close-up of leaflets</figcaption>
            </figure>
          </div>
          <h4>&#128221; Observational Comments:</h4>
          <ul>
            <li>Arching fronds that can reach about a metre long</li>
            <li>Thrives in humid, shaded places</li>
            <li>Spreads by runners as well as spores</li>
            <li>Each frond is made of many small leaflets</li>
            <li>Found in tropical regions around the world</li>
          </ul>
          <div class="stats">
            <span>&#9825; 25.1k</span>
            <span>&#128488; 9.4k</span>
            <span>&#10150; 12.7k</span>
          </div>
          <label for="flip3" class="flip-label"><span class="sr-only">Flip card back to Priya Nair's profile</span></label>
        </div>
      </div>
    </li>

    <!-- Contributor 4 -->
    <li>
      <input type="checkbox" id="flip4" class="flip-toggle">
      <div class="card">
        <div class="card-front">
          <img class="avatar" src="images/contributor4.jpg" alt="Photo of David Tan">
          <h3>David Tan</h3>
          <p>Horticulturist</p>
          <p>28 Nov, 2023</p>
          <div class="plant-names">
            <div>Common Name:<br>Creeping Juniper</div>
            <div>Scientific Name:<br>Juniperus procumbens</div>
          </div>
          <label for="flip4" class="flip-label"><span class="sr-only">Flip card to see David Tan's plant data</span></label>
        </div>
        <div class="card-back">
          <div class="photo-row">
            <figure>
              <img src="images/plant-bonsai.jpg" alt="Juniper bonsai tree in a pot">
              <figcaption>Juniper bonsai</figcaption>
            </figure>
            <figure>
              <img src="images/plant-bonsai-2.jpg" alt="Close-up of juniper foliage">
              <figcaption>Close-up of foliage</figcaption>
            </figure>
          </div>
          <h4>&#128221; Observational Comments:</h4>
          <ul>
            <li>Evergreen conifer originally from Japan</li>
            <li>Slow growing and easy to shape</li>
            <li>Trained by pruning and wiring the branches</li>
            <li>Prefers full sun and well-drained soil</li>
            <li>A popular choice for bonsai</li>
          </ul>
          <div class="stats">
            <span>&#9825; 30.6k</span>
            <span>&#128488; 11.8k</span>
            <span>&#10150; 15.3k</span>
          </div>
          <label for="flip4" class="flip-label"><span class="sr-only">Flip card back to David Tan's profile</span></label>
        </div>
      </div>
    </li>

  </ul>
</section>
<section>
  <h2>Community Contributions</h2>
  <p>Plants shared by our registered users. Every contribution is checked by an admin before it appears here.
     <a href="contribute.php">Share your own plant</a> (you need to log in first).</p>

  <?php if (mysqli_num_rows($approved) > 0) { ?>
    <div class="card-grid">
      <?php while ($c = mysqli_fetch_assoc($approved)) { ?>
        <article class="card">
          <figure>
            <?php if ($c["plant_photo"] !== null && is_file($c["plant_photo"])) { ?>
              <img src="<?php echo e($c["plant_photo"]); ?>" alt="Photo of <?php echo e($c["plant_name"]); ?>" />
            <?php } ?>
            <figcaption><?php echo e($c["plant_name"]); ?></figcaption>
          </figure>
          <h3><?php echo e($c["plant_name"]); ?></h3>
          <p class="meta">By <?php echo e($c["contributor_name"]); ?> &middot; <?php echo e(date("j M Y", strtotime($c["created_at"]))); ?></p>
          <?php if ((string)$c["comments"] !== "") { ?>
            <p><?php echo nl2br(e($c["comments"])); ?></p>
          <?php } ?>
        </article>
      <?php } ?>
    </div>
  <?php } else { ?>
    <p>No community contributions have been approved yet.</p>
  <?php } ?>
</section>

 </main>




  <aside>
    <h2>Want to Contribute?</h2>
  <p>If you'd like to share your own plants or stories with the community, fill out our contributor form.</p>
  <p><a href="contribute.php">Go to Contributor Form</a></p>

  </aside>
 </div>
 <?php include "footer.php" ?>
</body>
</html>
<?php mysqli_close($conn); ?>
