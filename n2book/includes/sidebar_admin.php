<?php
// Sidebar admin dùng chung. $active được dau_admin() truyền vào qua biến cục bộ.
$menu = array(
    'dashboard'  => array('dashboard.php',  'fa-chart-pie',     'Dashboard'),
    'users'      => array('users.php',      'fa-user-group',    'Quản lý người dùng'),
    'products'   => array('products.php',   'fa-box-archive',   'Quản lý sản phẩm'),
    'orders'     => array('orders.php',     'fa-cart-shopping', 'Quản lý đơn hàng'),
    'vouchers'   => array('vouchers.php',   'fa-ticket',        'Quản lý voucher'),
    'categories' => array('categories.php', 'fa-list-check',    'Quản lý danh mục'),
    'reports'    => array('reports.php',    'fa-chart-line',    'Báo cáo & Thống kê'),
);
?>
<aside class="sidebar">
  <h2 class="sidebar-title">DANH MỤC QUẢN LÝ</h2>
  <nav class="sidebar-nav">
    <?php foreach ($menu as $key => $m): list($file, $icon, $label) = $m; ?>
      <a href="<?= url('admin/' . $file) ?>" class="nav-link<?= $key === $active ? ' active' : '' ?>">
        <i class="fa-solid <?= $icon ?> nav-icon"></i><span><?= e($label) ?></span>
      </a>
    <?php endforeach; ?>
  </nav>
</aside>
