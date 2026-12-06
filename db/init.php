<?php
/*
 * File:        init.php
 * Author:      FloraDB team
 * Description: Creates the floradb database and all tables if they do not
 *              exist, and adds the default admin account (Admin / Admin).
 */

// Create database initialization connection
$init_db = true;
$connection = include "connect.php";

// Create database
$sql = "CREATE DATABASE IF NOT EXISTS floradb";
if (!mysqli_query($connection, $sql)) {
    die("Error creating database: " . mysqli_error($connection));
}

// Close database initialization connection
mysqli_close($connection);

// Reconnect with normal connection
$init_db = NULL;
$connection = include "connect.php";

// Create tables
$sql = "CREATE TABLE IF NOT EXISTS register (
	id INT(6) UNSIGNED AUTO_INCREMENT UNIQUE PRIMARY KEY, 
	firstname VARCHAR(25) NOT NULL,
	lastname VARCHAR(25) NOT NULL,
	email VARCHAR(100) NOT NULL UNIQUE,
	username VARCHAR(50) NOT NULL UNIQUE,
	address_street VARCHAR(200),
	address_city VARCHAR(50),
	address_state VARCHAR(20),
	address_postcode VARCHAR(5),
	phone VARCHAR(20),
	reg_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
	)";

if (!mysqli_query($connection, $sql)) {
    die("Error creating table register: " . mysqli_error($connection));
}


$sql = "CREATE TABLE IF NOT EXISTS users (
	id INT(6) UNSIGNED AUTO_INCREMENT UNIQUE PRIMARY KEY, 
	firstname VARCHAR(25) NOT NULL,
	lastname VARCHAR(25) NOT NULL,
	email VARCHAR(100) NOT NULL UNIQUE,
	username VARCHAR(50) NOT NULL UNIQUE,
	password_hash VARCHAR(60),
	role VARCHAR(10) NOT NULL DEFAULT 'user',
	profile_picture VARCHAR(255) DEFAULT NULL
	)";

if (!mysqli_query($connection, $sql)) {
    die("Error creating table users: " . mysqli_error($connection));
}

$sql = "CREATE TABLE IF NOT EXISTS enquiries (
	id INT(6) UNSIGNED AUTO_INCREMENT UNIQUE PRIMARY KEY,
	firstname VARCHAR(30) NOT NULL,
	lastname VARCHAR(30),
	email VARCHAR(50),
	phone VARCHAR(20),
	enquiry VARCHAR(20),
	comments TEXT,
	status VARCHAR(20) NOT NULL DEFAULT 'pending',
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
	)";

if (!mysqli_query($connection, $sql)) {
    die("Error creating table enquiries: " . mysqli_error($connection));
}

// If enquiries was created before status / created_at existed, add them now
$check = mysqli_query($connection, "SHOW COLUMNS FROM enquiries LIKE 'status'");
if (mysqli_num_rows($check) == 0) {
    mysqli_query($connection, "ALTER TABLE enquiries ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'pending'");
}
$check = mysqli_query($connection, "SHOW COLUMNS FROM enquiries LIKE 'created_at'");
if (mysqli_num_rows($check) == 0) {
    mysqli_query($connection, "ALTER TABLE enquiries ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
}

// Anti-spam: records each successful enquiry submission by IP address
$sql = "CREATE TABLE IF NOT EXISTS submission_log (
	id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
	ip_address VARCHAR(45) NOT NULL,
	submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
	)";

if (!mysqli_query($connection, $sql)) {
    die("Error creating table submission_log: " . mysqli_error($connection));
}

// contributions: plant photos sent in by logged-in users.
// plant_photo stores the file path (the picture is saved in uploads/contributions/).
// status is pending until an admin approves or rejects it in view_contribute.php;
// only approved contributions are shown on contributor.php.
$sql = "CREATE TABLE IF NOT EXISTS contributions (
	id INT(6) UNSIGNED AUTO_INCREMENT UNIQUE PRIMARY KEY, 
	user_id INT(6) UNSIGNED,
	contributor_name VARCHAR(30) NOT NULL,
	plant_name VARCHAR(50),
	plant_photo VARCHAR(255),
	comments TEXT,
	status VARCHAR(20) NOT NULL DEFAULT 'pending',
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
	)";

