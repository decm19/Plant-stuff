<?php
/*
 * File:        identify_liuyouhan.php
 * Author:      LYH (Assignment 2 plant identification)
 * Description: Plant Identification enhancement. A logged-in user uploads up to
 *              4 pictures of a plant. Each picture is turned into a small
 *              "image fingerprint" (a 64-bit difference hash) and compared with
 *              the fingerprints of the pictures stored in the plant table
 *              (plant.image_hash). The plants with the closest fingerprints are
 *              shown as the identification result.
 *              Fingerprints of stored pictures are created the first time they
 *              are needed. Uploaded pictures are never saved on the server.
 */

/* Only logged-in users (or admins) may use plant identification */
include "user_check.php";

$conn = include "db/connect.php";

define("MAX_PICTURES", 4);              /* pictures per search                  */
define("MAX_PICTURE_SIZE", 10485760);   /* 10 MB per picture                    */
define("MATCH_LIMIT", 10);              /* at most this many of 64 bits differ  */

/* Escape a value for safe display in HTML */
function e($s) {
	return htmlspecialchars((string)$s, ENT_QUOTES, "UTF-8");
}

/*
 * Difference hash (dHash): shrink the picture to 9 x 8 grey pixels and record
 * whether each pixel is brighter than its right-hand neighbour. That gives 64
 * bits, written as 16 hex characters. Pictures that look alike (even if resized
 * or compressed) give almost the same fingerprint.
 */
function image_dhash($data) {
	$img = @imagecreatefromstring($data);
	if (!$img) {
		return null;
	}
	$small = imagecreatetruecolor(9, 8);
	imagecopyresampled($small, $img, 0, 0, 0, 0, 9, 8, imagesx($img), imagesy($img));

	$gray = array();
	for ($y = 0; $y < 8; $y++) {
		for ($x = 0; $x < 9; $x++) {
			$rgb = imagecolorat($small, $x, $y);
			$gray[$y][$x] = (0.299 * (($rgb >> 16) & 0xFF))
			              + (0.587 * (($rgb >> 8) & 0xFF))
			              + (0.114 * ($rgb & 0xFF));
		}
	}
	imagedestroy($img);
	imagedestroy($small);

	$bits = "";
	for ($y = 0; $y < 8; $y++) {
		for ($x = 0; $x < 8; $x++) {
			$bits .= ($gray[$y][$x] > $gray[$y][$x + 1]) ? "1" : "0";
		}
	}
	$hex = "";
	for ($i = 0; $i < 64; $i += 4) {
		$hex .= dechex(bindec(substr($bits, $i, 4)));
	}
	return $hex;
}

/* Number of bits that differ between two fingerprints (0 = identical) */
function hash_distance($a, $b) {
	$ones = array(0, 1, 1, 2, 1, 2, 2, 3, 1, 2, 2, 3, 2, 3, 3, 4);
	$d = 0;
	for ($i = 0; $i < 16; $i++) {
		$d += $ones[hexdec($a[$i]) ^ hexdec($b[$i])];
	}
	return $d;
}

/* Similarity as a percentage */
function similarity($distance) {
	return (int)round((64 - $distance) / 64 * 100);
}

