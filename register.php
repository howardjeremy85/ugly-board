<?php
/*
Filename: register.php
Last Modified: 12/04/26

UglyBoard
Copyright (C) 2026 UglyBoard

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, either version 3 of the License, or
(at your option) any later version.
*/

require 'config.php';
	$error = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    check_token();

    $name = trim((string)($_POST['username'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm_pass = (string)($_POST['confirm_password'] ?? '');

    if (strlen($name) < 3 || strlen($name) > 40) {
        $error = 'Your username must be between 3 and 40 characters.';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
        $error = 'Please enter a valid email address.';

    } elseif (strlen($password) < 12) {
        $error = 'Please choose a password of at least 12 characters.';

    } elseif ($password !== $confirm_pass) {
        $error = 'Your passwords do not match. Passwords are case-sensitive.';

    } elseif (!empty($_POST['website'])) {
        $error = 'Could not complete registration.';

    } else {
        // Validation passed!
		$q = $db->prepare('SELECT id FROM users WHERE username = ?');
		$q->execute([$name]);

		$existing_user = $q->fetch();
    }
}

$page_title = 'Registration';
include 'header.php';
?>
<p><a href="index.php">Forum Index</a> &raquo; Register</p>

<?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>

<h2>Register an Account</h2>

<p>
    Welcome to UglyBoard! Fill out the form below
    to create your member account.
</p>

<form method="post" action="register.php" class="register-form">

    <input type="hidden"
           name="csrf"
           value="<?= h(token()) ?>">

    <table class="posting-form">
        <colgroup>
            <col style="width: 28%;">
            <col style="width: 72%;">
        </colgroup>

        <tr>
            <th colspan="2">Member Registration</th>
        </tr>

        <tr>
            <td class="form-label">
                <label for="username">Username</label>
            </td>
            <td>
                <input type="text"
                       id="username"
                       name="username"
                       maxlength="40"
                       autocomplete="username"
                       required>
                <div class="form-hint">
                    Choose a username to use around the forum.
                </div>
            </td>
        </tr>

        <tr>
            <td class="form-label">
                <label for="email">Email Address</label>
            </td>
            <td>
                <input type="email"
                       id="email"
                       name="email"
                       maxlength="254"
                       autocomplete="email"
                       required>
                <div class="form-hint">
                    Enter a valid email address.
                </div>
            </td>
        </tr>

        <tr>
            <td class="form-label">
                <label for="password">Password</label>
            </td>
            <td>
                <input type="password"
                       id="password"
                       name="password"
                       minlength="12"
                       autocomplete="new-password"
                       required>
                <div class="form-hint">
                    Use at least 12 characters.
                </div>
            </td>
        </tr>

        <tr>
            <td class="form-label">
                <label for="confirm_password">
                    Confirm Password
                </label>
            </td>
            <td>
                <input type="password"
                       id="confirm_password"
                       name="confirm_password"
                       minlength="12"
                       autocomplete="new-password"
                       required>
                <div class="form-hint">
                    Enter your password again.
                </div>
            </td>
        </tr>

        <tr>
            <td colspan="2" class="form-buttons">
                <button type="submit">Register</button>
            </td>
        </tr>
    </table>

    <!-- Optional anti-bot honeypot -->
    <div class="bot-field" aria-hidden="true">
        <label>
            Leave this empty:
            <input name="website"
                   tabindex="-1"
                   autocomplete="off">
        </label>
    </div>

</form>

<p>
    <small>
        Already registered?
        <a href="login.php">Log in here</a>.
    </small>
</p>
