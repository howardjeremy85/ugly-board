<?php
/*
Filename: adminforums.php
Last Modified: 12/03/26

UglyBoard
Copyright (C) 2026 UglyBoard

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, either version 3 of the License, or
(at your option) any later version.
*/

require 'config.php';

$page_title = 'Forum Management';

if (!is_admin()) {
    header('Location: admin.php');
    exit;
}

// Let's grab the forums
$forums = $db->query('SELECT * FROM forums ORDER BY position, id')->fetchAll();

include 'header.php';

?>


<table class="forum-management">
    <tr>
        <th>Forum</th>
        <th>Position</th>
        <th>Actions</th>
    </tr>

    <?php foreach ($forums as $forum): ?>
    <tr>
        <td>
            <span class="forum-name">
                <?= h($forum['name']) ?>
            </span>
        </td>

        <td>
            <?= (int)$forum['position'] ?>
        </td>

        <td class="forum-actions">
            <a href="editforum.php?id=<?= (int)$forum['id'] ?>">
                Edit
            </a>

            <a class="delete"
               href="deleteforum.php?id=<?= (int)$forum['id'] ?>">
                Delete
            </a>
        </td>
    </tr>
    <?php endforeach; ?>
</table>


<?php include 'footer.php'; ?>