/* Check the uploaded pictures and return their fingerprints */
function read_uploaded_pictures(&$errors) {
	$hashes = array();
	if (!isset($_FILES["plant-images"]) || !is_array($_FILES["plant-images"]["name"])) {
		$errors[] = "Please choose at least one picture.";
		return $hashes;
	}

	$f = $_FILES["plant-images"];
	$count = 0;
	for ($i = 0; $i < count($f["name"]); $i++) {
		if ($f["error"][$i] === UPLOAD_ERR_NO_FILE) {
			continue;
		}
		$count++;
		$name = $f["name"][$i];

		if ($f["error"][$i] !== UPLOAD_ERR_OK || $f["size"][$i] > MAX_PICTURE_SIZE) {
			$errors[] = $name . ": the picture could not be uploaded or is larger than 10 MB.";
			continue;
		}
		$info = @getimagesize($f["tmp_name"][$i]);
		if ($info === false || ($info[2] !== IMAGETYPE_JPEG && $info[2] !== IMAGETYPE_PNG)) {
			$errors[] = $name . ": only JPG and PNG pictures are accepted.";
			continue;
		}
		$hash = image_dhash(file_get_contents($f["tmp_name"][$i]));
		if ($hash === null) {
			$errors[] = $name . ": the picture could not be read.";
			continue;
		}
		$hashes[] = $hash;
	}

	if ($count === 0) {
		$errors[] = "Please choose at least one picture.";
	} elseif ($count > MAX_PICTURES) {
		$errors[] = "Please upload no more than " . MAX_PICTURES . " pictures.";
		$hashes = array();
	}
	return $hashes;
}

$errors  = array();
$results = null;      /* list of plants with their distance, closest first */

if ($_SERVER["REQUEST_METHOD"] === "POST") {
	$uploaded = read_uploaded_pictures($errors);

	if (empty($errors) && count($uploaded) > 0) {
		$results = array();
		$list = mysqli_query($conn,
			"SELECT id, scientific_name, common_name, family, genus, description, image, image_hash FROM plant");

		$stmt = mysqli_prepare($conn, "UPDATE plant SET image_hash = ? WHERE id = ?");
		while ($plant = mysqli_fetch_assoc($list)) {
			$hash = $plant["image_hash"];

			/* Create the fingerprint of the stored picture the first time it is needed */
			if (($hash === null || $hash === "") && $plant["image"] !== "" && is_file($plant["image"])) {
				$hash = image_dhash(file_get_contents($plant["image"]));
				if ($hash !== null) {
					mysqli_stmt_bind_param($stmt, "si", $hash, $plant["id"]);
					mysqli_stmt_execute($stmt);
				}
			}
			if ($hash === null || $hash === "") {
				continue;      /* plant has no picture to compare with */
			}

			/* Best (smallest) distance over all the uploaded pictures */
			$best = 64;
			foreach ($uploaded as $u) {
				$best = min($best, hash_distance($u, $hash));
			}
			$plant["distance"] = $best;
			$results[] = $plant;
		}
		mysqli_stmt_close($stmt);

		usort($results, function ($a, $b) {
			return $a["distance"] - $b["distance"];
		});
		$results = array_slice($results, 0, 3);
	}
}
mysqli_close($conn);

$matched = ($results !== null && count($results) > 0 && $results[0]["distance"] <= MATCH_LIMIT);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="description" content="Identify plants" />
  <meta name="keywords" content="FloraDB" />
  <meta name="author" content="OYY, LYH" />
  <title>Identify</title>
  <link rel="stylesheet" href="style/style.css">
</head>
<body>

<?php include "header.php" ?>

<!-- identify page start -->

    <main class="identify-page">

        <section class="identify-panel">
            <h1>Plant Identification</h1>

            <section class="guidelines">
                <h2>Guidelines for Plant Identification</h2>

                <ul>
                    <li>
                        <strong>Maximum of 4 pictures:</strong>
                        Upload up to four JPG or PNG pictures of the same plant, each 10 MB or smaller.
                    </li>
                    <li>
                        <strong>Include a plant feature:</strong>
                        Try to show a leaf, flower, fruit, or bark clearly.
                    </li>
                    <li>
                        <strong>How it works:</strong>
                        Your pictures are compared with the pictures of the plants in our collection.
                        The result is an estimate based on how similar the pictures look, so a plant
                        is only recognised when your picture is close to one we already hold.
                        To look a plant up by its name instead, use
                        <a href="plant_search.php">Search Plants</a>.
                    </li>
                </ul>
            </section>

            <?php if (!empty($errors)) { ?>
            <section class="guidelines">
                <h2>Please fix the following</h2>
                <ul>
                    <?php foreach ($errors as $error) { ?>
                    <li><?php echo e($error); ?></li>
                    <?php } ?>
                </ul>
            </section>
            <?php } ?>

            <form
                action="identify_liuyouhan.php"
                method="post"
                enctype="multipart/form-data"
                class="identify-form"
            >
                <div class="upload-area">
                    <label for="plant-images">Image Files</label>

                    <input
                        type="file"
                        id="plant-images"
                        name="plant-images[]"
                        accept="image/jpeg,image/png"
                        multiple
                        required
                        >

                    <p>Upload up to 4 clear images of the same plant.</p>
                </div>

                <button type="submit">Search</button>
            </form>
        </section>

