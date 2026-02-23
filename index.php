<?php
// index.php - Trang chủ website tin tức
require_once 'database.php';
require_once 'functions.php';

$db = getDB();

// Lấy tham số trang
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : null;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Lấy tin tức nổi bật
$stmt_featured = $db->query("
    SELECT n.*, c.name as category_name, c.slug as category_slug, u.full_name as author_name
    FROM news n
    JOIN categories c ON n.category_id = c.id
    JOIN users u ON n.author_id = u.id
    WHERE n.is_featured = 1 AND n.status = 'published'
    ORDER BY n.published_at DESC
    LIMIT 4
");
$featured_news = $stmt_featured->fetchAll();
// Lấy tổng số tin tức
$count_query = "SELECT COUNT(*) FROM news n WHERE n.status = 'published'";
$params = [];

if ($category_id) {
    $count_query .= " AND n.category_id = ?";
    $params[] = $category_id;
}
if ($search) {
    $count_query .= " AND (n.title LIKE ? OR n.summary LIKE ? OR n.content LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

$stmt_count = $db->prepare($count_query);
$stmt_count->execute($params);
$total_news = $stmt_count->fetchColumn();

// Phân trang
$per_page = 9;
$pagination = paginate($total_news, $per_page, $page);

// Lấy danh sách tin tức
$news_query = "
    SELECT n.*, c.name as category_name, c.slug as category_slug, c.icon as category_icon, u.full_name as author_name
    FROM news n
    JOIN categories c ON n.category_id = c.id
    JOIN users u ON n.author_id = u.id
    WHERE n.status = 'published'
";

$params2 = [];

if ($category_id) {
    $news_query .= " AND n.category_id = ?";
    $params2[] = $category_id;
}
if ($search) {
    $news_query .= " AND (n.title LIKE ? OR n.summary LIKE ? OR n.content LIKE ?)";
    $params2[] = $search_term;
    $params2[] = $search_term;
    $params2[] = $search_term;
}

$news_query .= " ORDER BY n.published_at DESC LIMIT ? OFFSET ?";
$params2[] = $per_page;
$params2[] = $pagination['offset'];

$stmt_news = $db->prepare($news_query);
$stmt_news->execute($params2);
$news_list = $stmt_news->fetchAll();

// Lấy danh sách danh mục
$stmt_categories = $db->query("SELECT * FROM categories ORDER BY display_order ASC");
$categories = $stmt_categories->fetchAll();

// Lấy tin tức được xem nhiều nhất
$stmt_trending = $db->query("
    SELECT n.*, c.name as category_name
    FROM news n
    JOIN categories c ON n.category_id = c.id
    WHERE n.status = 'published'
    ORDER BY n.views DESC
    LIMIT 5
");
$trending_news = $stmt_trending->fetchAll();

$current_user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tin Tức 24h - Cập nhật tin tức nhanh nhất</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header__top">
            <div class="container">
                <div class="header__top-content">
                    <div class="header__date">
                        <span>📅</span>
                        <span><?php echo date('l, d/m/Y'); ?></span>
                    </div>
                    <div class="header__social">
                        <a href="#" title="Facebook">📘</a>
                        <a href="#" title="Twitter">🐦</a>
                        <a href="#" title="Instagram">📷</a>
                        <a href="#" title="Youtube">📺</a>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="header__main">
            <div class="container">
                <div class="header__content">
                    <a href="index.php" class="logo">
                        <div class="logo__icon">📰</div>
                        <span>Tin Tức 24h</span>
                    </a>
                    
                    <form class="search-bar" method="GET" action="index.php">
                        <input type="text" name="search" class="search-bar__input" 
                               placeholder="Tìm kiếm tin tức..." 
                               value="<?php echo e($search); ?>">
                        <button type="submit" class="search-bar__btn">🔍</button>
                    </form>
                    
                    <div class="header__actions">
                        <?php if ($current_user): ?>
                            <div class="user-menu">
                                <div class="user-menu__avatar">
                                    <?php echo strtoupper(substr($current_user['full_name'], 0, 1)); ?>
                                </div>
                                <span class="user-menu__name"><?php echo e($current_user['full_name']); ?></span>
                                <div class="user-menu__dropdown">
                                    <?php if ($current_user['role'] === 'admin'): ?>
                                        <a href="admin/dashboard.php">⚙️ Quản trị</a>
                                    <?php endif; ?>
                                    <a href="profile.php">👤 Tài khoản</a>
                                    <a href="logout.php">🚪 Đăng xuất</a>
                                </div>
                            </div>
                        <?php else: ?>
                            <a href="login.php" class="btn btn-outline">Đăng nhập</a>
                            <a href="register.php" class="btn btn-primary">Đăng ký</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <nav class="nav">
            <div class="container">
                <ul class="nav__list">
                    <li class="nav__item">
                        <a href="index.php" class="nav__link <?php echo !$category_id ? 'active' : ''; ?>">
                            🏠 Trang chủ
                        </a>
                    </li>
                    <?php foreach ($categories as $cat): ?>
                    <li class="nav__item">
                        <a href="index.php?category=<?php echo $cat['id']; ?>" 
                           class="nav__link <?php echo $category_id == $cat['id'] ? 'active' : ''; ?>">
                            <?php echo $cat['icon']; ?> <?php echo e($cat['name']); ?>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </nav>
    </header>

    <!-- Main Content -->
    <main class="main">
        <div class="container">
            <?php
            $flash = getFlash();
            if ($flash):
            ?>
            <div class="alert alert-<?php echo $flash['type']; ?>">
                <?php echo e($flash['message']); ?>
            </div>
            <?php endif; ?>
            
            <?php if ($search): ?>
                <div style="margin-bottom: 30px;">
                    <h2>Kết quả tìm kiếm cho: "<?php echo e($search); ?>"</h2>
                    <p style="color: var(--text-light);">Tìm thấy <?php echo $total_news; ?> kết quả</p>
                </div>
            <?php endif; ?>
            
            <?php if (!$category_id && !$search && $featured_news): ?>
            <!-- Featured News -->
            <section class="featured-section">
                <div class="featured-news">
                    <?php if (isset($featured_news[0])): ?>
                    <a href="news-detail.php?slug=<?php echo $featured_news[0]['slug']; ?>" class="featured-main">
                        <img src="<?php echo e($featured_news[0]['image']); ?>" 
                             alt="<?php echo e($featured_news[0]['title']); ?>" 
                             class="featured-main__image">
                        <div class="featured-main__content">
                            <span class="featured-main__category">
                                <?php echo e($featured_news[0]['category_name']); ?>
                            </span>
                            <h2 class="featured-main__title">
                                <?php echo e($featured_news[0]['title']); ?>
                            </h2>
                            <div class="featured-main__meta">
                                <span>✍️ <?php echo e($featured_news[0]['author_name']); ?></span>
                                <span>📅 <?php echo timeAgo($featured_news[0]['published_at']); ?></span>
                                <span>👁️ <?php echo formatViews($featured_news[0]['views']); ?></span>
                            </div>
                        </div>
                    </a>
                    <?php endif; ?>
                    
                    <div class="featured-sidebar">
                        <?php for ($i = 1; $i < 4 && isset($featured_news[$i]); $i++): ?>
                        <a href="news-detail.php?slug=<?php echo $featured_news[$i]['slug']; ?>" 
                           class="featured-card">
                            <img src="<?php echo e($featured_news[$i]['image']); ?>" 
                                 alt="<?php echo e($featured_news[$i]['title']); ?>" 
                                 class="featured-card__image">
                            <div class="featured-card__content">
                                <div class="featured-card__category">
                                    <?php echo e($featured_news[$i]['category_name']); ?>
                                </div>
                                <h3 class="featured-card__title">
                                    <?php echo e($featured_news[$i]['title']); ?>
                                </h3>
                            </div>
                        </a>
                        <?php endfor; ?>
                    </div>
                </div>
            </section>
            <?php endif; ?>
            
            <!-- News Grid -->
            <div style="display: grid; grid-template-columns: 1fr 350px; gap: 40px;">
                <div>
                    <section class="news-section">
                        <div class="section-header">
                            <h2 class="section-header__title">
                                <span class="section-header__icon">📰</span>
                                <?php 
                                if ($category_id) {
                                    $current_cat = array_filter($categories, function($c) use ($category_id) {
                                        return $c['id'] == $category_id;
                                    });
                                    echo e(reset($current_cat)['name']);
                                } else {
                                    echo 'Tin tức mới nhất';
                                }
                                ?>
                            </h2>
                        </div>
                        
                        <?php if ($news_list): ?>
                        <div class="news-grid">
                            <?php foreach ($news_list as $news): ?>
                            <article class="news-card">
                                <a href="news-detail.php?slug=<?php echo $news['slug']; ?>">
                                    <div class="news-card__image-wrapper">
                                        <img src="<?php echo e($news['image']); ?>" 
                                             alt="<?php echo e($news['title']); ?>" 
                                             class="news-card__image">
                                        <span class="news-card__category">
                                            <?php echo $news['category_icon']; ?> <?php echo e($news['category_name']); ?>
                                        </span>
                                    </div>
                                    <div class="news-card__content">
                                        <h3 class="news-card__title">
                                            <?php echo e($news['title']); ?>
                                        </h3>
                                        <p class="news-card__summary">
                                            <?php echo e($news['summary']); ?>
                                        </p>
                                        <div class="news-card__meta">
                                            <span class="news-card__date">
                                                📅 <?php echo timeAgo($news['published_at']); ?>
                                            </span>
                                            <span class="news-card__views">
                                                👁️ <?php echo formatViews($news['views']); ?>
                                            </span>
                                        </div>
                                    </div>
                                </a>
                            </article>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- Pagination -->
                        <?php if ($pagination['total_pages'] > 1): ?>
                        <div class="pagination">
                            <?php if ($page > 1): ?>
                                <a href="?page=<?php echo $page - 1; ?><?php echo $category_id ? '&category='.$category_id : ''; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?>">
                                    ← Trước
                                </a>
                            <?php endif; ?>
                            
                            <?php for ($i = max(1, $page - 2); $i <= min($pagination['total_pages'], $page + 2); $i++): ?>
                                <?php if ($i == $page): ?>
                                    <span class="active"><?php echo $i; ?></span>
                                <?php else: ?>
                                    <a href="?page=<?php echo $i; ?><?php echo $category_id ? '&category='.$category_id : ''; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                <?php endif; ?>
                            <?php endfor; ?>
                            
                            <?php if ($page < $pagination['total_pages']): ?>
                                <a href="?page=<?php echo $page + 1; ?><?php echo $category_id ? '&category='.$category_id : ''; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?>">
                                    Sau →
                                </a>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                        
                        <?php else: ?>
                        <div class="empty-state">
                            <div class="empty-state__icon">📭</div>
                            <h3 class="empty-state__title">Không tìm thấy tin tức</h3>
                            <p class="empty-state__text">
                                <?php echo $search ? 'Không có kết quả phù hợp với từ khóa tìm kiếm.' : 'Chưa có tin tức nào trong danh mục này.'; ?>
                            </p>
                        </div>
                        <?php endif; ?>
                    </section>
                </div>
                
                <!-- Sidebar -->
                <aside class="sidebar">
                    <!-- Trending News -->
                    <div class="widget">
                        <h3 class="widget__title">🔥 Tin nổi bật</h3>
                        <?php foreach ($trending_news as $index => $trending): ?>
                        <a href="news-detail.php?slug=<?php echo $trending['slug']; ?>" class="trending-item">
                            <div class="trending-item__number"><?php echo $index + 1; ?></div>
                            <div class="trending-item__content">
                                <h4><?php echo e(truncate($trending['title'], 100)); ?></h4>
                                <div class="trending-item__meta">
                                    <?php echo e($trending['category_name']); ?> • 
                                    <?php echo formatViews($trending['views']); ?> lượt xem
                                </div>
                            </div>
                        </a>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Categories -->
                    <div class="widget">
                        <h3 class="widget__title">📂 Danh mục</h3>
                        <div>
                            <?php foreach ($categories as $cat): ?>
                            <a href="index.php?category=<?php echo $cat['id']; ?>" class="category-tag">
                                <?php echo $cat['icon']; ?> <?php echo e($cat['name']); ?>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer__content">
                <div class="footer__section">
                    <h3>Tin Tức 24h</h3>
                    <p>Website tin tức hàng đầu Việt Nam, cập nhật tin tức nhanh và chính xác nhất về mọi lĩnh vực: thời sự, kinh tế, giải trí, thể thao, công nghệ...</p>
                </div>
                <div class="footer__section">
                    <h3>Liên kết</h3>
                    <ul class="footer__links">
                        <li><a href="#">Giới thiệu</a></li>
                        <li><a href="#">Liên hệ</a></li>
                        <li><a href="#">Quảng cáo</a></li>
                        <li><a href="#">Điều khoản</a></li>
                    </ul>
                </div>
                <div class="footer__section">
                    <h3>Danh mục</h3>
                    <ul class="footer__links">
                        <?php foreach (array_slice($categories, 0, 5) as $cat): ?>
                        <li><a href="index.php?category=<?php echo $cat['id']; ?>">
                            <?php echo e($cat['name']); ?>
                        </a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <div class="footer__section">
                    <h3>Liên hệ</h3>
                    <ul class="footer__links">
                        <li>📧 contact@tintuc24h.vn</li>
                        <li>📞 1900-xxxx</li>
                        <li>📍 Hà Nội, Việt Nam</li>
                    </ul>
                </div>
            </div>
            <div class="footer__bottom">
                <p>&copy; <?php echo date('Y'); ?> Tin Tức 24h. All rights reserved.</p>
            </div>
        </div>
    </footer>
</body>
</html>