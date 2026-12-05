<?php
/*
 * File:        user_form.php
 * Author:      VWZ
 * Description: The form fields shared by user_add.php and user_edit.php.
 *              Expects $f (current values), $is_new (true when adding)
 *              and $VALID_STATES to be set by the page that includes it.
 *              Optional: $show_password = false hides the new-password field
 *              when editing (used by my_profile.php, which has its own form).
 */
if (!isset($show_password)) {
	$show_password = true;
}
?>
<div class="form-personal">
	<label for="fname">First name:</label>
	<input type="text" id="fname" name="fname" required="required" maxlength="25" pattern="[A-Za-z]+" value="<?php echo e($f["fname"]); ?>" /><br/>

	<label for="lname">Last name:</label>
	<input type="text" id="lname" name="lname" required="required" maxlength="25" pattern="[A-Za-z]+" value="<?php echo e($f["lname"]); ?>" /><br/>

	<label for="email">Email:</label>
	<input type="email" id="email" name="email" required="required" maxlength="100" value="<?php echo e($f["email"]); ?>" /><br/>

	<?php if ($is_new) { ?>
		<label for="username">Username:</label>
		<input type="text" id="username" name="username" required="required" maxlength="25" pattern="[A-Za-z]+" value="<?php echo e($f["username"]); ?>" /><br/>

		<label for="password">Password:</label>
		<input type="password" id="password" name="password" required="required" minlength="8" /><br/>
	<?php } else { ?>
		<p>Username: <strong><?php echo e($f["username"]); ?></strong> (cannot be changed)</p>

		<?php if ($show_password) { ?>
			<label for="password">New password (leave blank to keep the current password):</label>
			<input type="password" id="password" name="password" minlength="8" /><br/>
		<?php } ?>
	<?php } ?>
</div>

<fieldset>
	<legend>Address</legend>

	<label for="street">Street Address:</label>
	<input type="text" id="street" name="address" required="required" maxlength="40" value="<?php echo e($f["address"]); ?>" /><br/>

	<label for="cityname">City/Town:</label>
	<input type="text" id="cityname" name="cityname" required="required" maxlength="20" value="<?php echo e($f["cityname"]); ?>" /><br/>

	<label for="state">State:</label>
	<select id="state" name="state">
		<?php foreach ($VALID_STATES as $s) { ?>
			<option<?php if ($f["state"] === $s) { echo ' selected="selected"'; } ?>><?php echo e($s); ?></option>
		<?php } ?>
	</select><br/>

	<label for="postcode">Postcode:</label>
	<input type="text" id="postcode" name="postcode" required="required" maxlength="5" pattern="\d{5}" value="<?php echo e($f["postcode"]); ?>" /><br/>
</fieldset>

<label for="phone">Phone:</label>
<input type="tel" id="phone" name="phone" required="required" placeholder="(##) ####-####" pattern="\(\d{2}\) +\d{4}-\d{4}" value="<?php echo e($f["phone"]); ?>" /><br/>
