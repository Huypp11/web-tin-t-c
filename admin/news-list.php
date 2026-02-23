<?php
require_once 'database.php';
require_once 'functions.php';

if (!isLoggedIn() || !isAdmin()) {
    header("Location: /newswebsite/login.php");
    exit();
}

$db = getDB();

// Xử lý xóa
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $db->prepare("DELETE FROM news WHERE id = ?")->execute([$id]);
    setFlash('success', 'Xóa tin tức thành công!');
    header("Location: news-list.php");
    exit();
}

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 15;

$where = "WHERE 1=1";
$params = [];

if ($search) {
    $where .= " AND (n.title LIKE ? OR n.summary LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$total = $db->prepare("SELECT COUNT(*) FROM news n $where");
$total->execute($params);
$total = $total->fetchColumn();

$pagination = paginate($total, $per_page, $page);

$params[] = $per_page;
$params[] = $pagination['offset'];

$stmt = $db->prepare("
    SELECT n.*, c.name as category_name, u.full_name as author_name
    FROM news n
    JOIN categories c ON n.category_id = c.id
    JOIN users u ON n.author_id = u.id
    $where
    ORDER BY n.created_at DESC
    LIMIT ? OFFSET ?
");
$stmt->execute($params);
$news_list = $stmt->fetchAll();

$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý tin tức - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
<div class="admin-layout">
    <?php include 'includes/sidebar.php'; ?>

    <div class="admin-main">
        <div class="admin-header">
            <h1 class="admin-header__title">📰 Quản lý tin tức</h1>
            <div class="admin-header__actions">
                <a href="news-create.php" class="btn btn-primary">➕ Thêm tin mới</a>
            </div>
        </div>

        <div class="admin-content">
            <?php $flash = getFlash(); if ($flash): ?>
            <div class="alert alert-<?php echo $flash['type']; ?>">
                <?php echo htmlspecialchars($flash['message']); ?>
            </div>
            <?php endif; ?>

            <!-- Search -->
            <div class="data-table-wrapper" style="margin-bottom: 20px;">
                <div style="padding: 20px;">
                    <form method="GET" style="display: flex; gap: 15px;">
                        <input type="text" name="search" class="form-control"
                               placeholder="Tìm kiếm theo tiêu đề..."
                               value="<?php echo htmlspecialchars($search); ?>"
                               style="flex: 1; padding: 10px 15px; border: 2px solid #E5E7EB; border-radius: 8px;">
                        <button type="submit" class="btn btn-primary">🔍 Tìm kiếm</button>
                        <?php if ($search): ?>
                        <a href="news-list.php" class="btn btn-outline">✖ Xóa lọc</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <!-- Table -->
            <div class="data-table-wrapper">
                <div class="data-table-header">
                    <h2 class="data-table-header__title">Danh sách (<?php echo $total; ?>)</h2>
                </div>

                <?php if ($news_list): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Tiêu đề</th>
                            <th>Danh mục</th>
                            <th>Lượt xem</th>
                            <th>Trạng thái</th>
                            <th>Ngày tạo</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($news_list as $news): ?>
                        <tr>
                            <td><?php echo $news['id']; ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($news['title']); ?></strong>
                                <?php if ($news['is_featured']): ?>
                                <span class="badge badge-warning">⭐ Nổi bật</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($news['category_name']); ?></td>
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
                                    <a href="?delete=<?php echo $news['id']; ?>"
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirm('Xóa tin này?')">🗑️</a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div style="text-align:center; padding: 50px;">
                    <p style="font-size: 48px;">📭</p>
                    <p>Không có tin tức nào</p>
                    <a href="news-create.php" class="btn btn-primary" style="margin-top: 15px;">➕ Thêm tin mới</a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
</body>
</html>