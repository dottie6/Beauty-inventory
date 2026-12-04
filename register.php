<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (current_user()) {
    redirect('dashboard.php');
}

$errors    = [];
$full_name = '';
$email     = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name        = input_string($_POST, 'full_name');
    $email            = input_string($_POST, 'email');
    $password         = input_string($_POST, 'password', false);
    $confirm_password = input_string($_POST, 'confirm_password', false);

    if (!check_csrf()) {
        $errors[] = 'Your form expired. Please try again.';
    }

    if ($full_name === '' || mb_strlen($full_name) > 150) {
        $errors[] = 'Please enter your full name (up to 150 characters).';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
        $errors[] = 'Please enter a valid email address.';
    }

    if (mb_strlen($password) < 12) {
        $errors[] = 'Your password must be at least 12 characters long.';
    }

    if ($password !== $confirm_password) {
        $errors[] = 'The two passwords do not match.';
    }

    if (!$errors) {
        try {
            $check = $pdo->prepare('SELECT id FROM users WHERE email = ?');
            $check->execute([$email]);

            if ($check->fetch()) {
                $errors[] = 'An account with this email address already exists.';
            } else {
                $stmt = $pdo->prepare('INSERT INTO users (full_name, email, password) VALUES (?, ?, ?)');
                $stmt->execute([$full_name, $email, password_hash($password, PASSWORD_DEFAULT)]);

                set_flash('success', 'Your account has been created. You can now log in.');
                redirect('login.php');
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $errors[] = 'Registration could not be completed. Please try again.';
        }
    }
}

render('register.twig', [
    'errors'    => $errors,
    'full_name' => $full_name,
    'email'     => $email,
]);
