<?php
/*
Filename: install.php
Last Modified: 12/04/26

UglyBoard
Copyright (C) 2026 UglyBoard

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, either version 3 of the License, or
(at your option) any later version.
*/


// Install UglyBoard for the first time
require 'config.php';
$error = '';
$installed = file_exists(__DIR__ . '/data/forum.sqlite');
if (!$installed && $_SERVER['REQUEST_METHOD'] === 'POST') {
    check_token();
    $password = (string)($_POST['password'] ?? '');
    $name = trim((string)($_POST['board_name'] ?? 'UglyBoard Forums'));
    if (strlen($password) < 12) {
        $error = 'Please choose an administrator password of at least 12 characters.';
    } elseif ($name === '' || strlen($name) > 120) {
        $error = 'Please enter a board name (up to 120 characters).';
    } elseif (!extension_loaded('pdo_sqlite')) {
        $error = 'This PHP installation needs the pdo_sqlite extension.';
    } else {
        try {
            $data = __DIR__ . '/data';
            if (!is_dir($data)) mkdir($data, 0700, true);
            $temp = $data . '/install-' . bin2hex(random_bytes(8)) . '.tmp';
            $newdb = new PDO('sqlite:' . $temp);
            $newdb->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $newdb->exec('PRAGMA foreign_keys = ON');
            $newdb->beginTransaction();
            $newdb->exec("CREATE TABLE settings (name TEXT PRIMARY KEY, value TEXT NOT NULL);
                CREATE TABLE admins (id INTEGER PRIMARY KEY, username TEXT NOT NULL UNIQUE, password_hash TEXT NOT NULL);
                CREATE TABLE forums (id INTEGER PRIMARY KEY, name TEXT NOT NULL, description TEXT NOT NULL DEFAULT '', position INTEGER NOT NULL DEFAULT 0, count_posts INTEGER NOT NULL DEFAULT 1);
                CREATE TABLE topics (id INTEGER PRIMARY KEY, forum_id INTEGER NOT NULL REFERENCES forums(id), user_id INTEGER REFERENCES users(id), title TEXT NOT NULL, guest_name TEXT NOT NULL, created_at TEXT NOT NULL, is_locked INTEGER NOT NULL DEFAULT 0, is_pinned INTEGER NOT NULL DEFAULT 0, views INTEGER NOT NULL DEFAULT 0);
                CREATE TABLE posts (id INTEGER PRIMARY KEY, topic_id INTEGER NOT NULL REFERENCES topics(id), user_id INTEGER REFERENCES users(id), guest_name TEXT NOT NULL, body TEXT NOT NULL, created_at TEXT NOT NULL);
				CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, username TEXT NOT NULL UNIQUE COLLATE NOCASE, email TEXT NOT NULL UNIQUE COLLATE NOCASE, password_hash TEXT NOT NULL, postcount INTEGER NOT NULL DEFAULT 0, lastseen TEXT DEFAULT NULL, registered TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP);
                CREATE INDEX idx_topics_forum ON topics(forum_id);
                CREATE INDEX idx_posts_topic ON posts(topic_id);");
            $values = [
                'board_name' => $name, 'board_description' => 'My PHP Message Board',
                'timezone' => 'UTC', 'date_format' => 'M j, Y', 'time_format' => 'g:i A',
                'topics_per_page' => '20', 'posts_per_page' => '15', 'schema_version' => '5'
            ];
            $insert = $newdb->prepare('INSERT INTO settings(name,value) VALUES (?,?)');
            foreach ($values as $key => $value) $insert->execute([$key, $value]);
            $insert = $newdb->prepare('INSERT INTO admins(username,password_hash) VALUES (?,?)');
            $insert->execute(['admin', password_hash($password, PASSWORD_DEFAULT)]);
            $insert = $newdb->prepare('INSERT INTO forums(name,description,position,count_posts) VALUES (?,?,?,?)');
            foreach ([
                ['Announcements', 'News and updates about this website.', 1, 1],
                ['General Discussion', 'Talk about anything here.', 2, 1],
                ['Computer Stuff', 'Computers, games and the internet.', 3, 1],
                ['Testing Forum', 'Just testing things out.', 4, 0]
            ] as $forum) $insert->execute($forum);
            // A sample discussion so the topic page can be tested
            $newdb->prepare('INSERT INTO topics(forum_id,user_id,title,guest_name,created_at) VALUES (?,?,?,?,?)')->execute([2, NULL, 'Welcome to UglyBoard!', 'admin', gmdate('Y-m-d H:i:s')]);
            $newdb->prepare('INSERT INTO posts(topic_id,user_id,guest_name,body,created_at) VALUES (?,?,?,?)')->execute([1, NULL, 'admin', 'This is the first test topic. You can now make topics, reply to them, and manage topics from the Admin page.', gmdate('Y-m-d H:i:s')]);
            $newdb->commit();
			$insert = null;			
            $newdb = null;
            @chmod($temp, 0600);
            if (file_exists($data . '/forum.sqlite') || !rename($temp, $data . '/forum.sqlite')) {
                @unlink($temp);
                throw new RuntimeException('Could not finish installation.');
            }
            header('Location: index.php');
            exit;
        } catch (Throwable $e) {
            if (isset($newdb) && $newdb instanceof PDO && $newdb->inTransaction()) $newdb->rollBack();
            if (isset($temp)) @unlink($temp);
            $error = 'Could not install. Check that the data directory is writable and SQLite is enabled.';
        }
    }
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Install UglyBoard</title><link rel="stylesheet" href="style.css"></head>
<body><div class="page"><h1>UglyBoard Installation</h1>
<?php if ($installed): ?>
<p>UglyBoard is already installed. <a href="index.php">Go to the forum</a>.</p>
<?php else: ?>
<p>Welcome! This will set up the database for your forum.</p>
<?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
<form method="post"><input type="hidden" name="csrf" value="<?= h(token()) ?>">
<p>Board Name:<br><input name="board_name" value="<?= h($_POST['board_name'] ?? 'UglyBoard Forums') ?>" maxlength="120" required></p>
<p>Administrator Username:<br><input value="admin" disabled><br><small>The first administrator will be named admin.</small></p>
<p>Administrator Password:<br><input name="password" type="password" minlength="12" required autocomplete="new-password"></p>
<button type="submit">Install UglyBoard</button></form>
<?php endif; ?>
<p><small>Requires PHP 8.2+ with PDO SQLite. Protect the data directory from web access.</small></p></div></body></html>
