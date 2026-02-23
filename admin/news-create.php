<?php
require_once 'database.php';
require_once 'functions.php';

if (!isLoggedIn() || !isAdmin()) {
    header("Location: newswebsite/login.php");
    exit();
}

$db = getDB();
$current_user = getCurrentUser();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title    = trim($_POST['title'] ?? '');
    $summary  = trim($_POST['summary'] ?? '');
    $content  = trim($_POST['content'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $status   = $_POST['status'] ?? 'draft';
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $image_url = trim($_POST['image_url'] ?? '');

    if (!$title || !$summary || !$content || !$category_id) {
        $error = 'Vui lòng điền đầy đủ thông tin!';
    } else {
        if (!$image_url) {
            $image_url = 'https://images.unsplash.com/photo-1504711434969-e33886168f5c?w=800';
        }

        $slug = createSlug($title) . '-' . time();

        $stmt = $db->prepare("
            INSERT INTO news (title, slug, summary, content, image, category_id, author_id, status, is_featured)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$title, $slug, $summary, $content, $image_url, $category_id, $current_user['id'], $status, $is_featured]);

        setFlash('success', 'Thêm tin tức thành công!');
        header("Location: news-list.php");
        exit();
    }
}

$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thêm tin tức - Admin</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="admin.css">
</head>
<body>
<div class="admin-layout">
    <?php include 'includes/sidebar.php'; ?>

    <div class="admin-main">
        <div class="admin-header">
            <h1 class="admin-header__title">➕ Thêm tin tức mới</h1>
            <div class="admin-header__actions">
                <a href="news-list.php" class="btn btn-outline">← Quay lại</a>
            </div>
        </div>

        <div class="admin-content">
            <?php if ($error): ?>
            <div class="alert alert-error">⚠️ <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="data-table-wrapper">
                <form method="POST" style="padding: 30px;">
                    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 30px;">
                        <!-- Cột trái -->
                        <div>
                            <div class="form-group">
                                <label class="form-label required">Tiêu đề</label>
                                <input type="text" name="title" class="form-control"
                                       value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label required">Tóm tắt</label>
                                <textarea name="summary" class="form-control" rows="3" required><?php echo htmlspecialchars($_POST['summary'] ?? ''); ?></textarea>
                            </div>

                            <div class="form-group">
                                <label class="form-label required">Nội dung</label>
                                <textarea name="content" class="form-control" rows="15" required><?php echo htmlspecialchars($_POST['content'] ?? ''); ?></textarea>
                            </div>
                        </div>

                        <!-- Cột phải -->
                        <div>
                            <div class="form-group">
                                <label class="form-label required">Danh mục</label>
                                <select name="category_id" class="form-control" required>
                                    <option value="">-- Chọn danh mục --</option>
                                    <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>"
                                        <?php echo ($_POST['category_id'] ?? '') == $cat['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat['name']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Trạng thái</label>
                                <select name="status" class="form-control">
                                    <option value="draft">📝 Nháp</option>
                                    <option value="published" selected>✅ Xuất bản</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                                    <input type="checkbox" name="is_featured">
                                    <span>⭐ Tin nổi bật</span>
                                </label>
                            </div>

                            <div class="form-group">
                                <label class="form-label">URL Ảnh đại diện</label>
                                <input type="url" name="image_url" class="form-control"
                                       placeholder="https://example.com/image.jpg"
                                       value="<?php echo htmlspecialchars($_POST['image_url'] ?? ''); ?>">
                                <small style="color: #6B7280; font-size: 12px;">
                                    Để trống sẽ dùng ảnh mặc định
                                </small>
                            </div>

                            <button type="submit" class="btn btn-success btn-lg" style="width:100%; margin-top:20px;">
                                💾 Thêm tin tức
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
</body>
</html>