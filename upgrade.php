<?php
/*
Filename: upgrade.php
Last Modified: 12/03/26

UglyBoard
Copyright (C) 2026 UglyBoard

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, either version 3 of the License, or
(at your option) any later version.
*/

require 'config.php';
if (!is_admin()) { http_response_code(403); exit('Please log into admin.php first.'); }
$error = '';
$done = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_token();
    try {
        // Only add these columns if the older database does not have them
        $columns = $db->query('PRAGMA table_info(topics)')->fetchAll();
        $names = array_column($columns, 'name');
        $db->beginTransaction();
        if (!in_array('views', $names, true)) $db->exec('ALTER TABLE topics ADD COLUMN views INTEGER NOT NULL DEFAULT 0');
        $db->commit();
        $done = true;
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        $error = 'Could not update the database. Check the database permissions.';
    }
}
$page_title = 'Upgrade';
include 'header.php';
?>
<h2>Upgrade UglyBoard to Alpha 4</h2>
<?php if ($done): ?><p>The database has been updated. <a href="admin.php">Return to the Admin CP</a>.</p>
<?php else: ?>
<p>This adds a vuew counter to the topics. Existing posts will be preserved.</p>
<p>Back up your <b>data/forum.sqlite</b> database before continuing.</p>
<?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
<form method="post"><input type="hidden" name="csrf" value="<?= h(token()) ?>"><button type="submit">Run Alpha 4 Update</button></form>
<?php endif; ?>
<p><small>Remove install.php and upgrade.php from the public web directory afterward.</small></p>
<?php include 'footer.php'; ?>
