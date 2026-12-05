<?php
/*
Filename: editforum.php
Last Modified: 12/03/26

UglyBoard
Copyright (C) 2026 UglyBoard

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, either version 3 of the License, or
(at your option) any later version.
*/

require 'config.php';

// Only administrators can edit forums
if (!is_admin()) {
    header('Location: admin.php');
    exit;
}

// Get the forum ID from the URL
$forum_id = (int)($_GET['id'] ?? $_POST['forum_id'] ?? 0);

// Find the forum
$q = $db->prepare('SELECT * FROM forums WHERE id = ?');
$q->execute([$forum_id]);
$forum = $q->fetch();

if (!$forum) {
    header('Location: adminforums.php');
    exit;
}

if (isset($_POST['edit']) && is_admin()) {
	
	check_token();
	
        // Editing a forum to the database
        $fname = trim((string)($_POST['forum_name'] ?? ''));
        $fdescription = trim((string)($_POST['forum_description'] ?? ''));
		$fposition = filter_var($_POST['forum_position'] ?? null, FILTER_VALIDATE_INT);
        if ($fname === '' || strlen($fname) > 120 || strlen($fdescription) > 250 || $fposition === false || $fposition < 0) {
            $error = 'Please check your lengths.';
        } else {
			$q = $db->prepare(
				'UPDATE forums SET name = ?, description = ?, position =? WHERE id = ?'
			);

			$q->execute([$fname, $fdescription, $fposition, $forum_id]);	
		
            $notice = 'Your forum has been edited.';
			
			header('Location: adminforums.php');
            exit;
        }
}
$page_title = 'Edit Forum';
include 'header.php';
?>

<p><small><a href="adminforums.php">Forum Management</a></small></p>

<h2>Edit Forum</h2>

<?php if (!empty($error)): ?>
    <p class="error"><?= h($error) ?></p>
<?php endif; ?>

<form method="post">
    <input type="hidden" name="csrf" value="<?= h(token()) ?>">
    <input type="hidden" name="forum_id" value="<?= (int)$forum['id'] ?>">

    <table class="admin-form">
        <tr>
            <th colspan="2">Edit Forum</th>
        </tr>

        <tr>
            <td class="form-label">Forum Name</td>
            <td>
                <input type="text"
                       name="forum_name"
                       maxlength="120"
                       size="45"
                       value="<?= h($forum['name']) ?>"
                       required>
            </td>
        </tr>

        <tr>
            <td class="form-label">Forum Description</td>
            <td>
                <input type="text"
                       name="forum_description"
                       maxlength="250"
                       size="45"
                       value="<?= h($forum['description']) ?>">
            </td>
        </tr>

        <tr>
            <td class="form-label">Forum Position</td>
            <td>
                <input type="number"
                       name="forum_position"
                       min="0"
                       value="<?= (int)$forum['position'] ?>"
                       required>
            </td>
        </tr>

        <tr>
            <td colspan="2" class="form-buttons">
                <button name="edit" value="1">Save Changes</button>
                <a href="adminforums.php">Cancel</a>
            </td>
        </tr>
    </table>
</form>


<?php include 'footer.php'; ?>