<?php if ($results !== null && count($results) === 0) { ?>

        <section class="identification-result">
            <h2>No Plants To Compare</h2>
            <p>The plant collection has no pictures to compare with yet.</p>
        </section>

<?php } elseif ($results !== null && $matched) {
	$best = $results[0];
?>

        <!-- Identification result -->
        <section class="identification-result">
            <h2>Identification Result</h2>

            <div class="plant-overview">
                <section class="plant_names">
                    <h3>Plant Names</h3>

                    <dl>
                        <dt><strong>Scientific Plant Name:</strong></dt>
                        <dd><i><?php echo e($best["scientific_name"]); ?></i></dd>

                        <dt><strong>Common Name:</strong></dt>
                        <dd><?php echo e($best["common_name"]); ?></dd>

                        <dt><strong>Family:</strong></dt>
                        <dd><?php echo e($best["family"]); ?></dd>

                        <dt><strong>Genus:</strong></dt>
                        <dd><i><?php echo e($best["genus"]); ?></i></dd>

                        <dt><strong>Picture similarity:</strong></dt>
                        <dd><?php echo similarity($best["distance"]); ?>%</dd>
                    </dl>
                </section>

                <aside class="plant-introduction">
                    <h3>About This Plant</h3>
                    <p><?php echo e($best["description"]); ?></p>
                </aside>
            </div>

            <?php if ($best["image"] !== "") { ?>
            <section class="identified-plants">
                <h3>Plant Identified</h3>

                <div class="plant-gallery">
                    <figure>
                        <img src="<?php echo e($best["image"]); ?>" alt="<?php echo e($best["common_name"]); ?>">
                        <figcaption><?php echo e($best["common_name"]); ?></figcaption>
                    </figure>
                </div>
            </section>
            <?php } ?>
        </section>

<?php } elseif ($results !== null) { ?>

        <section class="identification-result">
            <h2>No Close Match Found</h2>
            <p>Your pictures do not look close enough to any plant in our collection to identify it.
               The closest plants are listed below, but they are only weak matches.
               Try a clearer picture, or use <a href="plant_search.php">Search Plants</a> to look a plant up by name.</p>
        </section>

<?php } ?>

<?php if ($results !== null && count($results) > 0) {
	$others = $matched ? array_slice($results, 1) : $results;
	if (count($others) > 0) {
?>

        <!-- Other possible plants -->
        <section class="identification-result">
            <h2><?php echo $matched ? "Other Similar Plants" : "Closest Plants"; ?></h2>

            <div class="card-grid">
                <?php foreach ($others as $r) { ?>
                <article class="card">
                    <?php if ($r["image"] !== "") { ?>
                    <figure>
                        <img src="<?php echo e($r["image"]); ?>" alt="<?php echo e($r["common_name"]); ?>">
                    </figure>
                    <?php } ?>
                    <h4><em><?php echo e($r["scientific_name"]); ?></em></h4>
                    <p class="meta"><?php echo e($r["common_name"]); ?> &middot; Family: <?php echo e($r["family"]); ?></p>
                    <p>Picture similarity: <?php echo similarity($r["distance"]); ?>%</p>
                </article>
                <?php } ?>
            </div>
        </section>

<?php } } ?>

    </main>

    <?php include "footer.php" ?>

</body>
</html>
<!-- identify page end -->
