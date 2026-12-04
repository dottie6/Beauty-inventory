<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (current_user()) {
    redirect('dashboard.php');
}

$errors = [];
$email  = '';

if (!isset($_SESSION['captcha_question'])) {
    new_captcha();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = input_string($_POST, 'email');
    $password = input_string($_POST, 'password', false);
    $captcha  = input_string($_POST, 'captcha');

    if (!check_csrf()) {
        $errors[] = 'Your form expired. Please try again.';
    }

    if (!preg_match('/^\d{1,3}$/', $captcha) || (int) $captcha !== ($_SESSION['captcha_answer'] ?? null)) {
        $errors[] = 'Incorrect answer to the security question. Please try again.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if ($password === '') {
        $errors[] = 'Please enter your password.';
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare('SELECT id, full_name, email, password FROM users WHERE email = ?');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                // Upgrade the stored hash if PHP's default algorithm has changed.
                if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
                    $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')
                        ->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
                }

                session_regenerate_id(true); // prevent session fixation

                $_SESSION['user_id']    = (int) $user['id'];
                $_SESSION['full_name']  = $user['full_name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                unset($_SESSION['captcha_answer'], $_SESSION['captcha_question']);

                set_flash('success', 'Welcome back, ' . $user['full_name'] . '!');
                redirect('dashboard.php');
            }

            // Same message whether the email or the password was wrong (no account enumeration).
            $errors[] = 'Incorrect email address or password.';
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $errors[] = 'Login could not be completed. Please try again.';
        }
    }

    // A failed attempt always gets a new security question.
    new_captcha();
}

render('login.twig', [
    'errors'           => $errors,
    'email'            => $email,
    'captcha_question' => $_SESSION['captcha_question'],
    'logged_out'       => isset($_GET['logged_out']),
]);
