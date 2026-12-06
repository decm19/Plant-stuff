<?php
/*
 * File:        plant_form.php
 * Author:      VWZ
 * Description: The form fields shared by plant_add.php and plant_edit.php.
 *              Expects $p (current values), $is_new (true when adding) and,
 *              when editing, $current_image to be set by the including page.
 */
?>
<label for="scientific_name">Scientific name:</label>
<input type="text" id="scientific_name" name="scientific_name" required="required" maxlength="100" placeholder="e.g. Nephelium lappaceum" value="<?php echo e($p["scientific_name"]); ?>" /><br/>

<label for="common_name">Common name:</label>
<input type="text" id="common_name" name="common_name" maxlength="100" placeholder="e.g. Rambutan" value="<?php echo e($p["common_name"]); ?>" /><br/>

<label for="family">Family:</label>
<input type="text" id="family" name="family" required="required" maxlength="50" pattern="[A-Za-z]+" placeholder="e.g. Sapindaceae" value="<?php echo e($p["family"]); ?>" /><br/>

<label for="genus">Genus:</label>
<input type="text" id="genus" name="genus" required="required" maxlength="50" pattern="[A-Za-z]+" placeholder="e.g. Nephelium" value="<?php echo e($p["genus"]); ?>" /><br/>

<label for="description">Description:</label>
<textarea id="description" name="description" rows="6" cols="40" required="required" maxlength="2000"><?php echo e($p["description"]); ?></textarea><br/>

<?php if (!$is_new && $current_image !== null && $current_image !== "") { ?>
	<p>Current picture:</p>
	<img class="contribution-thumb" src="<?php echo e($current_image); ?>" alt="Current picture of <?php echo e($p["scientific_name"]); ?>" />
<?php } ?>

<label for="image"><?php echo $is_new ? "Picture (JPG or PNG, max 2 MB):" : "New picture (leave empty to keep the current one):"; ?></label>
<input type="hidden" name="MAX_FILE_SIZE" value="2097152" />
<input type="file" id="image" name="image" accept="image/jpeg,image/png"<?php if ($is_new) { echo ' required="required"'; } ?> /><br/>
