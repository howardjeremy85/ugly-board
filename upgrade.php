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
        // Start the Database Upgrade
		$db->beginTransaction();
		
		// Add topic views if upgrading from an older version
		$columns = $db->query('PRAGMA table_info(topics)')->fetchAll();
		$names = array_column($columns, 'name');

		if (!in_array('views', $names, true)) {
			$db->exec(
				'ALTER TABLE topics
				ADD COLUMN views INTEGER NOT NULL DEFAULT 0'
			);
		}		

		// Create users table if missing
		$db->exec('
			CREATE TABLE IF NOT EXISTS users (
				id INTEGER PRIMARY KEY AUTOINCREMENT,
				username TEXT NOT NULL UNIQUE COLLATE NOCASE,
				email TEXT NOT NULL UNIQUE COLLATE NOCASE,
				password_hash TEXT NOT NULL,
				postcount INTEGER NOT NULL DEFAULT 0,
				lastseen TEXT DEFAULT NULL,
				registered TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
			)
		');

		// Check whether forums already has count_posts
		$columns = $db->query('PRAGMA table_info(forums)')->fetchAll();
		$names = array_column($columns, 'name');

		if (!in_array('count_posts', $names, true)) {
			$db->exec(
				'ALTER TABLE forums
				ADD COLUMN count_posts INTEGER NOT NULL DEFAULT 1'
			);
		}
		
		// Check whether topics already has user_id
		$columns = $db->query('PRAGMA table_info(topics)')->fetchAll();
		$names = array_column($columns, 'name');

		if (!in_array('user_id', $names, true)) {
			$db->exec(
				'ALTER TABLE topics
				ADD COLUMN user_id INTEGER REFERENCES users(id)'
			);		
		}
		// Check whether posts already has user_id
		$columns = $db->query('PRAGMA table_info(posts)')->fetchAll();
		$names = array_column($columns, 'name');

		if (!in_array('user_id', $names, true)) {
			$db->exec(
				'ALTER TABLE posts
				ADD COLUMN user_id INTEGER REFERENCES users(id)'
			);
		}	
	

		// Set the database schema version
		$q = $db->prepare(
			"UPDATE settings SET value = ? WHERE name = 'schema_version'"
		);
		$q->execute(['5']);

		$db->commit();
		$done = true;
		
	} catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
      }

        $error = 'Could not update the database. Check the database permissions.';
    }
}		

$page_title = 'Upgrade';
include 'header.php';
?>
<h2>Upgrade UglyBoard to Alpha 5</h2>
<?php if ($done): ?><p>The database has been updated. <a href="admin.php">Return to the Admin CP</a>.</p>
<?php else: ?>
<p>
    This update adds the member account database structure
    and forum post-counting settings.
    Existing topics and posts will be preserved.
</p>
<p>Back up your <b>data/forum.sqlite</b> database before continuing.</p>
<?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
<form method="post"><input type="hidden" name="csrf" value="<?= h(token()) ?>"><button type="submit">Run Alpha 5 Update</button></form>
<?php endif; ?>
<p><small>Remove install.php and upgrade.php from the public web directory afterward.</small></p>
<?php include 'footer.php'; ?>
