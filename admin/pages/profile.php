<?php
declare(strict_types=1);

/**
 * FILE: admin/pages/profile.php
 * Trang thông tin cá nhân của tài khoản đang đăng nhập trong khu vực Quản trị (Lab 10 / TX06).
 */

$profileRow = null;
$myPerms = [];

if ($pdo instanceof PDO && $currentAdmin !== null) {
    try {
        $stmt = $pdo->prepare(
            'SELECT nd.ID_ND, nd.TenND, nd.TenDangNhap, nd.Email, nd.MaVaiTro, nd.NgayTao, vt.TenVaiTro
             FROM NguoiDung nd
             INNER JOIN VaiTro vt ON vt.MaVaiTro = nd.MaVaiTro
             WHERE nd.ID_ND = ?
             LIMIT 1'
        );
        $stmt->execute([(int)$currentAdmin['ID_ND']]);
        $profileRow = $stmt->fetch() ?: null;

        if ($profileRow) {
            if ($profileRow['MaVaiTro'] === 'admin') {
                $myPerms = ['Toàn quyền hệ thống (Admin)'];
            } else {
                $pStmt = $pdo->prepare(
                    'SELECT q.MaQuyen, q.TenQuyen
                     FROM VaiTroQuyen vtq
                     INNER JOIN Quyen q ON q.MaQuyen = vtq.MaQuyen
                     WHERE vtq.MaVaiTro = ?
                     ORDER BY q.MaQuyen ASC'
                );
                $pStmt->execute([$profileRow['MaVaiTro']]);
                foreach ($pStmt->fetchAll() as $pRow) {
                    $myPerms[] = $pRow['TenQuyen'] . ' (' . $pRow['MaQuyen'] . ')';
                }
            }
        }
    } catch (PDOException $exception) {
        error_log('[Hanamiao Admin Profile] ' . $exception->getMessage());
        $dbError = 'Không thể tải thông tin cá nhân.';
    }
}
?>

<div class="admin-page-head">
    <div>
        <h1 class="admin-page-title">Thông tin cá nhân</h1>
        <p class="admin-page-subtitle">Cập nhật họ tên, email, đổi mật khẩu và xem quyền hạn hiện tại của tài khoản.</p>
    </div>
</div>

<?php if ($profileRow): ?>
    <div class="admin-split-grid">
        <section class="admin-card">
            <div class="admin-card-head">
                <h2 class="admin-card-title">Cập nhật tài khoản</h2>
            </div>

            <form action="actions/profile_save.php" method="post" class="admin-form">
                <?php echo csrfInput(); ?>

                <div class="admin-field">
                    <label class="admin-label">Tên đăng nhập</label>
                    <input type="text" class="admin-input" value="<?php echo h($profileRow['TenDangNhap']); ?>" disabled>
                </div>

                <div class="admin-field">
                    <label for="ten_nd" class="admin-label">Họ và tên <span class="required-mark">*</span></label>
                    <input id="ten_nd" name="ten_nd" type="text" class="admin-input" maxlength="120" value="<?php echo h($profileRow['TenND']); ?>" required>
                </div>

                <div class="admin-field">
                    <label for="email" class="admin-label">Email <span class="required-mark">*</span></label>
                    <input id="email" name="email" type="email" class="admin-input" maxlength="150" value="<?php echo h($profileRow['Email']); ?>" required>
                </div>

                <div class="admin-field">
                    <label for="mat_khau_cu" class="admin-label">Mật khẩu hiện tại (chỉ nhập khi muốn đổi mật khẩu)</label>
                    <input id="mat_khau_cu" name="mat_khau_cu" type="password" class="admin-input" autocomplete="current-password">
                </div>

                <div class="admin-form-row">
                    <div class="admin-field">
                        <label for="mat_khau_moi" class="admin-label">Mật khẩu mới (để trống nếu giữ nguyên)</label>
                        <input id="mat_khau_moi" name="mat_khau_moi" type="password" class="admin-input" minlength="6" autocomplete="new-password">
                    </div>

                    <div class="admin-field">
                        <label for="confirm_password" class="admin-label">Nhập lại mật khẩu mới</label>
                        <input id="confirm_password" name="confirm_password" type="password" class="admin-input" minlength="6" autocomplete="new-password">
                    </div>
                </div>

                <div class="admin-form-actions">
                    <a class="admin-btn admin-btn-outline" href="index.php?page=dashboard">Quay lại</a>
                    <button type="submit" class="admin-btn admin-btn-primary">Lưu thay đổi</button>
                </div>
            </form>
        </section>

        <section class="admin-card">
            <div class="admin-card-head">
                <h2 class="admin-card-title">Vai trò &amp; Quyền hạn hiện tại</h2>
            </div>
            <div style="display:grid;gap:10px;margin-bottom:16px;">
                <div><span class="admin-muted">Vai trò:</span> <strong><?php echo h($profileRow['TenVaiTro']); ?></strong> (<code><?php echo h($profileRow['MaVaiTro']); ?></code>)</div>
                <div><span class="admin-muted">Ngày tạo:</span> <strong class="tabular-nums"><?php echo h(formatDate((string)$profileRow['NgayTao'])); ?></strong></div>
            </div>

            <div class="admin-label" style="margin-bottom:8px;">Danh sách quyền đang được cấp (<?php echo count($myPerms); ?>):</div>
            <div style="display:flex;flex-wrap:wrap;gap:6px;">
                <?php foreach ($myPerms as $permLabel): ?>
                    <span class="admin-badge badge-neutral"><?php echo h($permLabel); ?></span>
                <?php endforeach; ?>
            </div>
        </section>
    </div>
<?php endif; ?>

