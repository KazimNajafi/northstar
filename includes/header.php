<?php
declare(strict_types=1);

$pageTitle = $pageTitle ?? 'Northstar Guest House | Skardu';
$pageDescription = $pageDescription ?? 'Northstar Guest House in Skardu, Gilgit-Baltistan. Experience serene mountain hospitality, comfortable rooms, and effortless booking.';
$currentPage = $currentPage ?? basename($_SERVER['PHP_SELF'] ?? 'index.php');
$signedIn = is_logged_in();
$adminUser = is_admin();

$navItems = [
    ['label' => 'Home', 'href' => 'index.php', 'match' => ['index.php']],
    ['label' => 'Rooms', 'href' => 'rooms.php', 'match' => ['rooms.php', 'room.php']],
    ['label' => 'Gallery', 'href' => 'gallery.php', 'match' => ['gallery.php']],
    ['label' => 'About', 'href' => 'about.php', 'match' => ['about.php']],
    ['label' => 'Contact', 'href' => 'contact.php', 'match' => ['contact.php']],
    ['label' => 'FAQ', 'href' => 'faq.php', 'match' => ['faq.php']],
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#213448">
    <meta name="description" content="<?= e($pageDescription) ?>">
    <title><?= e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;500;600;700;800&family=Playfair+Display:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/app.js" defer></script>
</head>
<body class="gs-body">
    <header id="site-navbar" class="gs-navbar-wrap">
        <div class="gs-navbar-pill">
            <div class="gs-navbar-inner">
                <a href="index.php" class="gs-brand">
                    <span class="gs-brand-title">Northstar Guest House</span>
                </a>

                <nav class="gs-nav-desktop" aria-label="Main navigation">
                    <?php foreach ($navItems as $item): ?>
                        <?php $isActive = in_array($currentPage, $item['match'], true); ?>
                        <a href="<?= e($item['href']) ?>" class="gs-nav-link <?= $isActive ? 'is-active' : '' ?>">
                            <?= e($item['label']) ?>
                        </a>
                    <?php endforeach; ?>

                    <?php if ($signedIn): ?>
                        <a href="home.php" class="gs-nav-link <?= $currentPage === 'home.php' ? 'is-active' : '' ?>">
                            My Bookings
                        </a>
                        <a href="my-payments.php" class="gs-nav-link <?= $currentPage === 'my-payments.php' ? 'is-active' : '' ?>">
                            <?= $adminUser ? 'All Payments' : 'Payments' ?>
                        </a>
                    <?php endif; ?>

                    <?php if ($adminUser): ?>
                        <a href="admin.php" class="gs-nav-link gs-nav-admin <?= $currentPage === 'admin.php' ? 'is-active' : '' ?>">
                            Admin
                        </a>
                    <?php endif; ?>
                </nav>

                <div class="gs-nav-actions">
                    <div class="gs-nav-desktop-btns">
                        <?php if ($signedIn): ?>
                            <form method="post" action="logout.php" class="inline-form">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <button type="submit" class="gs-btn-logout">Logout</button>
                            </form>
                        <?php else: ?>
                            <a href="login.php" class="gs-btn-login">Login</a>
                        <?php endif; ?>
                        <a href="<?= $signedIn ? 'rooms.php' : 'login.php?next=' . rawurlencode('rooms.php') ?>" class="gs-btn-book">
                            Book Now
                        </a>
                    </div>

                    <button type="button" id="mobile-menu-toggle" class="gs-mobile-toggle" aria-label="Toggle menu" aria-expanded="false">
                        <span class="gs-hamburger">
                            <span></span>
                            <span></span>
                            <span></span>
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </header>

    <div id="mobile-menu-overlay" class="gs-mobile-overlay" aria-hidden="true">
        <nav class="gs-mobile-nav" aria-label="Mobile navigation">
            <?php foreach ($navItems as $item): ?>
                <a href="<?= e($item['href']) ?>" class="gs-mobile-link"><?= e($item['label']) ?></a>
            <?php endforeach; ?>
            <?php if ($signedIn): ?>
                <a href="home.php" class="gs-mobile-link">My Bookings</a>
                <a href="my-payments.php" class="gs-mobile-link"><?= $adminUser ? 'All Payments' : 'Payments' ?></a>
            <?php endif; ?>
            <?php if ($adminUser): ?>
                <a href="admin.php" class="gs-mobile-link gs-mobile-admin">Admin Dashboard</a>
            <?php endif; ?>
        </nav>
        <div class="gs-mobile-divider"></div>
        <div class="gs-mobile-actions">
            <?php if ($signedIn): ?>
                <form method="post" action="logout.php">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <button type="submit" class="gs-mobile-logout">Logout</button>
                </form>
            <?php else: ?>
                <a href="login.php" class="gs-mobile-login">Login</a>
            <?php endif; ?>
            <a href="<?= $signedIn ? 'rooms.php' : 'login.php' ?>" class="gs-mobile-book">Book Now</a>
        </div>
    </div>

    <main class="gs-main">
