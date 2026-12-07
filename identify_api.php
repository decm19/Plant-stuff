<?php
/*
 * File:        identify_api.php
 * Author:      VWZ
 * Description: Sends a plant photo to the Pl@ntNet identification API with
 *              cURL and returns the best matches as a simple array.
 *              Used by identify_wuzhen.php. Needs PHP's cURL extension and
 *              an internet connection.
 */

/* True when the cURL functions are available */
function identify_api_available() {
	return function_exists("curl_init");
}

/* Finds a certificate bundle so HTTPS works on XAMPP for Windows,
   where PHP often has no certificate file set up. */
function identify_ca_file() {
	if (ini_get("curl.cainfo")) {
		return null;      // PHP already has one
	}
	$candidates = array(
		dirname(PHP_BINARY) . "/curl-ca-bundle.crt",       // XAMPP: apache/bin
		dirname(PHP_BINARY) . "/../../php/extras/ssl/cacert.pem",
		"C:/xampp/apache/bin/curl-ca-bundle.crt",
		"C:/xampp/php/extras/ssl/cacert.pem"
	);
	foreach ($candidates as $file) {
		if (is_file($file)) {
			return $file;
		}
	}
	return null;
}

/*
 * Identify the plant in $file (MIME type $mime).
 * Returns an array of up to $max matches:
 *   scientific_name, common_names (array), family, genus, score (0-100)
 * or false on failure, with a message for the user in $error.
 * An empty array means the photo was read but no plant was recognised.
 */
function identify_plant($file, $mime, $max, &$error) {
	$url = PLANTNET_ENDPOINT . "?" . http_build_query(array(
		"api-key"    => PLANTNET_API_KEY,
		"lang"       => "en",
		"nb-results" => $max
	));

	$curl = curl_init($url);
	curl_setopt($curl, CURLOPT_POST, true);
	curl_setopt($curl, CURLOPT_POSTFIELDS, array(
		"images" => new CURLFile($file, $mime, "photo." . ($mime === "image/png" ? "png" : "jpg")),
		"organs" => "auto"
	));
	curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
	curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, 10);
	curl_setopt($curl, CURLOPT_TIMEOUT, 40);
	$ca = identify_ca_file();
	if ($ca !== null) {
		curl_setopt($curl, CURLOPT_CAINFO, $ca);
	}

	$body   = curl_exec($curl);
	$status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
	$curl_error = curl_error($curl);
	curl_close($curl);

	if ($body === false) {
		$error = "The identification service could not be reached. Please check the internet connection and try again."
			. ($curl_error !== "" ? " (" . $curl_error . ")" : "");
		return false;
	}
	if ($status === 404) {
		return array();     // Pl@ntNet: no plant found in the photo
	}
	if ($status === 401 || $status === 403) {
		$error = "The identification service refused the API key. Please check PLANTNET_API_KEY in identify_config.php.";
		return false;
	}
	if ($status === 429) {
		$error = "The daily identification limit has been reached. Please try again tomorrow.";
		return false;
	}
	if ($status !== 200) {
		$error = "The identification service returned an error (HTTP " . $status . "). Please try again later.";
		return false;
	}

	$data = json_decode($body, true);
	if (!is_array($data) || !isset($data["results"]) || !is_array($data["results"])) {
		$error = "The identification service sent an answer that could not be read.";
		return false;
	}

	$matches = array();
	foreach (array_slice($data["results"], 0, $max) as $r) {
		$sp = isset($r["species"]) ? $r["species"] : array();
		$matches[] = array(
			"scientific_name" => isset($sp["scientificNameWithoutAuthor"]) ? $sp["scientificNameWithoutAuthor"] : "Unknown",
			"common_names"    => isset($sp["commonNames"]) && is_array($sp["commonNames"]) ? $sp["commonNames"] : array(),
			"family"          => isset($sp["family"]["scientificNameWithoutAuthor"]) ? $sp["family"]["scientificNameWithoutAuthor"] : "",
			"genus"           => isset($sp["genus"]["scientificNameWithoutAuthor"]) ? $sp["genus"]["scientificNameWithoutAuthor"] : "",
			"score"           => isset($r["score"]) ? (int)round($r["score"] * 100) : 0
		);
	}
	return $matches;
}
