<?php
/*
Filename: admin.php
Last Modified: 12/03/26

UglyBoard
Copyright (C) 2026 UglyBoard

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, either version 3 of the License, or
(at your option) any later version.
*/

require 'config.php';
$error = '';
$notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_token();
    if (isset($_POST['login'])) {
        $q = $db->prepare('SELECT * FROM admins WHERE username = ?');
        $q->execute([(string)($_POST['username'] ?? '')]);
        $admin = $q->fetch();
        if ($admin && password_verify((string)($_POST['password'] ?? ''), $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int)$admin['id'];
            header('Location: admin.php');
            exit;
        }
        $error = 'Wrong username or password.';
    } elseif (isset($_POST['logout']) && is_admin()) {
        $_SESSION = [];
        session_regenerate_id(true);
        header('Location: index.php');
        exit;
    } elseif (isset($_POST['moderate']) && is_admin()) {
        $topic_id = filter_var($_POST['topic_id'] ?? null, FILTER_VALIDATE_INT);
        $action = (string)($_POST['action'] ?? '');
        if (!$topic_id || $topic_id < 1 || !in_array($action, ['lock','unlock','pin','unpin','delete'], true)) {
            $error = 'Choose a topic and action.';
        } else {
            $q = $db->prepare('SELECT id FROM topics WHERE id = ?');
            $q->execute([$topic_id]);
            if (!$q->fetch()) $error = 'Topic not found.';
            else {
                try {
                    if ($action === 'delete') {
                        // Delete the posts first since they belong to the topic
                        $db->beginTransaction();
                        $q = $db->prepare('DELETE FROM posts WHERE topic_id = ?');
                        $q->execute([$topic_id]);
                        $q = $db->prepare('DELETE FROM topics WHERE id = ?');
                        $q->execute([$topic_id]);
                        $db->commit();
                    } else {
                        $column = in_array($action, ['lock','unlock'], true) ? 'is_locked' : 'is_pinned';
                        $value = in_array($action, ['lock','pin'], true) ? 1 : 0;
                        $q = $db->prepare('UPDATE topics SET ' . $column . ' = ? WHERE id = ?');
                        $q->execute([$value, $topic_id]);
                    }
                    $notice = 'Topic updated.';
                } catch (Throwable $e) {
                    if ($db->inTransaction()) $db->rollBack();
                    $error = 'Could not update topic.';
                }
            }
        }
    } elseif (isset($_POST['save']) && is_admin()) {
        // Just the first few board settings
        $zones = ['UTC','America/New_York','America/Chicago','America/Denver','America/Los_Angeles','America/Anchorage','Pacific/Honolulu'];
        $dates = ['M j, Y','F j, Y','m/d/Y','d/m/Y','Y-m-d','l, F j, Y'];
        $times = ['g:i A','h:i A','H:i','g:i:s A','H:i:s'];
        $topics = filter_var($_POST['topics_per_page'] ?? null, FILTER_VALIDATE_INT);
        $posts = filter_var($_POST['posts_per_page'] ?? null, FILTER_VALIDATE_INT);
        $name = trim((string)($_POST['board_name'] ?? ''));
        $description = trim((string)($_POST['board_description'] ?? ''));
        $zone = (string)($_POST['timezone'] ?? '');
        $date = (string)($_POST['date_format'] ?? '');
        $time = (string)($_POST['time_format'] ?? '');
        if ($name === '' || strlen($name) > 120 || strlen($description) > 250 || !in_array($zone, $zones, true) || !in_array($date, $dates, true) || !in_array($time, $times, true) || $topics === false || $posts === false || $topics < 5 || $topics > 100 || $posts < 5 || $posts > 100) {
            $error = 'Please check your settings.';
        } else {
            $q = $db->prepare('UPDATE settings SET value = ? WHERE name = ?');
            foreach (['board_name'=>$name,'board_description'=>$description,'timezone'=>$zone,'date_format'=>$date,'time_format'=>$time,'topics_per_page'=>(string)$topics,'posts_per_page'=>(string)$posts] as $key=>$value) {
                $q->execute([$value,$key]);
            }
            $notice = 'Your settings have been saved.';
        }
    } elseif (isset($_POST['addforum']) && is_admin()) {
        // Adding a new forum to the database
        $fname = trim((string)($_POST['forum_name'] ?? ''));
        $fdescription = trim((string)($_POST['forum_description'] ?? ''));
        if ($fname === '' || strlen($fname) > 120 || strlen($fdescription) > 250) {
            $error = 'Please check your lengths.';
        } else {
			$q = $db->prepare(
				'INSERT INTO forums (name, description) VALUES (?, ?)'
				);

			$q->execute([$fname, $fdescription]);
		
            $notice = 'Your forum has been added.';
        }
		
		
    }
}
$page_title = 'Administration';
include 'header.php';
?>
<h2>UglyBoard Administration</h2>
<p><small>Basic settings - more admin tools will be added later.</small></p>
<br>

<?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
<?php if ($notice): ?><p><?= h($notice) ?></p><?php endif; ?>
<?php if (!is_admin()): ?>
<p>Administrator Login</p>
<form method="post"><input type="hidden" name="csrf" value="<?= h(token()) ?>">
<p>Username:<br><input name="username" required autocomplete="username"></p>
<p>Password:<br><input type="password" name="password" required autocomplete="current-password"></p>
<p><button name="login" value="1">Login</button></p></form>
<?php else: ?>

