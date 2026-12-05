<?php
/*
Filename: index.php
Last Modified: 12/03/26

UglyBoard
Copyright (C) 2026 UglyBoard

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, either version 3 of the License, or
(at your option) any later version.
*/

require 'config.php';
$page_title = 'Forum Index';
$forums = $db->query('SELECT * FROM forums ORDER BY position, id')->fetchAll();
include 'header.php';
?>
<h2>Forum Index</h2>
<table class="forum-list">
<tr class="tablehead"><th align="left">Forum</th><th>Topics</th><th>Posts</th><th>Last Post</th></tr>
<?php foreach ($forums as $forum): ?>
<?php
// get some numbers for the forum list
$q = $db->prepare('SELECT COUNT(*) FROM topics WHERE forum_id = ?');
$q->execute([$forum['id']]);
$topics = $q->fetchColumn();
$q = $db->prepare('SELECT COUNT(*) FROM posts p JOIN topics t ON p.topic_id = t.id WHERE t.forum_id = ?');
$q->execute([$forum['id']]);
$posts = $q->fetchColumn();
$q = $db->prepare('SELECT p.created_at, p.guest_name, t.id AS topic_id, t.title FROM posts p JOIN topics t ON p.topic_id = t.id WHERE t.forum_id = ? ORDER BY p.created_at DESC, p.id DESC LIMIT 1');
$q->execute([$forum['id']]);
$last = $q->fetch();
?>
<tr>
<td>
    <a class="forum-title"
       href="forum.php?id=<?= (int)$forum['id'] ?>">
        <?= h($forum['name']) ?>
    </a>

    <div class="forum-description">
        <?= h($forum['description']) ?>
    </div>
</td>
<td class="number"><?= (int)$topics ?></td>
<td class="number"><?= (int)$posts ?></td>
<td><?php if ($last): ?><small><a href="topic.php?id=<?= (int)$last['topic_id'] ?>"><?= h($last['title']) ?></a><br>by <?= h($last['guest_name']) ?><br><?= h(display_date($last['created_at'])) ?></small><?php else: ?><small>No posts yet</small><?php endif; ?></td>
</tr>
<?php endforeach; ?>
</table>
<p><small>UglyBoard is still in its early Alpha stage.</small></p>
<?php include 'footer.php'; ?>
