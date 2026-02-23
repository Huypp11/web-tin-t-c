<?php
// news-detail.php - Chi tiết tin tức
require_once 'database.php';
require_once 'functions.php';

$db = getDB();
$slug = $_GET['slug'] ?? '';

if (!$slug) {
    redirect('index.php');
}

// Lấy tin tức
$stmt = $db->prepare("
    SELECT n.*, c.name as category_name, c.slug as category_slug, c.icon as category_icon, 
           u.full_name as author_name
    FROM news n
    JOIN categories c ON n.category_id = c.id
    JOIN users u ON n.author_id = u.id
    WHERE n.slug = ? AND n.status = 'published'
");
$stmt->execute([$slug]);
$news = $stmt->fetch();

if (!$news) {
    redirect('index.php');
}

// Tăng lượt xem
$db->prepare("UPDATE news SET views = views + 1 WHERE id = ?")->execute([$news['id']]);

// Lấy tin liên quan
$stmt_related = $db->prepare("
    SELECT n.*, c.name as category_name
    FROM news n
    JOIN categories c ON n.category_id = c.id
    WHERE n.category_id = ? AND n.id != ? AND n.status = 'published'
    ORDER BY n.published_at DESC
    LIMIT 3
");
$stmt_related->execute([$news['category_id'], $news['id']]);
$related_news = $stmt_related->fetchAll();

// Lấy danh mục
$categories = $db->query("SELECT * FROM categories ORDER BY display_order ASC")->fetchAll();

$current_user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($news['title']); ?> - Tin Tức 24h</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .article-header {
            margin-bottom: 30px;
        }
        
        .article-category {
            display: inline-block;
            padding: 8px 20px;
            background: var(--secondary-color);
            color: white;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 20px;
        }
        
        .article-title {
            font-family: var(--font-secondary);
            font-size: 42px;
            font-weight: 700;
            line-height: 1.2;
            margin-bottom: 20px;
            color: var(--primary-color);
        }
        
        .article-summary {
            font-size: 18px;
            line-height: 1.8;
            color: var(--text-light);
            margin-bottom: 25px;
            font-weight: 500;
        }
        
        .article-meta {
            display: flex;
            align-items: center;
            gap: 25px;
            padding: 20px 0;
            border-top: 1px solid var(--border-color);
            border-bottom: 1px solid var(--border-color);
            font-size: 14px;
            color: var(--text-light);
        }
        
        .article-image {
            width: 100%;
            max-height: 500px;
            object-fit: cover;
            border-radius: 15px;
            margin: 30px 0;
        }
        
        .article-content {
            font-size: 17px;
            line-height: 1.8;
            color: var(--text-dark);
        }
        
        .article-content p {
            margin-bottom: 20px;
        }
        
        .related-news {
            margin-top: 50px;
            padding-top: 50px;
            border-top: 2px solid var(--border-color);
        }
    </style>
</head>
<body>
    <!-- Header (giống index.php) -->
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
                        <input type="text" name="search" class="search-bar__input" placeholder="Tìm kiếm tin tức...">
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
                                    <a href="logout.php">🚪 Đăng xuất</a>
                                </div>
                            </div>
                        <?php else: ?>
                            <a href="login.php" class="btn btn-outline">Đăng nhập</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <nav class="nav">
            <div class="container">
                <ul class="nav__list">
                    <li class="nav__item">
                        <a href="index.php" class="nav__link">🏠 Trang chủ</a>
                    </li>
                    <?php foreach ($categories as $cat): ?>
                    <li class="nav__item">
                        <a href="index.php?category=<?php echo $cat['id']; ?>" class="nav__link">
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
            <div style="display: grid; grid-template-columns: 1fr 350px; gap: 40px;">
                <!-- Article -->
                <article>
                    <div class="article-header">
                        <a href="index.php?category=<?php echo $news['category_id']; ?>" class="article-category">
                            <?php echo $news['category_icon']; ?> <?php echo e($news['category_name']); ?>
                        </a>
                        
                        <h1 class="article-title"><?php echo e($news['title']); ?></h1>
                        
                        <p class="article-summary"><?php echo e($news['summary']); ?></p>
                        
                        <div class="article-meta">
                            <span>✍️ <strong><?php echo e($news['author_name']); ?></strong></span>
                            <span>📅 <?php echo formatDate($news['published_at']); ?></span>
                            <span>👁️ <?php echo formatViews($news['views']); ?> lượt xem</span>
                        </div>
                    </div>
                    
                    <img src="<?php echo e($news['image']); ?>" alt="<?php echo e($news['title']); ?>" class="article-image">
                    
                    <div class="article-content">
                        <?php 
                        $paragraphs = explode("\n", $news['content']);
                        foreach ($paragraphs as $paragraph):
                            if (trim($paragraph)):
                        ?>
                        <p><?php echo nl2br(e($paragraph)); ?></p>
                        <?php 
                            endif;
                        endforeach; 
                        ?>
                    </div>
                    
                    <!-- Related News -->
                    <?php if ($related_news): ?>
                    <div class="related-news">
                        <h2 style="font-family: var(--font-secondary); font-size: 28px; margin-bottom: 25px;">
                            📰 Tin liên quan
                        </h2>
                        <div class="news-grid" style="grid-template-columns: repeat(3, 1fr);">
                            <?php foreach ($related_news as $related): ?>
                            <article class="news-card">
                                <a href="news-detail.php?slug=<?php echo $related['slug']; ?>">
                                    <div class="news-card__image-wrapper">
                                        <img src="<?php echo e($related['image']); ?>" alt="<?php echo e($related['title']); ?>" class="news-card__image">
                                        <span class="news-card__category"><?php echo e($related['category_name']); ?></span>
                                    </div>
                                    <div class="news-card__content">
                                        <h3 class="news-card__title"><?php echo e($related['title']); ?></h3>
                                    </div>
                                </a>
                            </article>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </article>
                
                <!-- Sidebar -->
                <aside class="sidebar">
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

    <!-- Footer (giống index.php) -->
    <footer class="footer">
        <div class="container">
            <div class="footer__content">
                <div class="footer__section">
                    <h3>Tin Tức 24h</h3>
                    <p>Website tin tức hàng đầu Việt Nam</p>
                </div>
                <div class="footer__section">
                    <h3>Liên kết</h3>
                    <ul class="footer__links">
                        <li><a href="#">Giới thiệu</a></li>
                        <li><a href="#">Liên hệ</a></li>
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
