<?php
/*
Filename: newtopic.php
Last Modified: 12/03/26

UglyBoard
Copyright (C) 2026 UglyBoard

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, either version 3 of the License, or
(at your option) any later version.
*/

require 'config.php';
$forum_id = filter_input(INPUT_GET, 'forum', FILTER_VALIDATE_INT);
if (!$forum_id || $forum_id < 1) { http_response_code(404); exit('Forum not found.'); }
$q = $db->prepare('SELECT * FROM forums WHERE id = ?');
$q->execute([$forum_id]);
$forum = $q->fetch();
if (!$forum) { http_response_code(404); exit('Forum not found.'); }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_token();
    $name = trim((string)($_POST['guest_name'] ?? ''));
    $title = trim((string)($_POST['title'] ?? ''));
    $message = trim((string)($_POST['body'] ?? ''));
    if (!empty($_POST['website'])) $error = 'Could not submit topic.';
    elseif (!posting_text($name, 40) || !posting_text($title, 150) || !posting_text($message, 12000)) $error = 'Enter a name, title and message. One of the fields might be too long.';
    elseif (!posting_allowed()) $error = 'Please wait a few seconds before posting again.';
    else {
        try {
            $db->beginTransaction();
            $stamp = gmdate('Y-m-d H:i:s');
            $q = $db->prepare('INSERT INTO topics(forum_id,title,guest_name,created_at,is_locked,is_pinned) VALUES (?,?,?,?,0,0)');
            $q->execute([$forum_id, $title, $name, $stamp]);
            $new_id = (int)$db->lastInsertId();
            $q = $db->prepare('INSERT INTO posts(topic_id,guest_name,body,created_at) VALUES (?,?,?,?)');
            $q->execute([$new_id, $name, $message, $stamp]);
            $db->commit();
            $_SESSION['last_post_time'] = time();
            header('Location: topic.php?id=' . $new_id, true, 303);
            exit;
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            $error = 'Could not save your topic.';
        }
    }
}
$page_title = 'New Topic';
include 'header.php';
?>
<p><a href="index.php">Forum Index</a> &raquo; <a href="forum.php?id=<?= $forum_id ?>"><?= h($forum['name']) ?></a></p>
<h2>Make a New Topic</h2>
<?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>

<form method="post" action="newtopic.php?forum=<?= (int)$forum['id'] ?>">

    <input type="hidden" name="csrf" value="<?= h(token()) ?>">
    <input type="hidden" name="forum_id" value="<?= (int)$forum['id'] ?>">

    <table class="posting-form">
        <tr>
            <th colspan="2">Post New Topic</th>
        </tr>

        <tr>
            <td class="form-label">Your Name</td>
            <td>
                <input type="text"
                       name="guest_name"
                       maxlength="40"
                       placeholder="Enter your name"
                       required>
            </td>
        </tr>

        <tr>
            <td class="form-label">Topic Title</td>
            <td>
                <input type="text"
                       name="title"
                       maxlength="150"
                       placeholder="Enter a topic title"
                       required>
            </td>
        </tr>

        <tr>
            <td class="form-label">Message</td>
            <td>
                <textarea name="body"
                          rows="9"
                          maxlength="12000"
                          placeholder="Write your message here..."
                          required></textarea>
            </td>
        </tr>

        <tr>
            <td colspan="2" class="form-buttons">
                <button type="submit">Post Topic</button>
            </td>
        </tr>
    </table>

    <div class="bot-field" aria-hidden="true">
        <label>
            Leave this empty:
            <input name="website" tabindex="-1" autocomplete="off">
        </label>
    </div>
</form>

<p><small>Guest posting is allowed for now. Member accounts are coming later.</small></p>
<?php include 'footer.php'; ?>
