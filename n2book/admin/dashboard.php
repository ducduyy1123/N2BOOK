<?php
include("../ham.php");
yeu_cau_admin();

$monthly   = $db->DoanhThuTheoThang(6);
$maxRev    = max(1, max(array_column($monthly, 'revenue')));
$recent    = ra_mang($db->ListDonMoi(5));
$thisMonth = $db->DoanhThuThang(date('Y-m'));

dau_admin('Dashboard', 'dashboard', ['CRUD.css', 'admin-dashboard.css']);
?>
<?php if ($db->DemDonCanHoan() > 0): ?>
  <div class="form-error">Có <strong><?= $db->DemDonCanHoan() ?></strong> đơn đã hủy cần hoàn tiền cho khách. <a href="<?= url('admin/orders.php?status=DaHuy') ?>">Xem đơn đã hủy</a></div>
<?php endif; ?>
<div class="adm-stats-grid">
  <div class="adm-stat-card">
    <div class="adm-stat-title">Khách Hàng</div>
    <div class="adm-stat-value"><?= number_format($db->DemKhachHang()) ?></div>
    <div class="adm-stat-sub neutral"><?= $db->DemQuanTri() ?> quản trị viên</div>
  </div>
  <div class="adm-stat-card">
    <div class="adm-stat-title">Tổng Đơn Hàng</div>
    <div class="adm-stat-value"><?= number_format($db->DemDonHang()) ?></div>
    <div class="adm-stat-sub neutral"><?= $db->DemDonTheoTrangThai('ChoXuLy') ?> đơn chờ xử lý</div>
  </div>
  <div class="adm-stat-card">
    <div class="adm-stat-title">Sách Còn Hàng</div>
    <div class="adm-stat-value"><?= number_format($db->DemSanPhamConHang()) ?></div>
    <div class="adm-stat-sub neutral">trên tổng <?= $db->DemSanPham() ?> đầu sách</div>
  </div>
  <div class="adm-stat-card">
    <div class="adm-stat-title">Doanh Thu Tháng <?= date('m/Y') ?></div>
    <div class="adm-stat-value"><?= tien($thisMonth) ?></div>
    <div class="adm-stat-sub neutral">Tổng cộng: <?= tien($db->TongDoanhThu()) ?></div>
  </div>
</div>

<div class="adm-dashboard-card">
  <h2 class="adm-card-title">Doanh thu 6 tháng gần nhất</h2>
  <div class="adm-chart-container">
    <?php foreach ($monthly as $m): ?>
      <div class="adm-chart-bar-group" title="<?= e(tien($m['revenue'])) ?>">
        <div class="adm-chart-bar" style="height: <?= max(2, round($m['revenue'] / $maxRev * 100)) ?>%;"></div>
        <span class="adm-chart-label"><?= e($m['label']) ?></span>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<div class="adm-dashboard-card">
  <h2 class="adm-card-title">Đơn hàng mới nhất</h2>
  <div class="adm-table-wrap">
    <table class="adm-table">
      <thead><tr><th>Mã Đơn</th><th>Khách Hàng</th><th>Ngày Đặt</th><th>Tổng Tiền</th><th>Trạng Thái</th><th>Hành Động</th></tr></thead>
      <tbody>
      <?php foreach ($recent as $o): ?>
        <tr>
          <td><strong><?= e($o['ma_donhang']) ?></strong></td>
          <td><?= e($o['ten_khachhang']) ?></td>
          <td><?= ngay($o['ngay_tao'], 'd/m/Y') ?></td>
          <td class="adm-price"><?= tien(khach_tra($o)) ?></td>
          <td><span class="adm-status-badge <?= CSS_TRANGTHAI[$o['trangthai_donhang']] ?? '' ?>"><?= e(TRANGTHAI_DON[$o['trangthai_donhang']] ?? '') ?></span></td>
          <td><a href="<?= url('admin/orders.php?id=' . (int)$o['donhang_id']) ?>" class="adm-link-detail">Chi tiết</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$recent): ?><tr><td colspan="6" class="empty-state">Chưa có đơn hàng.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php cuoi_admin();
