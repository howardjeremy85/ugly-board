<?php
/*
Filename: reply.php
Last Modified: 12/03/26

UglyBoard
Copyright (C) 2026 UglyBoard

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, either version 3 of the License, or
(at your option) any later version.
*/

require 'config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Use the reply form in a topic.'); }
check_token();
$id = filter_var($_POST['topic_id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) { http_response_code(404); exit('Topic not found.'); }
// Check the lock when saving, not just when showing the form
$q = $db->prepare('SELECT id, is_locked FROM topics WHERE id = ?');
$q->execute([$id]);
$topic = $q->fetch();
if (!$topic) { http_response_code(404); exit('Topic not found.'); }
if ($topic['is_locked']) { http_response_code(403); exit('This topic is locked.'); }
$name = trim((string)($_POST['guest_name'] ?? ''));
$message = trim((string)($_POST['body'] ?? ''));
if (!empty($_POST['website'])) { http_response_code(400); exit('Could not submit reply.'); }
if (!posting_text($name, 40) || !posting_text($message, 12000)) { http_response_code(400); exit('Enter your name and message. One of the fields might be too long.'); }
if (!posting_allowed()) { http_response_code(429); exit('Please wait a few seconds before posting again.'); }
try {
    // The transaction keeps lock checks and the new post together
    $db->exec('BEGIN IMMEDIATE TRANSACTION');
    $q = $db->prepare('SELECT is_locked FROM topics WHERE id = ?');
    $q->execute([$id]);
    $locked = $q->fetchColumn();
    if ($locked === false || (int)$locked !== 0) {
        $db->rollBack();
        http_response_code(403);
        exit('This topic is not available for replies.');
    }
    $q = $db->prepare('INSERT INTO posts(topic_id,guest_name,body,created_at) VALUES (?,?,?,?)');
    $q->execute([$id, $name, $message, gmdate('Y-m-d H:i:s')]);
    $db->commit();
    $_SESSION['last_post_time'] = time();
    // Start at the last page, according to board settings
    $q = $db->prepare('SELECT COUNT(*) FROM posts WHERE topic_id = ?');
    $q->execute([$id]);
    $page = max(1, (int)ceil((int)$q->fetchColumn() / max(5, min(100, (int)setting('posts_per_page', '15')))));
    header('Location: topic.php?id=' . $id . '&page=' . $page, true, 303);
    exit;
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    http_response_code(500);
    exit('Could not save your reply.');
}
