<?php
/*
 * File:        identify.php
 * Author:      FloraDB team
 * Description: Entry page for Plant Identification. Plant Identification is
 *              an individual enhancement, so each member made their own
 *              version; this page links to each one. Every version uses the
 *              plant table and needs the user to be logged in.
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<meta name="description" content="Choose a way to identify a plant" />
	<meta name="keywords" content="FloraDB, identify" />
	<meta name="author" content="FloraDB team" />
	<title>Plant Identification</title>
	<link rel="stylesheet" href="style/style.css">
</head>
<body>
<?php include "header.php" ?>

<main class="identify-page">
	<section class="identify-panel">
		<h1>Plant Identification</h1>
		<p class="text-center">Each member of our team built a different way to identify plants from our collection.
		   Choose one below. You need to <a href="login.php">log in</a> to use them.</p>

		<div class="card-grid">
			<article class="card">
				<h3>Identify by Photo</h3>
				<p class="meta">By Voon Wu Zhen</p>
				<p>Upload a photo of a plant. It is identified by the Pl@ntNet plant recognition API, and the result is matched with the plants in our own collection.</p>
				<div class="family-buttons">
					<a href="identify_wuzhen.php" class="family-btn">Open</a>
				</div>
			</article>

			<article class="card">
				<h3>Yii Yang's Identify</h3>
				<p class="meta">By Yii Yang</p>
				<p>Yii Yang's version of Plant Identification.</p>
				<div class="family-buttons">
					<a href="identify_yiiyang.php" class="family-btn">Open</a>
				</div>
			</article>

			<article class="card">
				<h3>You Han's Identify</h3>
				<p class="meta">By Liu You Han</p>
				<p>Liu You Han's version of Plant Identification.</p>
				<div class="family-buttons">
					<a href="identify_liuyouhan.php" class="family-btn">Open</a>
				</div>
			</article>
		</div>
	</section>
</main>

<?php include "footer.php" ?>
</body>
</html>
