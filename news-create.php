<?php
// admin/news-create.php và news-edit.php dùng chung
require_once 'database.php';
require_once 'functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

$db = getDB();
$current_user = getCurrentUser();

// Kiểm tra edit mode
$is_edit = isset($_GET['id']);
$news_id = $is_edit ? (int)$_GET['id'] : 0;
$news_data = null;

if ($is_edit) {
    $stmt = $db->prepare("SELECT * FROM news WHERE id = ?");
    $stmt->execute([$news_id]);
    $news_data = $stmt->fetch();
    
    if (!$news_data) {
        setFlash('error', 'Tin tức không tồn tại!');
        redirect('news-list.php');
    }
}

$error = '';
$success = '';

// Xử lý form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $summary = trim($_POST['summary'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $status = $_POST['status'] ?? 'draft';
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $image_url = $_POST['image_url'] ?? '';
    
    // Validate
    if (!$title || !$summary || !$content || !$category_id) {
        $error = 'Vui lòng điền đầy đủ thông tin!';
    } else {
        // Xử lý upload ảnh nếu có
        if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
            $uploaded = uploadImage($_FILES['image']);
            if ($uploaded) {
                $image_url = $uploaded;
            }
        }
        
        // Nếu không có ảnh upload và không có URL, dùng ảnh mặc định
        if (!$image_url) {
            $image_url = 'https://images.unsplash.com/photo-1504711434969-e33886168f5c?w=800';
        }
        
        $slug = createSlug($title);
        
        // Kiểm tra slug trùng (trừ bản thân nếu edit)
        $check_slug = $db->prepare("SELECT id FROM news WHERE slug = ? " . ($is_edit ? "AND id != ?" : ""));
        $is_edit ? $check_slug->execute([$slug, $news_id]) : $check_slug->execute([$slug]);
        
        if ($check_slug->fetch()) {
            $slug .= '-' . time();
        }
        
        try {
            if ($is_edit) {
                // Update
                $stmt = $db->prepare("
                    UPDATE news SET 
                        title = ?, slug = ?, summary = ?, content = ?, 
                        image = ?, category_id = ?, status = ?, is_featured = ?
                    WHERE id = ?
                ");
                $stmt->execute([
                    $title, $slug, $summary, $content, 
                    $image_url, $category_id, $status, $is_featured, 
                    $news_id
                ]);
                
                setFlash('success', 'Cập nhật tin tức thành công!');
                redirect('news-edit.php?id=' . $news_id);
            } else {
                // Create
                $stmt = $db->prepare("
                    INSERT INTO news (title, slug, summary, content, image, category_id, author_id, status, is_featured) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $title, $slug, $summary, $content, 
                    $image_url, $category_id, $current_user['id'], $status, $is_featured
                ]);
                
                setFlash('success', 'Thêm tin tức thành công!');
                redirect('news-edit.php?id=' . $db->lastInsertId());
            }
        } catch (Exception $e) {
            $error = 'Có lỗi xảy ra: ' . $e->getMessage();
        }
    }
}

// Lấy danh mục
$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();

// Dữ liệu form
$form_data = $news_data ?? [
    'title' => $_POST['title'] ?? '',
    'summary' => $_POST['summary'] ?? '',
    'content' => $_POST['content'] ?? '',
    'image' => $_POST['image_url'] ?? '',
    'category_id' => $_POST['category_id'] ?? '',
    'status' => $_POST['status'] ?? 'draft',
    'is_featured' => $_POST['is_featured'] ?? 0
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $is_edit ? 'Sửa' : 'Thêm'; ?> tin tức - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <div class="admin-layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <div class="admin-main">
            <div class="admin-header">
                <h1 class="admin-header__title">
                    <?php echo $is_edit ? '✏️ Sửa tin tức' : '➕ Thêm tin tức mới'; ?>
                </h1>
                <div class="admin-header__actions">
                    <a href="news-list.php" class="btn btn-outline">← Quay lại</a>
                </div>
            </div>
            
            <div class="admin-content">
                <?php if ($error): ?>
                <div class="alert alert-error">⚠️ <?php echo e($error); ?></div>
                <?php endif; ?>
                
                <?php
                $flash = getFlash();
                if ($flash):
                ?>
                <div class="alert alert-<?php echo $flash['type']; ?>">
                    <?php echo e($flash['message']); ?>
                </div>
                <?php endif; ?>
                
                <div class="data-table-wrapper">
                    <form method="POST" enctype="multipart/form-data" style="padding: 30px;">
                        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 30px;">
                            <!-- Main Content -->
                            <div>
                                <div class="form-group">
                                    <label class="form-label required">Tiêu đề</label>
                                    <input type="text" name="title" class="form-control" 
                                           value="<?php echo e($form_data['title']); ?>" 
                                           required autofocus>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label required">Tóm tắt</label>
                                    <textarea name="summary" class="form-control" 
                                              rows="3" required><?php echo e($form_data['summary']); ?></textarea>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label required">Nội dung</label>
                                    <textarea name="content" class="form-control" 
                                              rows="15" required><?php echo e($form_data['content']); ?></textarea>
                                </div>
                            </div>
                            
                            <!-- Sidebar -->
                            <div>
                                <div class="form-group">
                                    <label class="form-label required">Danh mục</label>
                                    <select name="category_id" class="form-control form-select" required>
                                        <option value="">-- Chọn danh mục --</option>
                                        <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo $cat['id']; ?>" 
                                                <?php echo $form_data['category_id'] == $cat['id'] ? 'selected' : ''; ?>>
                                            <?php echo e($cat['name']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Trạng thái</label>
                                    <select name="status" class="form-control form-select">
                                        <option value="draft" <?php echo $form_data['status'] === 'draft' ? 'selected' : ''; ?>>
                                            Nháp
                                        </option>
                                        <option value="published" <?php echo $form_data['status'] === 'published' ? 'selected' : ''; ?>>
                                            Xuất bản
                                        </option>
                                        <option value="archived" <?php echo $form_data['status'] === 'archived' ? 'selected' : ''; ?>>
                                            Lưu trữ
                                        </option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                                        <input type="checkbox" name="is_featured" 
                                               <?php echo $form_data['is_featured'] ? 'checked' : ''; ?>>
                                        <span>⭐ Tin nổi bật</span>
                                    </label>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Ảnh đại diện</label>
                                    <input type="file" name="image" class="form-control" accept="image/*">
                                    <small style="color: var(--text-light); font-size: 12px; display: block; margin-top: 5px;">
                                        Hoặc nhập URL ảnh bên dưới
                                    </small>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">URL ảnh</label>
                                    <input type="url" name="image_url" class="form-control" 
                                           value="<?php echo e($form_data['image']); ?>" 
                                           placeholder="https://example.com/image.jpg">
                                </div>
                                
                                <?php if ($form_data['image']): ?>
                                <div class="image-preview">
                                    <img src="<?php echo e($form_data['image']); ?>" alt="Preview">
                                </div>
                                <?php endif; ?>
                                
                                <div style="margin-top: 30px; display: flex; flex-direction: column; gap: 10px;">
                                    <button type="submit" class="btn btn-success btn-lg" style="width: 100%;">
                                        💾 <?php echo $is_edit ? 'Cập nhật' : 'Thêm mới'; ?>
                                    </button>
                                    <?php if ($is_edit): ?>
                                    <a href="../news-detail.php?slug=<?php echo $news_data['slug']; ?>" 
                                       class="btn btn-info btn-lg" target="_blank" style="width: 100%;">
                                        👁️ Xem tin
                                    </a>
                                    <?php endif; ?>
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
