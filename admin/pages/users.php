<?php
declare(strict_types=1);

/**
 * FILE: admin/pages/users.php
 * Quản lý tài khoản NguoiDung (đọc danh mục VaiTro động, có Email & xác nhận mật khẩu theo LAB_DangKy / TX05).
 */

$users = [];
$roles = [];
$editUser = null;
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;

if ($pdo instanceof PDO) {
    try {
        $roles = $pdo->query(
            "SELECT MaVaiTro, TenVaiTro FROM VaiTro WHERE MaVaiTro <> 'guest' ORDER BY FIELD(MaVaiTro, 'admin', 'quanly', 'nhanvien', 'khachhang'), MaVaiTro ASC"
        )->fetchAll();

        $users = $pdo->query(
            'SELECT nd.ID_ND, nd.TenND, nd.TenDangNhap, nd.Email, nd.MaVaiTro, nd.TrangThai, nd.NgayTao, vt.TenVaiTro
             FROM NguoiDung nd
             INNER JOIN VaiTro vt ON vt.MaVaiTro = nd.MaVaiTro
             ORDER BY nd.ID_ND ASC'
        )->fetchAll();

        if ($editId > 0) {
            $stmt = $pdo->prepare(
                'SELECT ID_ND, TenND, TenDangNhap, Email, MaVaiTro, TrangThai
                 FROM NguoiDung
                 WHERE ID_ND = ?
                 LIMIT 1'
            );
            $stmt->execute([$editId]);
            $editUser = $stmt->fetch() ?: null;
        }
    } catch (PDOException $exception) {
        error_log('[Hanamiao Admin Users] ' . $exception->getMessage());
        $dbError = 'Không thể tải danh sách người dùng.';
    }
}
?>

<div class="admin-page-head">
    <div>
        <h1 class="admin-page-title">Quản lý người dùng</h1>
        <p class="admin-page-subtitle">Đăng ký tài khoản mới, cập nhật thông tin, gán vai trò từ bảng VaiTro và khóa/mở khóa truy cập.</p>
    </div>
    <?php if ($editUser !== null): ?>
        <a class="admin-btn admin-btn-outline" href="index.php?page=users">Đăng ký tài khoản mới</a>
    <?php endif; ?>
</div>

