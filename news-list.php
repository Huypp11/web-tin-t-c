<?php
// admin/news-list.php - Quản lý tin tức (chỉ admin)
require_once 'database.php';
require_once 'functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

$db = getDB();
$current_user = getCurrentUser();

// Xử lý xóa tin tức
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $db->prepare("DELETE FROM news WHERE id = ?");
    if ($stmt->execute([$id])) {
        setFlash('success', 'Xóa tin tức thành công!');
    } else {
        setFlash('error', 'Có lỗi xảy ra!');
    }
    redirect('news-list.php');
}

// Lấy tham số tìm kiếm
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? (int)$_GET['category'] : null;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;

// Đếm tổng số tin
$count_query = "SELECT COUNT(*) FROM news n WHERE 1=1";
if ($search) {
    $count_query .= " AND (n.title LIKE :search OR n.summary LIKE :search)";
}
if ($category_filter) {
    $count_query .= " AND n.category_id = :category_id";
}

$stmt_count = $db->prepare($count_query);
if ($search) {
    $search_term = "%$search%";
    $stmt_count->bindParam(':search', $search_term);
}
if ($category_filter) {
    $stmt_count->bindParam(':category_id', $category_filter);
}
$stmt_count->execute();
$total = $stmt_count->fetchColumn();

// Phân trang
$per_page = 15;
$pagination = paginate($total, $per_page, $page);

// Lấy danh sách tin tức
$query = "
    SELECT n.*, c.name as category_name, u.full_name as author_name
    FROM news n
    JOIN categories c ON n.category_id = c.id
    JOIN users u ON n.author_id = u.id
    WHERE 1=1
";

if ($search) {
    $query .= " AND (n.title LIKE :search OR n.summary LIKE :search)";
}
if ($category_filter) {
    $query .= " AND n.category_id = :category_id";
}

$query .= " ORDER BY n.created_at DESC LIMIT :limit OFFSET :offset";

$stmt = $db->prepare($query);
if ($search) {
    $stmt->bindParam(':search', $search_term);
}
if ($category_filter) {
    $stmt->bindParam(':category_id', $category_filter);
}
$stmt->bindParam(':limit', $per_page, PDO::PARAM_INT);
$stmt->bindParam(':offset', $pagination['offset'], PDO::PARAM_INT);
$stmt->execute();
$news_list = $stmt->fetchAll();

// Lấy danh mục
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
                <?php
                $flash = getFlash();
                if ($flash):
                ?>
                <div class="alert alert-<?php echo $flash['type']; ?>">
                    <?php echo e($flash['message']); ?>
                </div>
                <?php endif; ?>
                
                <!-- Filters -->
                <div class="data-table-wrapper" style="margin-bottom: 20px;">
                    <div class="data-table-header">
                        <h3 class="data-table-header__title">🔍 Tìm kiếm & Lọc</h3>
                    </div>
                    <div style="padding: 20px;">
                        <form method="GET" style="display: grid; grid-template-columns: 2fr 1fr auto; gap: 15px;">
                            <input type="text" name="search" class="form-control" 
                                   placeholder="Tìm kiếm theo tiêu đề..."
                                   value="<?php echo e($search); ?>">
                            
                            <select name="category" class="form-control form-select">
                                <option value="">Tất cả danh mục</option>
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" 
                                        <?php echo $category_filter == $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo e($cat['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            
                            <button type="submit" class="btn btn-primary">Tìm kiếm</button>
                        </form>
                    </div>
                </div>
                
                <!-- Data Table -->
                <div class="data-table-wrapper">
                    <div class="data-table-header">
                        <h2 class="data-table-header__title">
                            Danh sách tin tức (<?php echo number_format($total); ?>)
                        </h2>
                    </div>
                    
                    <?php if ($news_list): ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th style="width: 60px;">ID</th>
                                <th>Tiêu đề</th>
                                <th style="width: 150px;">Danh mục</th>
                                <th style="width: 120px;">Tác giả</th>
                                <th style="width: 100px;">Lượt xem</th>
                                <th style="width: 100px;">Trạng thái</th>
                                <th style="width: 150px;">Ngày tạo</th>
                                <th style="width: 150px;">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($news_list as $news): ?>
                            <tr>
                                <td><?php echo $news['id']; ?></td>
                                <td>
                                    <strong><?php echo e($news['title']); ?></strong>
                                    <?php if ($news['is_featured']): ?>
                                    <span class="badge badge-warning" style="margin-left: 5px;">⭐ Nổi bật</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo e($news['category_name']); ?></td>
                                <td><?php echo e($news['author_name']); ?></td>
                                <td><?php echo formatViews($news['views']); ?></td>
                                <td>
                                    <?php if ($news['status'] === 'published'): ?>
                                    <span class="badge badge-success">Đã xuất bản</span>
                                    <?php elseif ($news['status'] === 'draft'): ?>
                                    <span class="badge badge-warning">Nháp</span>
                                    <?php else: ?>
                                    <span class="badge badge-danger">Lưu trữ</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo formatDate($news['created_at']); ?></td>
                                <td>
                                    <div class="table-actions">
                                        <a href="../news-detail.php?slug=<?php echo $news['slug']; ?>" 
                                           class="btn btn-info btn-sm" target="_blank" title="Xem">👁️</a>
                                        <a href="news-edit.php?id=<?php echo $news['id']; ?>" 
                                           class="btn btn-warning btn-sm" title="Sửa">✏️</a>
                                        <a href="?delete=<?php echo $news['id']; ?>" 
                                           class="btn btn-danger btn-sm" 
                                           title="Xóa"
                                           onclick="return confirm('Bạn có chắc muốn xóa tin này?')">🗑️</a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <!-- Pagination -->
                    <?php if ($pagination['total_pages'] > 1): ?>
                    <div style="padding: 20px;">
                        <div class="pagination">
                            <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page - 1; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?><?php echo $category_filter ? '&category='.$category_filter : ''; ?>">
                                ← Trước
                            </a>
                            <?php endif; ?>
                            
                            <?php for ($i = max(1, $page - 2); $i <= min($pagination['total_pages'], $page + 2); $i++): ?>
                                <?php if ($i == $page): ?>
                                <span class="active"><?php echo $i; ?></span>
                                <?php else: ?>
                                <a href="?page=<?php echo $i; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?><?php echo $category_filter ? '&category='.$category_filter : ''; ?>">
                                    <?php echo $i; ?>
                                </a>
                                <?php endif; ?>
                            <?php endfor; ?>
                            
                            <?php if ($page < $pagination['total_pages']): ?>
                            <a href="?page=<?php echo $page + 1; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?><?php echo $category_filter ? '&category='.$category_filter : ''; ?>">
                                Sau →
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state__icon">📭</div>
                        <h3 class="empty-state__title">Không tìm thấy tin tức</h3>
                        <p class="empty-state__text">
                            <?php echo $search ? 'Không có kết quả phù hợp.' : 'Chưa có tin tức nào.'; ?>
                        </p>
                        <a href="news-create.php" class="btn btn-primary">➕ Thêm tin mới</a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
