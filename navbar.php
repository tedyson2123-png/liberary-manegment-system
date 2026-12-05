<?php
$user        = currentUser();
$currentPage = basename($_SERVER['PHP_SELF']);
$isAdminArea = strpos($_SERVER['PHP_SELF'], '/admin/') !== false;

// Count pending borrow requests for admin badge
$pendingRequests = 0;
if ($isAdminArea) {
    try {
        $db = getDB();
        $pendingRequests = (int)$db->query("SELECT COUNT(*) FROM borrow_requests WHERE status='pending'")->fetchColumn();
    } catch (Exception $e) { $pendingRequests = 0; }
}

// User dashboard stats for top navbar (non-admin users)
$userNavStats = ['pending_requests' => 0];
if (!$isAdminArea) {
    try {
        $db  = getDB();
        $uid = $user['id'];
        $st  = $db->prepare(
            "SELECT COUNT(*) FROM borrow_requests WHERE requested_by = ? AND status = 'pending'");
        $st->execute([$uid]);
        $userNavStats['pending_requests'] = (int)$st->fetchColumn();
    } catch (Exception $e) { /* silently ignore */ }
}
?>
<?php if ($isAdminArea): ?>
<!-- ══════════════════════════════════════════════
     ADMIN — vertical sidebar (unchanged)
════════════════════════════════════════════════ -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon"><i class="bi bi-book-half"></i></div>
        <div class="brand-text">
            <span class="brand-name">LibraryMS</span>
            <span class="brand-sub">Admin Panel</span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section-label">Admin Menu</div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>"
                   href="<?= BASE_URL ?>/admin/dashboard.php">
                    <i class="bi bi-speedometer2"></i><span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $currentPage === 'borrow_requests.php' ? 'active' : '' ?>"
                   href="<?= BASE_URL ?>/admin/borrow_requests.php">
                    <i class="bi bi-inbox"></i>
                    <span>Borrow Requests</span>
                    <?php if ($pendingRequests > 0): ?>
                        <span class="badge bg-danger ms-auto"><?= $pendingRequests ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $currentPage === 'users.php' ? 'active' : '' ?>"
                   href="<?= BASE_URL ?>/admin/users.php">
                    <i class="bi bi-people-fill"></i><span>Manage Users</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $currentPage === 'books.php' ? 'active' : '' ?>"
                   href="<?= BASE_URL ?>/admin/books.php">
                    <i class="bi bi-journals"></i><span>Manage Books</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $currentPage === 'reports.php' ? 'active' : '' ?>"
                   href="<?= BASE_URL ?>/admin/reports.php">
                    <i class="bi bi-bar-chart-line"></i><span>Reports</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $currentPage === 'settings.php' ? 'active' : '' ?>"
                   href="<?= BASE_URL ?>/admin/settings.php">
                    <i class="bi bi-gear-fill"></i><span>Settings</span>
                </a>
            </li>
        </ul>
    </nav>

    <div class="sidebar-footer">
        <div class="user-avatar"><?= strtoupper(substr($user['name'], 0, 1)) ?></div>
        <div class="user-details">
            <span class="user-name"><?= htmlspecialchars($user['name']) ?></span>
            <span class="user-role badge"><?= ucfirst($user['role']) ?></span>
        </div>
        <a href="<?= BASE_URL ?>/logout.php" class="btn-logout" title="Logout">
            <i class="bi bi-box-arrow-right"></i>
        </a>
    </div>
</div>

<!-- Admin main content wrapper -->
<div class="main-content" id="mainContent">
    <nav class="top-navbar">
        <button class="sidebar-toggle" id="sidebarToggle"><i class="bi bi-list"></i></button>
        <div class="navbar-actions ms-auto">
            <?php if ($pendingRequests > 0): ?>
                <a href="<?= BASE_URL ?>/admin/borrow_requests.php"
                   class="btn btn-sm btn-danger me-2">
                    <i class="bi bi-inbox me-1"></i><?= $pendingRequests ?> Pending
                </a>
            <?php endif; ?>
        </div>
    </nav>

<?php else: ?>
<!-- ══════════════════════════════════════════════
     USER — horizontal top navbar
