<?php
require_once __DIR__ . '/auth.php';
require_login();
$page_title = $page_title ?? 'Crop Soil Planner';
$cur = basename($_SERVER['SCRIPT_NAME']);
$nav = [
    'dashboard.php'  => 'Dashboard',
    'fields.php'     => 'Fields',
    'history.php'    => 'Crop History',
    'fertilizer.php' => 'Fertilizer',
    'recommend.php'  => 'Rotation Planner',
    'crops.php'      => 'Crops',
    'seasons.php'    => 'Seasons',
    'rules.php'      => 'Rules',
    'reports.php'    => 'Reports',
];
if (has_role('admin')) $nav['users.php'] = 'Users';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?> | Crop Soil Planner</title>
    <link rel="stylesheet" href="app.css">
</head>
<body>
<header class="topbar">
    <div class="brand">&#127807; Crop Soil Planner</div>
    <nav>
        <?php foreach ($nav as $file => $label): ?>
            <a href="<?= $file ?>" class="<?= $cur === $file ? 'on' : '' ?>"><?= $label ?></a>
        <?php endforeach; ?>
    </nav>
    <div class="who"><a href="profile.php"><?= e($_SESSION['name']) ?></a> (<?= e($_SESSION['role']) ?>) &middot; <a href="logout.php">Logout</a></div>
</header>
<main>
<?php show_flash(); ?>
