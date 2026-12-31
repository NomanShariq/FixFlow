<?php
require_once __DIR__ . '/config/app.php';
if (is_post() && csrf_valid(post_str('csrf_token'))) {
    logout_user();
    session_start();
    flash('success', 'You have been signed out safely.');
    redirect('login.php');
}
flash('warning', 'Use the sign-out button in your account menu to end your session.');
redirect(is_logged_in() ? dashboard_url() : 'login.php');
