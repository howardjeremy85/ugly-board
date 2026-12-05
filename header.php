<?php
/*
Filename: header.php
Last Modified: 12/04/26

UglyBoard
Copyright (C) 2026 UglyBoard

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, either version 3 of the License, or
(at your option) any later version.
*/

// header for all the pages
$board_name = setting('board_name', 'UglyBoard Forums');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($page_title ?? $board_name) ?> - <?= h($board_name) ?></title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<div class="page">
<h1><?= h($board_name) ?></h1>
<p><?= h(setting('board_description', 'My PHP Message Board')) ?></p>
<p class="links"><a href="index.php">Forum Home</a> | <a href="rules.php">Forum Rules</a> | <a href="register.php">Register</a> | <a href="admin.php">Admin</a></p>
<hr>
