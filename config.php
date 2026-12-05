<?php
/*
Filename: config.php
Last Modified: 12/03/26

UglyBoard
Copyright (C) 2026 UglyBoard

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, either version 3 of the License, or
(at your option) any later version.
*/

// Basic setup
session_start();

$dbfile = __DIR__ . '/data/forum.sqlite';
if (!file_exists($dbfile)) {
    if (basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'install.php') {
        header('Location: install.php');
        exit;
    }
} else {
    try {
        $db = new PDO('sqlite:' . $dbfile);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $db->exec('PRAGMA foreign_keys = ON');
    } catch (PDOException $e) {
        http_response_code(500);
        exit('Database connection problem.');
    }
}

// Show text safely
function h($text) {
    return htmlspecialchars((string)$text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function setting($name, $default = '') {
    global $db;
    $q = $db->prepare('SELECT value FROM settings WHERE name = ?');
    $q->execute([$name]);
    $value = $q->fetchColumn();
    return $value === false ? $default : $value;
}

function display_date($value) {
    try {
        $zone = new DateTimeZone(setting('timezone', 'UTC'));
        $date = new DateTimeImmutable((string)$value, new DateTimeZone('UTC'));
        return $date->setTimezone($zone)->format(setting('date_format', 'M j, Y') . ' ' . setting('time_format', 'g:i A'));
    } catch (Exception $e) {
        return (string)$value;
    }
}

function token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function check_token() {
    if (!isset($_POST['csrf']) || !hash_equals(token(), (string)$_POST['csrf'])) {
        http_response_code(403);
        exit('Invalid form token. Please go back and try again.');
    }
}

function is_admin() {
    return !empty($_SESSION['admin_id']);
}

// A few page number helpers
function page_number() {
    $page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
    return $page && $page > 0 ? min($page, 100000) : 1;
}

function page_links($file, $id, $current, $total) {
    if ($total < 2) return;
    echo '<p class="pages">Pages: ';
    $start = max(1, $current - 3);
    $end = min($total, $current + 3);
    if ($start > 1) echo '... ';
    for ($i = $start; $i <= $end; $i++) {
        if ($i > $start) echo ' ';
        if ($i === $current) echo '<b>[' . $i . ']</b>';
        else echo '<a href="' . h($file) . '?id=' . (int)$id . '&amp;page=' . $i . '">' . $i . '</a>';
    }
    if ($end < $total) echo ' ...';
    echo '</p>';
}

// Small helpers for posting
function posting_text($value, $max) {
    $value = trim((string)$value);
    return $value !== '' && strlen($value) <= $max && !preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $value);
}
function posting_allowed() {
    // Just a small delay between posts to cut down on accidental doubles
    return time() - (int)($_SESSION['last_post_time'] ?? 0) >= 8;
}
