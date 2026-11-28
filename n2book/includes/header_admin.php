<?php
// Thanh tiêu đề khu quản trị (lấy tên admin thật từ session, không còn "Admin" cố định)
$admName   = ten_user() ?: 'Admin';
$admLetter = mb_strtoupper(mb_substr($admName, 0, 1, 'UTF-8'), 'UTF-8');
?>
<div style="width:100%;background:#fff;border-bottom:1px solid #e5e7eb;padding:15px 0;margin-bottom:30px;">
  <div class="container" style="display:flex;justify-content:space-between;align-items:center;max-width:1200px;margin:0 auto;padding:0 15px;">
    <div>
      <h1 style="font-size:28px;font-weight:700;margin-bottom:7px;color:#111827;">Quản Trị Hệ Thống</h1>
      <p style="color:#6b7280;font-size:14px;">N2BOOK Admin</p>
    </div>
    <div style="display:flex;align-items:center;gap:25px;">
      <a href="<?= url('index.php') ?>" class="admin-link-site" target="_blank" rel="noopener"><i class="fa-solid fa-store"></i> Xem trang bán sách</a>
      <div style="display:flex;align-items:center;gap:12px;">
        <div style="width:38px;height:38px;background:#b45309;color:#fff;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:600;font-size:14px;"><?= e($admLetter) ?></div>
        <div>
          <strong style="font-size:14px;color:#111827;display:block;line-height:1.2;"><?= e($admName) ?></strong>
          <small style="font-size:12px;color:#6b7280;">Quản trị viên</small>
        </div>
      </div>
      <a href="<?= url('process.php?thoat=1') ?>" class="admin-link-site"><i class="fa-solid fa-arrow-right-from-bracket"></i> Đăng xuất</a>
    </div>
  </div>
</div>