<div class="admin-nav">
    <a href="admin.php">Admin Home</a>
    <a href="admin.php#settings">Board Settings</a>
    <a href="adminforums.php">Forum Management</a>
    <a href="admin.php#topic-tools">Topic Moderation</a>
</div>


<form method="post"><input type="hidden" name="csrf" value="<?= h(token()) ?>">
<table class="admin-form" id="settings">
<tr class="tablehead"><th colspan="2" align="left">General Board Settings</th></tr>
<tr><td>Board Name</td><td><input name="board_name" maxlength="120" size="45" value="<?= h(setting('board_name')) ?>" required></td></tr>
<tr><td>Board Description</td><td><input name="board_description" maxlength="250" size="45" value="<?= h(setting('board_description')) ?>"></td></tr>
<tr><td>Default Time Zone</td><td><select name="timezone">
<?php foreach (['UTC'=>'UTC (GMT)','America/New_York'=>'Eastern Time (US)','America/Chicago'=>'Central Time (US)','America/Denver'=>'Mountain Time (US)','America/Los_Angeles'=>'Pacific Time (US)','America/Anchorage'=>'Alaska Time (US)','Pacific/Honolulu'=>'Hawaii Time (US)'] as $value=>$label): ?>
<option value="<?= h($value) ?>" <?= setting('timezone') === $value ? 'selected' : '' ?>><?= h($label) ?></option>
<?php endforeach; ?></select></td></tr>
<tr><td>Date Format</td><td><select name="date_format">
<?php foreach (['M j, Y','F j, Y','m/d/Y','d/m/Y','Y-m-d','l, F j, Y'] as $format): ?>
<option value="<?= h($format) ?>" <?= setting('date_format') === $format ? 'selected' : '' ?>><?= h((new DateTimeImmutable('2026-12-02 15:45:00', new DateTimeZone('UTC')))->format($format)) ?></option>
<?php endforeach; ?></select></td></tr>
<tr><td>Time Format</td><td><select name="time_format">
<?php foreach (['g:i A','h:i A','H:i','g:i:s A','H:i:s'] as $format): ?>
<option value="<?= h($format) ?>" <?= setting('time_format') === $format ? 'selected' : '' ?>><?= h((new DateTimeImmutable('2026-12-02 15:45:30', new DateTimeZone('UTC')))->format($format)) ?></option>
<?php endforeach; ?></select></td></tr>
<tr><td>Topics Per Page</td><td><select name="topics_per_page">
<?php foreach ([5,10,15,20,25,50,100] as $number): ?><option value="<?= $number ?>" <?= (int)setting('topics_per_page', '20') === $number ? 'selected' : '' ?>><?= $number ?> topics</option><?php endforeach; ?>
</select></td></tr>
<tr><td>Posts Per Page</td><td><select name="posts_per_page">
<?php foreach ([5,10,15,20,25,50,100] as $number): ?><option value="<?= $number ?>" <?= (int)setting('posts_per_page', '15') === $number ? 'selected' : '' ?>><?= $number ?> posts</option><?php endforeach; ?>
</select></td></tr>
<tr><td>Example</td><td><?= h(display_date('2026-12-02 15:45:30')) ?><br><small>Preview after saving settings</small></td></tr>
<tr><td colspan="2"><button name="save" value="1">Save Settings</button></td></tr>
</table>
</form>

<br>

<form method="post"><input type="hidden" name="csrf" value="<?= h(token()) ?>">
<table class="admin-form">
<tr class="tablehead"><th colspan="2" align="left">Add New Forum</th></tr>
<tr><td>Forum Name</td><td><input name="forum_name" maxlength="120" size="45" placeholder="Forum Name" required></td></tr>
<tr><td>Forum Description</td><td><input name="forum_description" maxlength="250" size="45" placeholder="Add a description"></td></tr>
<tr><td colspan="2"><button name="addforum" value="1">Add Forum</button></td></tr>
</table>
</form>

<br />

<?php $admin_topics = $db->query('SELECT t.id, t.title, f.name AS forum_name FROM topics t JOIN forums f ON f.id = t.forum_id ORDER BY t.id DESC LIMIT 100')->fetchAll(); ?>
<div class="admin-section" id="topic-tools">

    <form method="post"
          onsubmit="return this.elements['action'].value !== 'delete' || confirm('Delete this topic and all its replies?');">

        <input type="hidden"
               name="csrf"
               value="<?= h(token()) ?>">

        <table class="admin-form">

            <tr>
                <th colspan="2">Topic Moderation</th>
            </tr>

            <tr>
                <td class="form-label">Topic</td>
                <td>
                    <select name="topic_id" required>
                        <?php foreach ($admin_topics as $item): ?>
                            <option value="<?= (int)$item['id'] ?>">
                                <?= h($item['forum_name'] . ' - ' . $item['title']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>

            <tr>
                <td class="form-label">Action</td>
                <td>
                    <select name="action">
                        <option value="lock">Lock</option>
                        <option value="unlock">Unlock</option>
                        <option value="pin">Pin (Sticky)</option>
                        <option value="unpin">Unpin</option>
                        <option value="delete">Delete Permanently</option>
                    </select>
                </td>
            </tr>

            <tr>
                <td colspan="2" class="form-buttons">
                    <button name="moderate" value="1">
                        Update Topic
                    </button>
                </td>
            </tr>

        </table>
    </form>

    <p>
        <small>
            The newest 100 topics are listed.
            Deleted topics and replies cannot be recovered
            unless you have a database backup.
        </small>
    </p>
</div>

<?php endif; ?>
<?php include 'footer.php'; ?>