if (!mysqli_query($connection, $sql)) {
    die("Error creating table contributions: " . mysqli_error($connection));
}

// If contributions was created by an older version of this file, update it now
$check = mysqli_query($connection, "SHOW COLUMNS FROM contributions LIKE 'user_id'");
if (mysqli_num_rows($check) == 0) {
    mysqli_query($connection, "ALTER TABLE contributions ADD COLUMN user_id INT(6) UNSIGNED AFTER id");
}
$check = mysqli_query($connection, "SHOW COLUMNS FROM contributions LIKE 'status'");
if (mysqli_num_rows($check) == 0) {
    mysqli_query($connection, "ALTER TABLE contributions ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'pending'");
}
$check = mysqli_query($connection, "SHOW COLUMNS FROM contributions LIKE 'created_at'");
if (mysqli_num_rows($check) == 0) {
    mysqli_query($connection, "ALTER TABLE contributions ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
}
$check = mysqli_query($connection, "SHOW COLUMNS FROM contributions WHERE Field = 'plant_photo' AND Type LIKE '%blob%'");
if (mysqli_num_rows($check) > 0) {
    mysqli_query($connection, "ALTER TABLE contributions MODIFY plant_photo VARCHAR(255)");
}

// plant: the plant collection used by the Species page, Search Plants,
// Plant Management (view_plants.php) and the Identify page.
// image is a file path; image_hash is kept for the image comparison on Identify.
$sql = "CREATE TABLE IF NOT EXISTS plant (
	id INT(6) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
	scientific_name VARCHAR(100) NOT NULL UNIQUE,
	common_name VARCHAR(100),
	family VARCHAR(50) NOT NULL,
	genus VARCHAR(50) NOT NULL,
	description TEXT,
	image VARCHAR(255),
	image_hash VARCHAR(16) DEFAULT NULL,
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
	)";

if (!mysqli_query($connection, $sql)) {
    die("Error creating table plant: " . mysqli_error($connection));
}

// Fill the plant table with the starting species (only if it is empty)
$result = mysqli_query($connection, "SELECT COUNT(*) AS c FROM plant");
$row = mysqli_fetch_assoc($result);
if ($row["c"] == 0) {
	$seed = include __DIR__ . "/plant_seed.php";
	$stmt = mysqli_prepare($connection,
		"INSERT INTO plant (scientific_name, common_name, family, genus, description, image)
		 VALUES (?, ?, ?, ?, ?, ?)");
	foreach ($seed as $p) {
		mysqli_stmt_bind_param($stmt, "ssssss", $p[0], $p[1], $p[2], $p[3], $p[4], $p[5]);
		mysqli_stmt_execute($stmt);
	}
	mysqli_stmt_close($stmt);
}

// Add the default admin account (only if there is no admin yet).
// Username: Admin, password: Admin (both case-insensitive).
// The password is hashed in lowercase; login_process.php lowercases
// the admin's typed password before checking it.
$result = mysqli_query($connection, "SELECT COUNT(*) AS c FROM users WHERE role = 'admin'");
$row = mysqli_fetch_assoc($result);
if ($row["c"] == 0) {
	$admin_first = "Admin";
	$admin_last  = "Admin";
	$admin_email = "admin@floradb.com";
	$admin_user  = "Admin";
	$admin_hash  = password_hash("admin", PASSWORD_DEFAULT);

	$stmt = mysqli_prepare($connection,
		"INSERT INTO users (firstname, lastname, email, username, password_hash, role)
		 VALUES (?, ?, ?, ?, ?, 'admin')");
	mysqli_stmt_bind_param($stmt, "sssss",
		$admin_first, $admin_last, $admin_email, $admin_user, $admin_hash);
	if (!mysqli_stmt_execute($stmt)) {
		die("Error adding default admin: " . mysqli_error($connection));
	}
	mysqli_stmt_close($stmt);
}

// Close normal connection
mysqli_close($connection);