════════════════════════════════════════════════ -->
<nav class="user-topnav" id="userTopnav">
    <!-- Brand -->
    <a class="user-topnav-brand" href="<?= BASE_URL ?>/user/books.php">
        <div class="brand-icon-sm"><i class="bi bi-book-half"></i></div>
        <span>LibraryMS</span>
    </a>

    <!-- Hamburger (mobile) -->
    <button class="user-topnav-toggler" id="userNavToggler" aria-label="Toggle menu">
        <i class="bi bi-list"></i>
    </button>

    <!-- Nav links -->
    <div class="user-topnav-links" id="userNavLinks">
        <div class="ms-auto"></div>

        <!-- Available Books with categories dropdown -->
        <div class="user-topnav-dropdown">
            <button class="user-topnav-link user-topnav-dropbtn
                <?= $currentPage === 'available_books.php' ? 'active' : '' ?>">
                <i class="bi bi-book-half"></i> Available Books
                <i class="bi bi-chevron-down ms-1" style="font-size:.7rem;"></i>
            </button>
            <div class="user-topnav-dropmenu">
                <a class="user-topnav-dropitem <?= ($currentPage === 'available_books.php' && empty($_GET['category'])) ? 'active' : '' ?>"
                   href="<?= BASE_URL ?>/user/available_books.php">
                    <i class="bi bi-grid-3x3-gap me-2"></i>All Categories
                </a>
                <hr style="margin:4px 0;border-color:#e2e8f0;">
                <?php
                $navCatIcons = [
                    'Fiction'        => 'bi-book',
                    'Non-Fiction'    => 'bi-journal-text',
                    'Science'        => 'bi-flask',
                    'Technology'     => 'bi-cpu',
                    'History'        => 'bi-hourglass',
                    'Biography'      => 'bi-person-lines-fill',
                    'Self-Help'      => 'bi-lightbulb',
                    'Children'       => 'bi-stars',
                    'Reference'      => 'bi-bookmark-star',
                    'Arts'           => 'bi-palette',
                    'Academic Books' => 'bi-mortarboard',
                ];
                try {
                    $navDb   = getDB();
                    $navCats = $navDb->query(
                        "SELECT name FROM categories ORDER BY name ASC"
                    )->fetchAll(PDO::FETCH_COLUMN);
                } catch (Exception $e) { $navCats = []; }
                foreach ($navCats as $cat):
                    $isActive = ($currentPage === 'available_books.php' && ($_GET['category'] ?? '') === $cat);
                ?>
                <a class="user-topnav-dropitem <?= $isActive ? 'active' : '' ?>"
                   href="<?= BASE_URL ?>/user/available_books.php?category=<?= urlencode($cat) ?>">
                    <i class="<?= $navCatIcons[$cat] ?? 'bi-tag' ?> me-2"></i><?= htmlspecialchars($cat) ?>
                </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- My Account items as direct links -->
        <a class="user-topnav-link <?= $currentPage === 'my_requests.php' ? 'active' : '' ?>"
           href="<?= BASE_URL ?>/user/my_requests.php">
            <i class="bi bi-clock-history"></i> My Requests
        </a>
        <a class="user-topnav-link <?= $currentPage === 'my_books.php' ? 'active' : '' ?>"
           href="<?= BASE_URL ?>/user/my_books.php">
            <i class="bi bi-bookmark-check"></i> Issue / Return
        </a>
        <?php if (isAdmin()): ?>
        <a class="user-topnav-link" href="<?= BASE_URL ?>/admin/dashboard.php">
            <i class="bi bi-shield-check"></i> Admin Panel
        </a>
        <?php endif; ?>
        <a class="user-topnav-link text-danger" href="<?= BASE_URL ?>/logout.php">
            <i class="bi bi-box-arrow-right"></i> Logout
        </a>

        <!-- Avatar icon — far right -->
        <div class="user-topnav-dropdown" style="margin-left:8px;">
            <button class="user-topnav-link user-topnav-dropbtn p-1"
                    style="background:none;border:none;cursor:pointer;"
                    title="<?= htmlspecialchars($user['name']) ?>">
                <div style="width:34px;height:34px;background:var(--accent);border-radius:50%;
                            display:flex;align-items:center;justify-content:center;
                            font-size:.9rem;font-weight:700;color:#fff;flex-shrink:0;">
                    <?= strtoupper(substr($user['name'], 0, 1)) ?>
                </div>
            </button>
            <div class="user-topnav-dropmenu" style="right:0;left:auto;min-width:200px;">
                <div style="padding:10px 16px 8px;border-bottom:1px solid #e2e8f0;">
                    <div style="font-weight:700;font-size:.85rem;color:#002060;"><?= htmlspecialchars($user['name']) ?></div>
                    <div style="font-size:.75rem;color:#5a6a7a;"><?= htmlspecialchars($user['email']) ?></div>
                </div>
                <a class="user-topnav-dropitem <?= $currentPage === 'profile.php' ? 'active' : '' ?>"
                   href="<?= BASE_URL ?>/user/profile.php">
                    <i class="bi bi-person me-2"></i>My Profile
                </a>
                <hr style="margin:4px 0;border-color:#e2e8f0;">
                <a class="user-topnav-dropitem text-danger" href="<?= BASE_URL ?>/logout.php">
                    <i class="bi bi-box-arrow-right me-2"></i>Logout
                </a>
            </div>
        </div>
    </div>
</nav>

<!-- User main content wrapper (no left margin) -->
<div class="user-main-content">
<?php endif; ?>

    <div class="content-wrapper">
        <?php if ($s = getFlash('success')): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($s) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if ($e = getFlash('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-circle me-2"></i><?= htmlspecialchars($e) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if ($i = getFlash('info')): ?>
            <div class="alert alert-info alert-dismissible fade show">
                <i class="bi bi-info-circle me-2"></i><?= htmlspecialchars($i) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
