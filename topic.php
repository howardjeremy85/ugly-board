<?php
/*
Filename: topic.php
Last Modified: 12/03/26

UglyBoard
Copyright (C) 2026 UglyBoard

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, either version 3 of the License, or
(at your option) any later version.
*/

require 'config.php';
require 'functions.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) { http_response_code(404); exit('Topic not found.'); }
$q = $db->prepare('SELECT t.*, f.name AS forum_name FROM topics t JOIN forums f ON f.id = t.forum_id WHERE t.id = ?');
$q->execute([$id]);
$topic = $q->fetch();
if (!$topic) { http_response_code(404); exit('Topic not found.'); }

$per_page = max(5, min(100, (int)setting('posts_per_page', '15')));
$q = $db->prepare('SELECT COUNT(*) FROM posts WHERE topic_id = ?');
$q->execute([$id]);
$count = (int)$q->fetchColumn();
$total_pages = max(1, (int)ceil($count / $per_page));
$page = min(page_number(), $total_pages);
$offset = ($page - 1) * $per_page;
$q = $db->prepare('SELECT * FROM posts WHERE topic_id = ? ORDER BY created_at, id LIMIT ? OFFSET ?');
$q->bindValue(1, $id, PDO::PARAM_INT);
$q->bindValue(2, $per_page, PDO::PARAM_INT);
$q->bindValue(3, $offset, PDO::PARAM_INT);
$q->execute();
$posts = $q->fetchAll();

// Previous and next topic in the same forum
$q = $db->prepare('SELECT id, title FROM topics WHERE forum_id = ? AND id < ? ORDER BY id DESC LIMIT 1');
$q->execute([$topic['forum_id'], $id]);
$previous = $q->fetch();
$q = $db->prepare('SELECT id, title FROM topics WHERE forum_id = ? AND id > ? ORDER BY id ASC LIMIT 1');
$q->execute([$topic['forum_id'], $id]);
$next = $q->fetch();

// Update topic views
$q = $db->prepare('UPDATE topics SET views = views +1 WHERE id = ? ');
$q->execute([$id]);

$page_title = $topic['title'];
include 'header.php';
?>
<p><a href="index.php">Forum Index</a> &raquo; <a href="forum.php?id=<?= (int)$topic['forum_id'] ?>"><?= h($topic['forum_name']) ?></a> &raquo; <?= h($topic['title']) ?></p>
<h2><?= h($topic['title']) ?></h2>
<?php if ($topic['is_pinned']): ?><p><b>This topic is sticky.</b></p><?php endif; ?>
<?php if ($topic['is_locked']): ?><p><b>This topic is locked. No more replies.</b></p><?php endif; ?>
<p><small><?= $count ?> post(s). Page <?= $page ?> of <?= $total_pages ?>.</small></p>
<?php page_links('topic.php', $id, $page, $total_pages); ?>
<?php foreach ($posts as $post): ?>
<table border="1" width="100%" cellspacing="0" cellpadding="7" class="posttable">
<tr class="tablehead">
    <td width="25%">
        <b><?= h($post['guest_name']) ?></b>
    </td>
    <td>
        <?= h(display_date($post['created_at'])) ?>
    </td>
</tr>
<tr><td colspan="2" class="message"><?= nl2br(makeLinksClickable($post['body'], 40)) ?></td></tr>
</table>
<?php endforeach; ?>
<?php page_links('topic.php', $id, $page, $total_pages); ?>
<p class="topic-nav">
<?php if ($previous): ?>&laquo; <a href="topic.php?id=<?= (int)$previous['id'] ?>">Previous: <?= h($previous['title']) ?></a><?php endif; ?>
<?php if ($previous && $next): ?> | <?php endif; ?>
<?php if ($next): ?><a href="topic.php?id=<?= (int)$next['id'] ?>">Next: <?= h($next['title']) ?></a> &raquo;<?php endif; ?>
</p>
<?php if (!$topic['is_locked']): ?>
<h3>Post a Reply</h3>
<p><small>You can reply as a guest. Member accounts will be added later.</small></p>
<form method="post" action="reply.php" class="post-reply-form">
<input type="hidden" name="csrf" value="<?= h(token()) ?>">
<input type="hidden" name="topic_id" value="<?= $id ?>">
<p>Your Name:<br><input name="guest_name" maxlength="40" required></p>
<p>Message:<br><textarea name="body" rows="8" cols="65" maxlength="12000" required></textarea></p>
<div class="bot-field" aria-hidden="true"><label>Leave this empty: <input name="website" tabindex="-1" autocomplete="off"></label></div>
<p><button type="submit">Post Reply</button></p>
</form>
<?php endif; ?>
<?php if (is_admin()): ?><p><a href="admin.php#topic-tools">Manage this topic in the Admin CP</a></p><?php endif; ?>
<?php include 'footer.php'; ?>
