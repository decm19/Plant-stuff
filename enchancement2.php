<?php
/*
 * File:        enchancement2.php
 * Author:      FloraDB team (VWZ, LYH)
 * Description: Lists the PHP/MySQL enhancements made for Assignment 2.
 *              For each one it explains what goes beyond the basic
 *              requirements and how a programmer would implement it.
 *              (The file name follows the assignment brief.)
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="description" content="The PHP and MySQL enhancements of the FloraDB website for Assignment 2." />
  <meta name="keywords" content="enhancement, PHP, MySQL, plant management, search, anti-spam" />
  <meta name="author" content="VWZ, LYH" />
  <title>Enhancements (Assignment 2)</title>
  <link rel="stylesheet" href="style/style.css">
</head>
<body>

<?php include "header.php" ?>
<div class="layout">
  <main>

    <section>
      <h1>Enhancements &ndash; Assignment 2</h1>
      <p>
        This page lists the server-side enhancements added to FloraDB on top of the
        basic Assignment 2 requirements (shared PHP includes, the three form processing
        pages, registration, login, the three admin view pages and user management).
        Every enhancement is built with PHP and MySQL using <code>mysqli</code> prepared
        statements. For each one we explain what it adds and how it is implemented.
        The CSS enhancements from Assignment 1 are on the
        <a href="enhancement.php">Assignment 1 enhancement page</a>.
      </p>
    </section>

    <div class="enhancement-grid">

      <!-- 1. Plant management -->
      <section class="enhancement" id="plant-management">
        <h2>1. Plants Management Module</h2>
        <p><strong>What it adds:</strong>
          The basic requirements only manage user accounts. With this module an admin can
          also view, add, edit and delete the plants in our collection. The Species page
          and Search Plants read from the same table, so a change made here shows up on
          the public pages straight away.
        </p>
        <p><strong>How it is implemented:</strong></p>
        <ul>
          <li>A new <code>plant</code> table (scientific name, common name, family, genus,
              description, picture path). <code>db/init.php</code> creates it and fills it
              with the 16 starting species from <code>db/plant_seed.php</code> when it is empty.</li>
          <li><code>view_plants.php</code> lists the plants with a summary per family, a search
              box, a family filter and sortable columns (a whitelist of column names stops SQL injection).</li>
          <li><code>plant_add.php</code>, <code>plant_edit.php</code> and <code>plant_delete.php</code>
              share <code>plant_functions.php</code> (server-side validation and picture upload)
              and <code>plant_form.php</code> (the form fields). Delete asks for confirmation
              and only runs on a POST request.</li>
          <li>Pictures are checked with <code>getimagesize()</code> (JPG/PNG, max 2 MB), saved in
              <code>uploads/plants/</code> under a random name, and only the path is stored.</li>
          <li><code>explorer3.php</code> now builds the Species cards from the table, grouped by family and genus.</li>
          <li>Every page starts with <code>admin_check.php</code>, so only a logged-in admin can use it.</li>
        </ul>
        <p class="reference">Developed by Voon Wu Zhen. Admin page: <code>view_plants.php</code> (log in as Admin).</p>
      </section>

      <!-- 2. Search plants -->
      <section class="enhancement" id="search-plants">
        <h2>2. Plants Search Feature</h2>
        <p><strong>What it adds:</strong>
          Visitors can search the whole plant collection instead of scrolling through the
          Species page. They can type a keyword, narrow the results by family and genus,
          and choose how the results are sorted.
        </p>
        <p><strong>How it is implemented:</strong></p>
        <ul>
          <li><a href="plant_search.php">plant_search.php</a> reads the search options from a GET form,
              so a search can be bookmarked or shared.</li>
          <li>The keyword is matched against the scientific name, common name, genus and
              description with <code>LIKE</code> in a prepared statement.</li>
          <li>The family and genus drop-down lists are built from the plant table
              (<code>SELECT DISTINCT</code>), and only values that exist are accepted.</li>
          <li>The SQL <code>WHERE</code> clause is built only from the options that were filled in,
              and the sort order comes from a fixed list.</li>
          <li>The results are shown as plant cards with a count of how many plants were found.</li>
        </ul>
        <p class="reference">Developed by Voon Wu Zhen. Also linked from the Explorer menu.</p>
      </section>

      <!-- 3. Sorting enquiries -->
      <section class="enhancement" id="sorting-enquiry">
        <h2>3. Sorting and Filtering Enquiries</h2>
        <p><strong>What it adds:</strong>
          The basic requirement is to list all enquiries. The admin can also sort them
          (ascending or descending) by submitted time, name, enquiry type or status,
          filter them by type and status, search them, and mark each enquiry as
          responded or pending.
        </p>
        <p><strong>How it is implemented:</strong></p>
        <ul>
          <li><code>status</code> and <code>created_at</code> columns were added to the
              <code>enquiries</code> table. <code>db/init.php</code> adds them to an existing
              table if they are missing.</li>
          <li>Clicking a column heading reloads <code>view_enquiry.php</code> with
              <code>sort</code> and <code>order</code> in the URL. Only column names in a whitelist
              are used in <code>ORDER BY</code>.</li>
          <li>The type, status and search filters are added to the query with prepared statements,
              and every link keeps the current filters.</li>
          <li>The summary shows the total, the number pending and the count per enquiry type.</li>
          <li>The "Mark responded / pending" buttons send a POST request that updates the status.</li>
        </ul>
        <p class="reference">Developed by LYH. Admin page: <code>view_enquiry.php</code> (log in as Admin).</p>
      </section>

      <!-- 4. Anti-spam -->
      <section class="enhancement" id="anti-spam">
        <h2>4. Anti-Spam Feature</h2>
        <p><strong>What it adds:</strong>
          A visitor who sends too many enquiries in a short time is blocked from the enquiry
          form for a while, which stops people from flooding the admin with messages.
          A visitor may send 3 enquiries within 10 minutes.
        </p>
        <p><strong>How it is implemented:</strong></p>
        <ul>
          <li>A new <code>submission_log</code> table stores the IP address and time of every
              successful enquiry.</li>
          <li><code>antispam.inc</code> counts the visitor's submissions in the last 10 minutes
              and works out how long they must wait.</li>
          <li><a href="enquiry.php">enquiry.php</a> checks this before showing the form; when the
              limit is reached it shows "Please try again in X minute(s)" instead.</li>
          <li><code>enquiry_process.php</code> checks again before saving, so the limit cannot be
              skipped by sending the form directly, and records each successful submission.</li>
        </ul>
        <p class="reference">Developed by LYH.</p>
      </section>

      <!-- 5. Forgot password -->
      <section class="enhancement" id="forgot-password">
        <h2>5. Forgot Password</h2>
        <p><strong>What it adds:</strong>
          A user who has forgotten their password can set a new one without help from the
          admin. (Logged-in users can also change their password and details on their
          profile page.)
        </p>
        <p><strong>How it is implemented:</strong></p>
        <ul>
          <li>The login page links to <a href="forgot_password.php">forgot_password.php</a>.</li>
          <li>The user enters their username, email and phone number. One prepared statement joins
              the <code>users</code> and <code>register</code> tables and checks that all three belong
              to the same normal account.</li>
          <li>If they match, the new password is saved with <code>password_hash()</code>.</li>
          <li>The error message never says which detail was wrong, so it cannot be used to
              find out which usernames exist. The admin password cannot be reset here.</li>
          <li>A real website would email a reset link; XAMPP cannot send email, so the stored
              details are used to confirm the user instead.</li>
        </ul>
        <p class="reference">Developed by Voon Wu Zhen.</p>
      </section>

    </div>

  </main>

  <aside>
    <h2>Summary</h2>
    <ul>
      <li>Plants Management Module (up to 10 marks)</li>
      <li>Plants Search Feature (up to 5 marks)</li>
      <li>Sorting and Filtering Enquiries (up to 5 marks)</li>
      <li>Anti-Spam Feature (up to 5 marks)</li>
      <li>Forgot Password (up to 5 marks)</li>
    </ul>

    <h2>How to Try Them</h2>
    <ul>
      <li>Admin features: log in with username <strong>Admin</strong> and password
          <strong>Admin</strong>, then type the admin page address (for example
          <code>view_plants.php</code>) in the address bar.</li>
      <li>Search Plants: Explorer menu &rarr; Search Plants.</li>
      <li>Anti-spam: send 4 enquiries in a row; the 4th is blocked.</li>
      <li>Forgot password: register an account, then use "Forgot password?" on the login page.</li>
    </ul>
  </aside>

</div>
<?php include "footer.php" ?>
</body>
</html>