<div class="admin-split-grid">
    <section class="admin-card">
        <div class="admin-card-head">
            <h2 class="admin-card-title"><?php echo $editUser ? 'Cập nhật tài khoản #' . (int)$editUser['ID_ND'] : 'Đăng ký tài khoản mới'; ?></h2>
        </div>

        <form action="actions/user_save.php" method="post" class="admin-form">
            <?php echo csrfInput(); ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id_nd" value="<?php echo (int)($editUser['ID_ND'] ?? 0); ?>">

            <div class="admin-field">
                <label for="ten_nd" class="admin-label">Họ và tên <span class="required-mark">*</span></label>
                <input id="ten_nd" name="ten_nd" type="text" class="admin-input" maxlength="120" value="<?php echo h($editUser['TenND'] ?? ''); ?>" required>
            </div>

            <div class="admin-form-row">
                <div class="admin-field">
                    <label for="ten_dang_nhap" class="admin-label">Tên đăng nhập <span class="required-mark">*</span></label>
                    <input id="ten_dang_nhap" name="ten_dang_nhap" type="text" class="admin-input" maxlength="60" value="<?php echo h($editUser['TenDangNhap'] ?? ''); ?>" required>
                </div>

                <div class="admin-field">
                    <label for="email" class="admin-label">Email <span class="required-mark">*</span></label>
                    <input id="email" name="email" type="email" class="admin-input" maxlength="150" value="<?php echo h($editUser['Email'] ?? ''); ?>" required>
                </div>
            </div>

            <div class="admin-form-row">
                <div class="admin-field">
                    <label for="mat_khau" class="admin-label">
                        Mật khẩu <?php echo $editUser ? '(để trống nếu giữ nguyên)' : '<span class="required-mark">*</span>'; ?>
                    </label>
                    <input id="mat_khau" name="mat_khau" type="password" class="admin-input" minlength="6" autocomplete="new-password" <?php echo $editUser ? '' : 'required'; ?>>
                </div>

                <div class="admin-field">
                    <label for="confirm_password" class="admin-label">
                        Nhập lại mật khẩu <?php echo $editUser ? '(nếu đổi mật khẩu)' : '<span class="required-mark">*</span>'; ?>
                    </label>
                    <input id="confirm_password" name="confirm_password" type="password" class="admin-input" minlength="6" autocomplete="new-password" <?php echo $editUser ? '' : 'required'; ?>>
                </div>
            </div>

            <div class="admin-form-row">
                <div class="admin-field">
                    <label for="ma_vai_tro" class="admin-label">Vai trò <span class="required-mark">*</span></label>
                    <?php $selRole = (string)($editUser['MaVaiTro'] ?? 'nhanvien'); ?>
                    <select id="ma_vai_tro" name="ma_vai_tro" class="admin-input" required>
                        <?php foreach ($roles as $r): ?>
                            <option value="<?php echo h($r['MaVaiTro']); ?>"<?php echo $selRole === $r['MaVaiTro'] ? ' selected' : ''; ?>>
                                <?php echo h($r['TenVaiTro']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="admin-field">
                    <label for="trang_thai" class="admin-label">Trạng thái</label>
                    <?php $selStatus = (int)($editUser['TrangThai'] ?? 1); ?>
                    <select id="trang_thai" name="trang_thai" class="admin-input">
                        <option value="1"<?php echo $selStatus === 1 ? ' selected' : ''; ?>>Đang hoạt động</option>
                        <option value="0"<?php echo $selStatus === 0 ? ' selected' : ''; ?>>Đã khóa</option>
                    </select>
                </div>
            </div>

            <div class="admin-form-actions">
                <?php if ($editUser): ?>
                    <a class="admin-btn admin-btn-outline" href="index.php?page=users">Hủy</a>
                <?php endif; ?>
                <button type="submit" class="admin-btn admin-btn-primary">
                    <?php echo $editUser ? 'Lưu thay đổi' : 'Đăng ký tài khoản'; ?>
                </button>
            </div>
        </form>
    </section>

    <section class="admin-card">
        <div class="admin-card-head">
            <h2 class="admin-card-title">Danh sách tài khoản (<?php echo count($users); ?>)</h2>
        </div>

        <?php if (count($users) === 0): ?>
            <div class="admin-empty-inline"><p class="admin-muted">Chưa có tài khoản nào.</p></div>
        <?php else: ?>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Người dùng</th>
                            <th>Vai trò</th>
                            <th>Trạng thái</th>
                            <th class="text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <?php
                            $uid = (int)$u['ID_ND'];
                            $isSelf = $uid === (int)$currentAdmin['ID_ND'];
                            $active = (int)$u['TrangThai'] === 1;
                            ?>
                            <tr>
                                <td class="tabular-nums">#<?php echo $uid; ?></td>
                                <td>
                                    <div class="cell-primary"><?php echo h($u['TenND']); ?></div>
                                    <div class="cell-sub"><?php echo h($u['TenDangNhap']); ?> · <?php echo h($u['Email']); ?></div>
                                </td>
                                <td>
                                    <span class="admin-badge <?php echo $u['MaVaiTro'] === 'admin' ? 'badge-primary' : 'badge-neutral'; ?>">
                                        <?php echo h($u['TenVaiTro']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="admin-badge <?php echo $active ? 'badge-success' : 'badge-error'; ?>">
                                        <?php echo $active ? 'Hoạt động' : 'Đã khóa'; ?>
                                    </span>
                                </td>
                                <td class="text-right">
                                    <div class="admin-row-actions">
                                        <a class="admin-btn admin-btn-outline admin-btn-sm" href="index.php?page=users&amp;edit=<?php echo $uid; ?>">Sửa</a>
                                        <?php if (!$isSelf): ?>
                                            <form action="actions/user_save.php" method="post" data-confirm="Xác nhận thay đổi trạng thái tài khoản này?">
                                                <?php echo csrfInput(); ?>
                                                <input type="hidden" name="action" value="toggle">
                                                <input type="hidden" name="id_nd" value="<?php echo $uid; ?>">
                                                <button type="submit" class="admin-btn <?php echo $active ? 'admin-btn-danger' : 'admin-btn-outline'; ?> admin-btn-sm">
                                                    <?php echo $active ? 'Khóa' : 'Mở khóa'; ?>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
