<?php
/*
Filename: deleteforum.php
Last Modified: 12/03/26

UglyBoard
Copyright (C) 2026 UglyBoard

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, either version 3 of the License, or
(at your option) any later version.
*/

require 'config.php';

// Only administrators can delete forums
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

// Delete the forum when the confirmation form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_token();

    // Only allow deleting empty forums for now
    $q = $db->prepare('SELECT COUNT(*) FROM topics WHERE forum_id = ?');
    $q->execute([$forum_id]);

    if ((int)$q->fetchColumn() === 0) {
        $q = $db->prepare('DELETE FROM forums WHERE id = ?');
        $q->execute([$forum_id]);

        header('Location: adminforums.php');
        exit;
    }

    $error = 'This forum still contains topics. Move or delete them first.';
}

$page_title = 'Delete Forum';
include 'header.php';
?>

<?php if (!empty($error)): ?>
    <p class="error"><?= h($error) ?></p>
<?php endif; ?>


<h2>Delete Forum</h2>

<?php if (!empty($error)): ?>
    <p class="error"><?= h($error) ?></p>
<?php endif; ?>

<div class="delete-warning">
    <strong>Are you sure you want to delete this forum?</strong>

    <p>
        Forum:
        <b><?= h($forum['name']) ?></b>
    </p>

    <p>
        <small>
            This action cannot be undone.
            Forums containing topics cannot be deleted.
        </small>
    </p>
</div>

<form method="post" class="delete-actions">
    <input type="hidden" name="csrf" value="<?= h(token()) ?>">
    <input type="hidden" name="forum_id" value="<?= (int)$forum['id'] ?>">

    <button type="submit">Yes, Delete Forum</button>
    <a href="adminforums.php">Cancel</a>
</form>


<?php include 'footer.php'; ?>
