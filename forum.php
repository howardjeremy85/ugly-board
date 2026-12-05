<?php
/*
Filename: forum.php
Last Modified: 12/03/26

UglyBoard
Copyright (C) 2026 UglyBoard

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, either version 3 of the License, or
(at your option) any later version.
*/

require 'config.php';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) { http_response_code(404); exit('Forum not found.'); }
$q = $db->prepare('SELECT * FROM forums WHERE id = ?');
$q->execute([$id]);
$forum = $q->fetch();
if (!$forum) { http_response_code(404); exit('Forum not found.'); }

// split the topics into pages
$per_page = max(5, min(100, (int)setting('topics_per_page', '20')));
$q = $db->prepare('SELECT COUNT(*) FROM topics WHERE forum_id = ?');
$q->execute([$id]);
$count = (int)$q->fetchColumn();
$total_pages = max(1, (int)ceil($count / $per_page));
$page = min(page_number(), $total_pages);
$offset = ($page - 1) * $per_page;
$q = $db->prepare('SELECT t.*, (SELECT COUNT(*) FROM posts p WHERE p.topic_id = t.id) AS post_count, (SELECT MAX(created_at) FROM posts p WHERE p.topic_id = t.id) AS last_post FROM topics t WHERE forum_id = ? ORDER BY t.is_pinned DESC, COALESCE(last_post,t.created_at) DESC, t.id DESC LIMIT ? OFFSET ?');
$q->bindValue(1, $id, PDO::PARAM_INT);
$q->bindValue(2, $per_page, PDO::PARAM_INT);
$q->bindValue(3, $offset, PDO::PARAM_INT);
$q->execute();
$topics = $q->fetchAll();
$page_title = $forum['name'];
include 'header.php';
?>
<p><a href="index.php">Forum Index</a> &raquo; <?= h($forum['name']) ?></p>
<h2><?= h($forum['name']) ?></h2>
<p><?= h($forum['description']) ?></p>
<p><small><?= $count ?> topic(s) in this forum.</small></p>
<p><a class="new-topic-link"
   href="newtopic.php?forum=<?= (int)$forum['id'] ?>">
    Make a New Topic
</a></p>
<?php page_links('forum.php', $id, $page, $total_pages); ?>
<table class="forum-list">
<tr class="tablehead"><th align="left">Topic</th><th>Replies</th><th>Views</th><th>Started</th><th>Last Post</th></tr>
<?php foreach ($topics as $topic): ?>
<tr><td><a class="topic-title" href="topic.php?id=<?= (int)$topic['id'] ?>"><?php if ($topic['is_pinned']): ?><b>[Sticky]</b> <?php endif; ?><?= h($topic['title']) ?></a><?php if ($topic['is_locked']): ?> <small>[Locked]</small><?php endif; ?><br><small>by <?= h($topic['guest_name']) ?></small></td>
<td align="center"><?= max(0, (int)$topic['post_count'] - 1) ?></td><td align="center"><?= (int)$topic['views'] ?></td><td><?= h(display_date($topic['created_at'])) ?></td><td><?= h(display_date($topic['last_post'] ?? $topic['created_at'])) ?></td></tr>
<?php endforeach; ?>
<?php if (!$topics): ?><tr><td colspan="5">There aren't any topics here yet.</td></tr><?php endif; ?>
</table>
<?php page_links('forum.php', $id, $page, $total_pages); ?>
<p><a class="new-topic-link"
   href="newtopic.php?forum=<?= (int)$forum['id'] ?>">
    Make a New Topic
</a></p>
<?php include 'footer.php'; ?>
