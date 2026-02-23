<aside class="admin-sidebar">
    <div class="admin-sidebar__header">
        <a href="../index.php" class="admin-sidebar__logo">
            📰 Tin Tức 24h
        </a>
    </div>
    
    <nav class="admin-sidebar__nav">
        <div class="admin-nav__section">
            <div class="admin-nav__title">QUẢN LÝ</div>
            <ul class="admin-nav__list">
                <li class="admin-nav__item">
                    <a href="dashboard.php" class="admin-nav__link <?php echo basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : ''; ?>">
                        <span class="admin-nav__icon">📊</span>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li class="admin-nav__item">
                    <a href="news-list.php" class="admin-nav__link <?php echo strpos($_SERVER['PHP_SELF'], 'news-') !== false ? 'active' : ''; ?>">
                        <span class="admin-nav__icon">📰</span>
                        <span>Quản lý tin tức</span>
                    </a>
                </li>
                <li class="admin-nav__item">
                    <a href="categories.php" class="admin-nav__link <?php echo basename($_SERVER['PHP_SELF']) === 'categories.php' ? 'active' : ''; ?>">
                        <span class="admin-nav__icon">📂</span>
                        <span>Danh mục</span>
                    </a>
                </li>
                <li class="admin-nav__item">
                    <a href="users.php" class="admin-nav__link <?php echo basename($_SERVER['PHP_SELF']) === 'users.php' ? 'active' : ''; ?>">
                        <span class="admin-nav__icon">👥</span>
                        <span>Người dùng</span>
                    </a>
                </li>
            </ul>
        </div>
        
        <div class="admin-nav__section">
            <div class="admin-nav__title">KHÁC</div>
            <ul class="admin-nav__list">
                <li class="admin-nav__item">
                    <a href="../index.php" class="admin-nav__link">
                        <span class="admin-nav__icon">🏠</span>
                        <span>Về trang chủ</span>
                    </a>
                </li>
                <li class="admin-nav__item">
                    <a href="../logout.php" class="admin-nav__link">
                        <span class="admin-nav__icon">🚪</span>
                        <span>Đăng xuất</span>
                    </a>
                </li>
            </ul>
        </div>
    </nav>
</aside>
