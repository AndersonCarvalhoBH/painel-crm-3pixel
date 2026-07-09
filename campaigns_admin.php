<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/permissions.php';

// Check if user is logged in
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Check permissions
if (!userHasPermission('emails')) {
    header('Location: admin.php');
    exit;
}

// Page settings
$pageTitle = 'E-mails e Campanhas';
$activeMenu = 'emails';

include __DIR__ . '/partials/admin_layout_start.php';
?>

<!-- E-mails Section -->
<?php include __DIR__ . '/section_emails_new.php'; ?>

<?php include __DIR__ . '/partials/admin_layout_end.php'; ?>
