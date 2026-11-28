<?php
// Báo cáo & thống kê: thẻ tổng quan (so với tháng trước), biểu đồ doanh thu / đơn hàng theo ngày, sách bán chạy
include("../ham.php");
yeu_cau_admin();

$days = (int)($_GET['days'] ?? 12);
if (!in_array($days, [7, 12, 30], true)) {
    $days = 12;
}

$sum    = $db->ThongKeTongQuan();
$series = $db->ThongKeTheoNgay($days);

$revMax = lam_tron_truc(max($series['revenue']), false, 100000);
$ordMax = lam_tron_truc(max($series['orders']), true, 5);
list($revLine, $revArea) = ve_duong($series['revenue'], $revMax);
list($ordLine, $ordArea) = ve_duong($series['orders'], $ordMax);
$stepLabel = (int)ceil($days / 12);

$top = ra_mang($db->ListSachBanChay(5));
$ratings = ra_mang($db->ListDiemDanhGia());
$rankClass = ['first', 'second', 'third'];

dau_admin('Báo cáo & Thống kê', 'reports', ['CRUD.css', 'report-charts.css']);
?>
<div class="report-page">

  <section class="statistics">
    <div class="stat-card"><div class="stat-content">
      <div>
        <p>Tổng khách hàng</p>
        <h2><?= number_format($sum['users']['total']) ?></h2>
        <?= hien_phan_tram(phan_tram_doi($sum['users']['cur'], $sum['users']['prev'])) ?>
      </div>
      <div class="stat-icon green"><i class="fa-solid fa-users"></i></div>
    </div></div>

    <div class="stat-card"><div class="stat-content">
      <div>
        <p>Tổng đơn hàng</p>
        <h2><?= number_format($sum['orders']['total']) ?></h2>
        <?= hien_phan_tram(phan_tram_doi($sum['orders']['cur'], $sum['orders']['prev'])) ?>
      </div>
      <div class="stat-icon blue"><i class="fa-solid fa-cart-shopping"></i></div>
    </div></div>

    <div class="stat-card"><div class="stat-content">
      <div>
        <p>Doanh thu</p>
        <h2><?= tien_gon($sum['revenue']['total']) ?></h2>
        <?= hien_phan_tram(phan_tram_doi($sum['revenue']['cur'], $sum['revenue']['prev'])) ?>
      </div>
      <div class="stat-icon orange"><i class="fa-solid fa-money-bill-wave"></i></div>
    </div></div>
  </section>
  <p class="tag-muted" style="margin:-10px 0 18px;">Doanh thu chỉ tính đơn: Đã thanh toán, Đang giao, Đã giao (đã trừ giảm giá, gồm phí ship).</p>

  <section class="charts">
    <?php
    $charts = [
        ['title' => 'Doanh thu', 'sub' => 'Thống kê doanh thu theo ngày', 'max' => $revMax, 'money' => true,  'line' => $revLine, 'area' => $revArea, 'gid' => 'areaGradient'],
        ['title' => 'Đơn hàng',  'sub' => 'Thống kê đơn hàng theo ngày',  'max' => $ordMax, 'money' => false, 'line' => $ordLine, 'area' => $ordArea, 'gid' => 'orderGradient'],
    ];
    foreach ($charts as $c): ?>
      <div class="chart-card">
        <div class="chart-header">
          <div><h3><?= $c['title'] ?></h3><p><?= $c['sub'] ?></p></div>
          <form method="get">
            <select name="days" onchange="this.form.submit()" aria-label="Số ngày">
              <?php foreach ([12, 7, 30] as $d): ?>
                <option value="<?= $d ?>" <?= $d === $days ? 'selected' : '' ?>><?= $d ?> ngày</option>
              <?php endforeach; ?>
            </select>
          </form>
        </div>
        <div class="chart">
          <div class="y-axis"><?= nhan_y($c['max'], $c['money']) ?></div>
          <div class="chart-area">
            <?php for ($i = 1; $i <= 6; $i++): ?><div class="grid-line line<?= $i ?>"></div><?php endfor; ?>
            <svg viewBox="0 0 1000 300" preserveAspectRatio="none">
              <defs>
                <linearGradient id="<?= $c['gid'] ?>" x1="0" y1="0" x2="0" y2="1">
                  <stop offset="0%" stop-color="#0C6B57" stop-opacity="0.30"/>
                  <stop offset="100%" stop-color="#0C6B57" stop-opacity="0"/>
                </linearGradient>
              </defs>
              <path d="<?= e($c['area']) ?>" fill="url(#<?= $c['gid'] ?>)"></path>
              <path d="<?= e($c['line']) ?>" fill="none" stroke="#0C6B57" stroke-width="5"></path>
            </svg>
            <div class="x-axis"><?= nhan_x($series['labels'], $stepLabel) ?></div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </section>

  <section class="products-card">
    <div class="products-header">
      <div><h3>Sản phẩm bán chạy</h3><p>Top sản phẩm có doanh số cao nhất</p></div>
      <a class="view-all" href="<?= url('admin/products.php') ?>" style="text-decoration:none;">Xem tất cả <i class="fa-solid fa-arrow-right"></i></a>
    </div>
    <table>
      <thead><tr><th>#</th><th>Tên sản phẩm</th><th>Số lượng bán</th><th>Doanh thu</th></tr></thead>
      <tbody>
      <?php if (!$top): ?>
        <tr><td colspan="4">Chưa có đơn hàng nào.</td></tr>
      <?php else: foreach ($top as $i => $p): ?>
        <tr>
          <td><span class="number <?= $rankClass[$i] ?? '' ?>"><?= $i + 1 ?></span></td>
          <td>
            <div class="product">
              <div class="book-icon"><i class="fa-solid fa-book"></i></div>
              <div><strong><?= e($p['ten_sanpham']) ?></strong><small>Mã SP: SP<?= str_pad((string)$p['sanpham_id'], 3, '0', STR_PAD_LEFT) ?></small></div>
            </div>
          </td>
          <td><?= number_format((int)$p['da_ban']) ?></td>
          <td><?= tien($p['doanh_thu']) ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </section>

  <section class="products-card" style="margin-top:22px;">
    <div class="products-header"><div><h3>Điểm đánh giá theo sách</h3><p>Trung bình số sao khách hàng đã chấm</p></div></div>
    <table>
      <thead><tr><th>Tên sách</th><th>Điểm TB</th><th>Lượt đánh giá</th></tr></thead>
      <tbody>
      <?php foreach ($ratings as $r): ?>
        <tr><td><?= e($r['ten_sanpham']) ?></td><td><?= $r['diem'] ?> ★</td><td><?= (int)$r['luot'] ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$ratings): ?><tr><td colspan="3">Chưa có đánh giá.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </section>
</div>
<?php cuoi_admin();
