<?php
// admin/dashboard.php - Trang quản trị
require_once 'database.php';
require_once 'functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

$db = getDB();
$current_user = getCurrentUser();

// Lấy thống kê
$total_news = $db->query("SELECT COUNT(*) FROM news")->fetchColumn();
$total_users = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
$total_categories = $db->query("SELECT COUNT(*) FROM categories")->fetchColumn();
$total_comments = $db->query("SELECT COUNT(*) FROM comments")->fetchColumn();
$total_views = $db->query("SELECT SUM(views) FROM news")->fetchColumn();

// Tin tức mới nhất
$stmt_recent = $db->query("
    SELECT n.*, c.name as category_name, u.full_name as author_name
    FROM news n
    JOIN categories c ON n.category_id = c.id
    JOIN users u ON n.author_id = u.id
    ORDER BY n.created_at DESC
    LIMIT 5
");
$recent_news = $stmt_recent->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Quản trị</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <div class="admin-layout">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>
        
        <!-- Main Content -->
        <div class="admin-main">
            <!-- Header -->
            <div class="admin-header">
                <h1 class="admin-header__title">📊 Dashboard</h1>
                <div class="admin-header__actions">
                    <span>Xin chào, <strong><?php echo e($current_user['full_name']); ?></strong></span>
                </div>
            </div>
            
            <!-- Content -->
            <div class="admin-content">
                <?php
                $flash = getFlash();
                if ($flash):
                ?>
                <div class="alert alert-<?php echo $flash['type']; ?>">
                    <?php echo e($flash['message']); ?>
                </div>
                <?php endif; ?>
                
                <!-- Stats Cards -->
                <div class="dashboard-stats">
                    <div class="stat-card">
                        <div class="stat-card__header">
                            <div>
                                <div class="stat-card__value"><?php echo number_format($total_news); ?></div>
                                <div class="stat-card__label">Tổng tin tức</div>
                            </div>
                            <div class="stat-card__icon">📰</div>
                        </div>
                        <div class="stat-card__trend up">
                            ↑ 12% so với tháng trước
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-card__header">
                            <div>
                                <div class="stat-card__value"><?php echo number_format($total_views); ?></div>
                                <div class="stat-card__label">Lượt xem</div>
                            </div>
                            <div class="stat-card__icon">👁️</div>
                        </div>
                        <div class="stat-card__trend up">
                            ↑ 28% so với tháng trước
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-card__header">
                            <div>
                                <div class="stat-card__value"><?php echo number_format($total_users); ?></div>
                                <div class="stat-card__label">Người dùng</div>
                            </div>
                            <div class="stat-card__icon">👥</div>
                        </div>
                        <div class="stat-card__trend up">
                            ↑ 8% so với tháng trước
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-card__header">
                            <div>
                                <div class="stat-card__value"><?php echo number_format($total_categories); ?></div>
                                <div class="stat-card__label">Danh mục</div>
                            </div>
                            <div class="stat-card__icon">📂</div>
                        </div>
                        <div class="stat-card__trend">
                            Ổn định
                        </div>
                    </div>
                </div>
                
                <!-- Recent News -->
                <div class="data-table-wrapper">
                    <div class="data-table-header">
                        <h2 class="data-table-header__title">Tin tức mới nhất</h2>
                        <div class="data-table-header__actions">
                            <a href="news-create.php" class="btn btn-primary btn-sm">
                                ➕ Thêm tin mới
                            </a>
                        </div>
                    </div>
                    
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Tiêu đề</th>
                                <th>Danh mục</th>
                                <th>Tác giả</th>
                                <th>Lượt xem</th>
                                <th>Trạng thái</th>
                                <th>Ngày tạo</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_news as $news): ?>
                            <tr>
                                <td>
                                    <strong><?php echo e(truncate($news['title'], 60)); ?></strong>
                                </td>
                                <td><?php echo e($news['category_name']); ?></td>
                                <td><?php echo e($news['author_name']); ?></td>
                                <td><?php echo formatViews($news['views']); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $news['status'] === 'published' ? 'success' : 'warning'; ?>">
                                        <?php echo $news['status'] === 'published' ? 'Đã xuất bản' : 'Nháp'; ?>
                                    </span>
                                </td>
                                <td><?php echo formatDate($news['created_at']); ?></td>
                                <td>
                                    <div class="table-actions">
                                        <a href="../news-detail.php?slug=<?php echo $news['slug']; ?>" 
                                           class="btn btn-info btn-sm" target="_blank">👁️</a>
                                        <a href="news-edit.php?id=<?php echo $news['id']; ?>" 
                                           class="btn btn-warning btn-sm">✏️</a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
