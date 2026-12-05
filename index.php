<?php
require_once __DIR__ . '/config/session.php';

// If already logged in, redirect to appropriate area
if (isLoggedIn()) {
    if (isAdmin()) {
        header('Location: ' . BASE_URL . '/admin/dashboard.php');
    } else {
        header('Location: ' . BASE_URL . '/user/dashboard.php');
    }
    exit;
}

// Fetch live stats for the homepage
require_once __DIR__ . '/config/database.php';
try {
    $db         = getDB();
    $totalBooks = (int)$db->query("SELECT COUNT(*) FROM books")->fetchColumn();
    $availBooks = (int)$db->query("SELECT COUNT(*) FROM books WHERE available_copies > 0")->fetchColumn();
    $totalUsers = (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $totalCats  = (int)$db->query("SELECT COUNT(DISTINCT category) FROM books")->fetchColumn();
} catch (Exception $e) {
    $totalBooks = $availBooks = $totalUsers = $totalCats = 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LibraryMS — Online Library System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Segoe+UI:wght@300;400;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
    <style>
        /* ── Homepage-only styles ── */
        body { font-family: 'Segoe UI', 'Inter', system-ui, sans-serif; }

        /* Top utility bar */
        .home-topbar {
            background: #002060;
            color: rgba(255,255,255,.75);
            font-size: .78rem;
            padding: 6px 0;
            border-bottom: 2px solid #c8960c;
        }
        .home-topbar a { color: rgba(255,255,255,.75); text-decoration: none; }
        .home-topbar a:hover { color: #c8960c; }

        /* Main navbar */
        .home-navbar {
            background: #003580;
            padding: 0;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 2px 8px rgba(0,32,96,.4);
            border-bottom: 3px solid #c8960c;
        }
        .home-navbar .navbar-brand {
            color: #fff;
            font-weight: 700;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 0;
        }
        .home-navbar .navbar-brand:hover { color: #c8960c; }
        .home-navbar .brand-logo {
            width: 44px; height: 44px;
            background: #c8960c;
            border-radius: 4px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.3rem; color: #fff;
        }
        .home-navbar .nav-link {
            color: rgba(255,255,255,.85) !important;
            font-size: .88rem;
            font-weight: 500;
            padding: 18px 14px !important;
            border-bottom: 3px solid transparent;
            transition: all .2s;
        }
        .home-navbar .nav-link:hover,
        .home-navbar .nav-link.active {
            color: #c8960c !important;
            border-bottom-color: #c8960c;
        }
        .home-navbar .dropdown-menu {
            border: none;
            border-top: 3px solid #c8960c;
            border-radius: 0 0 6px 6px;
            box-shadow: 0 8px 24px rgba(0,32,96,.15);
            min-width: 200px;
        }
        .home-navbar .dropdown-item {
            font-size: .85rem;
            padding: 9px 18px;
            color: #1a2535;
        }
        .home-navbar .dropdown-item:hover {
            background: #dce8f7;
            color: #003580;
        }
        .home-navbar .btn-login {
            background: #c8960c;
            color: #fff;
            border: none;
            border-radius: 4px;
            padding: 8px 20px;
            font-size: .85rem;
            font-weight: 600;
            text-decoration: none;
            transition: all .2s;
        }
        .home-navbar .btn-login:hover { background: #a87a0a; color: #fff; }

        /* Hero */
        .hero {
            background: linear-gradient(135deg, #002060 0%, #003580 60%, #1a6fa8 100%);
            color: #fff;
            padding: 80px 0 60px;
            position: relative;
            overflow: hidden;
        }
        .hero::before {
            content: '';
            position: absolute;
            top: -60px; right: -60px;
            width: 400px; height: 400px;
            background: rgba(200,150,12,.12);
            border-radius: 50%;
        }
        .hero::after {
            content: '';
            position: absolute;
            bottom: -80px; left: -40px;
            width: 300px; height: 300px;
            background: rgba(255,255,255,.04);
            border-radius: 50%;
        }
        .hero-badge {
            display: inline-block;
            background: rgba(200,150,12,.2);
            border: 1px solid #c8960c;
            color: #c8960c;
            font-size: .75rem;
            font-weight: 600;
            padding: 4px 14px;
            border-radius: 20px;
            letter-spacing: .06em;
            text-transform: uppercase;
            margin-bottom: 16px;
        }
        .hero h1 {
            font-size: 2.6rem;
            font-weight: 700;
            line-height: 1.2;
            margin-bottom: 16px;
        }
        .hero h1 span { color: #c8960c; }
        .hero p {
            font-size: 1.05rem;
            color: rgba(255,255,255,.8);
            max-width: 520px;
            margin-bottom: 32px;
        }
        .hero-btns { display: flex; gap: 12px; flex-wrap: wrap; }
        .btn-hero-primary {
            background: #c8960c;
            color: #fff;
            border: none;
            border-radius: 4px;
            padding: 12px 28px;
            font-weight: 600;
            font-size: .95rem;
            text-decoration: none;
            transition: all .2s;
        }
        .btn-hero-primary:hover { background: #a87a0a; color: #fff; }
        .btn-hero-outline {
            background: transparent;
            color: #fff;
            border: 2px solid rgba(255,255,255,.5);
            border-radius: 4px;
            padding: 12px 28px;
            font-weight: 600;
            font-size: .95rem;
            text-decoration: none;
            transition: all .2s;
        }
        .btn-hero-outline:hover { border-color: #c8960c; color: #c8960c; }
        .hero-image-box {
            background: rgba(255,255,255,.08);
            border: 1px solid rgba(255,255,255,.15);
            border-radius: 8px;
            padding: 32px;
            text-align: center;
            backdrop-filter: blur(4px);
        }
        .hero-image-box i { font-size: 6rem; color: #c8960c; opacity: .9; }

        /* Stats bar */
        .stats-bar {
            background: #fff;
            border-bottom: 3px solid #c8960c;
            box-shadow: 0 2px 8px rgba(0,32,96,.08);
        }
        .stat-item {
            padding: 24px 20px;
            text-align: center;
            border-right: 1px solid #d0dae6;
        }
        .stat-item:last-child { border-right: none; }
        .stat-num {
            font-size: 2rem;
            font-weight: 700;
            color: #003580;
            line-height: 1;
        }
        .stat-lbl {
            font-size: .78rem;
            color: #5a6a7a;
            text-transform: uppercase;
            letter-spacing: .06em;
            margin-top: 4px;
        }

        /* Section titles */
        .section-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: #002060;
            margin-bottom: 6px;
        }
        .section-underline {
            width: 48px; height: 3px;
            background: #c8960c;
            margin-bottom: 32px;
        }

        /* Feature cards */
        .feature-card {
            background: #fff;
            border: 1px solid #d0dae6;
            border-top: 4px solid #003580;
            border-radius: 6px;
            padding: 28px 24px;
            height: 100%;
            transition: all .2s;
            box-shadow: 0 1px 4px rgba(0,32,96,.06);
        }
        .feature-card:hover {
            box-shadow: 0 6px 20px rgba(0,32,96,.12);
            transform: translateY(-3px);
            border-top-color: #c8960c;
        }
        .feature-icon {
            width: 52px; height: 52px;
            background: #dce8f7;
            border-radius: 6px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.4rem;
            color: #003580;
            margin-bottom: 16px;
        }
        .feature-card h5 {
            font-size: .95rem;
            font-weight: 700;
            color: #002060;
            margin-bottom: 8px;
        }
        .feature-card p {
            font-size: .83rem;
            color: #5a6a7a;
            margin: 0;
            line-height: 1.6;
        }

        /* Quick access */
        .quick-card {
            background: #003580;
            color: #fff;
            border-radius: 6px;
            padding: 24px;
            text-align: center;
            text-decoration: none;
            display: block;
            transition: all .2s;
            border-bottom: 4px solid #c8960c;
        }
        .quick-card:hover {
            background: #002060;
            color: #c8960c;
            transform: translateY(-2px);
        }
        .quick-card i { font-size: 2rem; margin-bottom: 10px; display: block; }
        .quick-card span { font-size: .88rem; font-weight: 600; }

        /* Announcement strip */
        .announce-strip {
            background: #fef3cd;
            border-left: 4px solid #c8960c;
            border-radius: 0 6px 6px 0;
            padding: 12px 18px;
            font-size: .85rem;
            color: #5a3e00;
            margin-bottom: 12px;
        }
        .announce-strip i { color: #c8960c; }

        /* Footer */
        .home-footer {
            background: #002060;
            color: rgba(255,255,255,.75);
            padding: 48px 0 0;
            border-top: 4px solid #c8960c;
        }
        .home-footer h6 {
            color: #c8960c;
            font-size: .78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .08em;
            margin-bottom: 16px;
        }
        .home-footer a {
            color: rgba(255,255,255,.65);
            text-decoration: none;
            font-size: .83rem;
            display: block;
            margin-bottom: 6px;
            transition: color .2s;
        }
        .home-footer a:hover { color: #c8960c; }
        .home-footer p { font-size: .83rem; line-height: 1.7; }
        .footer-bottom {
            background: #001540;
            margin-top: 40px;
            padding: 14px 0;
            font-size: .78rem;
            color: rgba(255,255,255,.45);
            text-align: center;
        }
    </style>
</head>
<body style="background:#f0f4f8;">

<!-- ── Top Utility Bar ── -->
<div class="home-topbar">
    <div class="container d-flex justify-content-between align-items-center">
        <div class="d-flex gap-3">
            <span><i class="bi bi-envelope me-1"></i>library@libraryms.edu</span>
            <span class="d-none d-md-inline"><i class="bi bi-telephone me-1"></i>+251 000 000 000</span>
        </div>
        <div class="d-flex gap-3">
            <a href="<?= BASE_URL ?>/login.php"><i class="bi bi-person me-1"></i>Login</a>
            <a href="<?= BASE_URL ?>/register.php"><i class="bi bi-person-plus me-1"></i>Register</a>
        </div>
    </div>
</div>

<!-- ── Main Navbar ── -->
<nav class="home-navbar navbar navbar-expand-lg">
    <div class="container">
        <a class="navbar-brand" href="<?= BASE_URL ?>/">
            <div class="brand-logo"><i class="bi bi-book-half"></i></div>
            <div>
                <div style="font-size:.95rem;font-weight:700;line-height:1.1;">LibraryMS</div>
                <div style="font-size:.65rem;color:#c8960c;letter-spacing:.06em;text-transform:uppercase;">Online Library System</div>
            </div>
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#homeNav"
                style="color:#fff;">
            <i class="bi bi-list fs-4"></i>
        </button>
        <div class="collapse navbar-collapse" id="homeNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link active" href="<?= BASE_URL ?>/">Home</a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Catalog</a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="<?= BASE_URL ?>/login.php"><i class="bi bi-journals me-2 text-primary"></i>Browse Books</a></li>
                        <li><a class="dropdown-item" href="<?= BASE_URL ?>/login.php"><i class="bi bi-book-half me-2 text-success"></i>Available Books</a></li>
                        <li><a class="dropdown-item" href="<?= BASE_URL ?>/login.php"><i class="bi bi-book me-2 text-info"></i>Read Online</a></li>
                    </ul>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Services</a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="<?= BASE_URL ?>/login.php"><i class="bi bi-send me-2 text-primary"></i>Request a Book</a></li>
                        <li><a class="dropdown-item" href="<?= BASE_URL ?>/login.php"><i class="bi bi-clock-history me-2 text-warning"></i>My Borrow Requests</a></li>
                        <li><a class="dropdown-item" href="<?= BASE_URL ?>/login.php"><i class="bi bi-bookmark-check me-2 text-success"></i>Issue / Return</a></li>
                    </ul>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= BASE_URL ?>/login.php">My Account</a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- ── Hero Section ── -->
<section class="hero">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <div class="hero-badge"><i class="bi bi-globe me-1"></i>Online Library System</div>
                <h1>Welcome to the <span>Digital Library</span> Portal</h1>
                <p>Access thousands of books, request borrowing, read online, and manage your library account — all in one place.</p>
            </div>
            <div class="col-lg-5 d-none d-lg-block">
                <div class="hero-image-box">
                    <i class="bi bi-book-half"></i>
                    <div style="color:rgba(255,255,255,.7);font-size:.9rem;margin-top:12px;">
                        Browse · Borrow · Read Online
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ── Stats Bar ── -->
<div class="stats-bar">
    <div class="container">
        <div class="row g-0">
            <div class="col-6 col-md-3">
                <div class="stat-item">
                    <div class="stat-num"><?= number_format($totalBooks) ?>+</div>
                    <div class="stat-lbl">Total Books</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-item">
                    <div class="stat-num"><?= number_format($availBooks) ?>+</div>
                    <div class="stat-lbl">Available Now</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-item">
                    <div class="stat-num"><?= number_format($totalCats) ?>+</div>
                    <div class="stat-lbl">Categories</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-item">
                    <div class="stat-num">24/7</div>
                    <div class="stat-lbl">Online Access</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ── Features Section ── -->
<section class="py-5">
    <div class="container">
        <div class="section-title">Library Services</div>
        <div class="section-underline"></div>
        <div class="row g-4">
            <div class="col-sm-6 col-lg-3">
                <div class="feature-card">
                    <div class="feature-icon"><i class="bi bi-journals"></i></div>
                    <h5>Browse Catalog</h5>
                    <p>Explore our full collection of books organized by category, author, and subject area.</p>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="feature-card">
                    <div class="feature-icon"><i class="bi bi-send"></i></div>
                    <h5>Borrow Request</h5>
                    <p>Submit borrow requests online and get notified when your book is ready for pickup.</p>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="feature-card">
                    <div class="feature-icon"><i class="bi bi-book"></i></div>
                    <h5>Read Online</h5>
                    <p>Access digital copies of books directly in your browser — no download required.</p>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="feature-card">
                    <div class="feature-icon"><i class="bi bi-person-check"></i></div>
                    <h5>My Account</h5>
                    <p>Track your borrowed books, pending requests, and manage your library profile.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ── Quick Access ── -->
<section class="py-4" style="background:#f0f4f8;">
    <div class="container">
        <div class="section-title">Quick Access</div>
        <div class="section-underline"></div>
        <div class="row g-3">
            <div class="col-6 col-md-3">
                <a href="<?= BASE_URL ?>/login.php" class="quick-card">
                    <i class="bi bi-journals"></i>
                    <span>Browse Books</span>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="<?= BASE_URL ?>/login.php" class="quick-card">
                    <i class="bi bi-book-half"></i>
                    <span>Available Books</span>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="<?= BASE_URL ?>/login.php" class="quick-card">
                    <i class="bi bi-send"></i>
                    <span>Request a Book</span>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="<?= BASE_URL ?>/login.php" class="quick-card">
                    <i class="bi bi-book"></i>
                    <span>Read Online</span>
                </a>
            </div>
        </div>
    </div>
</section>

<!-- ── Announcements ── -->
<section class="py-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="section-title">Announcements</div>
                <div class="section-underline"></div>
                <div class="announce-strip">
                    <i class="bi bi-megaphone-fill me-2"></i>
                    <strong>New books added!</strong> The catalog has been updated with new titles across all categories.
                </div>
                <div class="announce-strip">
                    <i class="bi bi-info-circle-fill me-2"></i>
                    <strong>Online reading available.</strong> Selected books now have digital copies available for online reading.
                </div>
                <div class="announce-strip">
                    <i class="bi bi-clock-fill me-2"></i>
                    <strong>Borrow period.</strong> Standard borrow period is 14 days. Renewals can be requested online.
                </div>
            </div>
            <div class="col-lg-5">
                <div class="section-title">How It Works</div>
                <div class="section-underline"></div>
                <div class="d-flex flex-column gap-3">
                    <?php foreach ([
                        ['bi-person-plus','Register','Create your free library account to get started.'],
                        ['bi-search','Search','Browse or search the catalog to find your book.'],
                        ['bi-send','Request','Submit a borrow request with one click.'],
                        ['bi-bookmark-check','Collect','Pick up your book or read it online.'],
                    ] as [$icon, $title, $desc]): ?>
                    <div class="d-flex gap-3 align-items-start">
                        <div style="width:38px;height:38px;background:#003580;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                            <i class="bi <?= $icon ?>" style="color:#c8960c;font-size:1rem;"></i>
                        </div>
                        <div>
                            <div style="font-weight:700;font-size:.88rem;color:#002060;"><?= $title ?></div>
                            <div style="font-size:.8rem;color:#5a6a7a;"><?= $desc ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ── Footer ── -->
<footer class="home-footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div style="width:38px;height:38px;background:#c8960c;border-radius:4px;display:flex;align-items:center;justify-content:center;">
                        <i class="bi bi-book-half text-white"></i>
                    </div>
                    <div>
                        <div style="color:#fff;font-weight:700;font-size:.95rem;">LibraryMS</div>
                        <div style="color:#c8960c;font-size:.65rem;text-transform:uppercase;letter-spacing:.06em;">Online Library System</div>
                    </div>
                </div>
                <p>A modern digital library management system providing seamless access to books, borrowing services, and online reading.</p>
            </div>
            <div class="col-sm-6 col-lg-2">
                <h6>Catalog</h6>
                <a href="<?= BASE_URL ?>/login.php">Browse Books</a>
                <a href="<?= BASE_URL ?>/login.php">Available Books</a>
                <a href="<?= BASE_URL ?>/login.php">Read Online</a>
            </div>
            <div class="col-sm-6 col-lg-2">
                <h6>Services</h6>
                <a href="<?= BASE_URL ?>/login.php">Borrow Request</a>
                <a href="<?= BASE_URL ?>/login.php">My Books</a>
                <a href="<?= BASE_URL ?>/login.php">My Profile</a>
            </div>
            <div class="col-sm-6 col-lg-2">
                <h6>Account</h6>
                <a href="<?= BASE_URL ?>/login.php">Login</a>
                <a href="<?= BASE_URL ?>/register.php">Register</a>
                <a href="<?= BASE_URL ?>/forgot_password.php">Forgot Password</a>
            </div>
            <div class="col-sm-6 col-lg-2">
                <h6>Contact</h6>
                <a href="#"><i class="bi bi-envelope me-1"></i>library@libraryms.edu</a>
                <a href="#"><i class="bi bi-telephone me-1"></i>+251 000 000 000</a>
                <a href="#"><i class="bi bi-geo-alt me-1"></i>Main Campus</a>
            </div>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="container">
            &copy; <?= date('Y') ?> LibraryMS — Online Library System. All rights reserved.
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
