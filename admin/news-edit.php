<?php
require_once 'database.php';
require_once 'functions.php';

if (!isLoggedIn() || !isAdmin()) {
    header("Location: /newswebsite/login.php");
    exit();
}

$db = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT * FROM news WHERE id = ?");
$stmt->execute([$id]);
$news = $stmt->fetch();

if (!$news) {
    setFlash('error', 'Tin tức không tồn tại!');
    header("Location: news-list.php");
    exit();
}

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
            $image_url = $news['image'];
        }

        $stmt = $db->prepare("
            UPDATE news SET title=?, summary=?, content=?, image=?, category_id=?, status=?, is_featured=?
            WHERE id=?
        ");
        $stmt->execute([$title, $summary, $content, $image_url, $category_id, $status, $is_featured, $id]);

        setFlash('success', 'Cập nhật tin tức thành công!');
        header("Location: news-edit.php?id=$id");
        exit();
    }
}

$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$data = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $news;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sửa tin tức - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
<div class="admin-layout">
    <?php include 'includes/sidebar.php'; ?>

    <div class="admin-main">
        <div class="admin-header">
            <h1 class="admin-header__title">✏️ Sửa tin tức</h1>
            <div class="admin-header__actions">
                <a href="news-list.php" class="btn btn-outline">← Quay lại</a>
            </div>
        </div>

        <div class="admin-content">
            <?php if ($error): ?>
            <div class="alert alert-error">⚠️ <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <?php $flash = getFlash(); if ($flash): ?>
            <div class="alert alert-<?php echo $flash['type']; ?>">
                <?php echo htmlspecialchars($flash['message']); ?>
            </div>
            <?php endif; ?>

            <div class="data-table-wrapper">
                <form method="POST" style="padding: 30px;">
                    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 30px;">
                        <div>
                            <div class="form-group">
                                <label class="form-label required">Tiêu đề</label>
                                <input type="text" name="title" class="form-control"
                                       value="<?php echo htmlspecialchars($data['title']); ?>" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label required">Tóm tắt</label>
                                <textarea name="summary" class="form-control" rows="3" required><?php echo htmlspecialchars($data['summary']); ?></textarea>
                            </div>

                            <div class="form-group">
                                <label class="form-label required">Nội dung</label>
                                <textarea name="content" class="form-control" rows="15" required><?php echo htmlspecialchars($data['content']); ?></textarea>
                            </div>
                        </div>

                        <div>
                            <div class="form-group">
                                <label class="form-label required">Danh mục</label>
                                <select name="category_id" class="form-control" required>
                                    <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>"
                                        <?php echo $data['category_id'] == $cat['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat['name']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Trạng thái</label>
                                <select name="status" class="form-control">
                                    <option value="draft" <?php echo $data['status'] === 'draft' ? 'selected' : ''; ?>>📝 Nháp</option>
                                    <option value="published" <?php echo $data['status'] === 'published' ? 'selected' : ''; ?>>✅ Xuất bản</option>
                                    <option value="archived" <?php echo $data['status'] === 'archived' ? 'selected' : ''; ?>>📦 Lưu trữ</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                                    <input type="checkbox" name="is_featured" <?php echo $data['is_featured'] ? 'checked' : ''; ?>>
                                    <span>⭐ Tin nổi bật</span>
                                </label>
                            </div>

                            <div class="form-group">
                                <label class="form-label">URL Ảnh đại diện</label>
                                <input type="url" name="image_url" class="form-control"
                                       value="<?php echo htmlspecialchars($data['image']); ?>">
                                <?php if ($news['image']): ?>
                                <img src="<?php echo htmlspecialchars($news['image']); ?>"
                                     style="margin-top:10px; max-width:100%; border-radius:8px; max-height:150px; object-fit:cover;">
                                <?php endif; ?>
                            </div>

                            <div style="display:flex; flex-direction:column; gap:10px; margin-top:20px;">
                                <button type="submit" class="btn btn-success btn-lg" style="width:100%;">
                                    💾 Cập nhật
                                </button>
                                <a href="../news-detail.php?slug=<?php echo $news['slug']; ?>"
                                   class="btn btn-info btn-lg" target="_blank" style="width:100%; text-align:center;">
                                    👁️ Xem tin
                                </a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
</body>
</html>