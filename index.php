<?php
require_once __DIR__ . '/includes/bootstrap.php';

// Home page: logged-in users go to the dashboard, everyone else to the login page.
redirect(current_user() ? 'dashboard.php' : 'login.php');
