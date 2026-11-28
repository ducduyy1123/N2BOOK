<?php
// Header khách hàng dùng chung cho MỌI trang người dùng (header_khach())
$hdrName   = da_dang_nhap() ? ten_user() : '';
$hdrLetter = $hdrName !== '' ? mb_strtoupper(mb_substr(trim($hdrName), 0, 1, 'UTF-8'), 'UTF-8') : '';
$hdrAvatar = da_dang_nhap() ? anh_avatar(($_SESSION['avatar'] ?? null)) : null;
$hdrCart   = da_dang_nhap() ? $db->DemGioHang(id_user()) : 0;
?>
<header class="site-header">
  <div class="header-container container">
    <a href="<?= url('index.php') ?>" class="logo"><span class="logo-text">N2BOOK</span></a>

    <form class="search-box" action="<?= url('products.php') ?>" method="GET">
      <input type="text" placeholder="Tìm tên sách, tác giả..." name="q" value="<?= e($_GET['q'] ?? '') ?>" aria-label="Tìm tên sách, tác giả">
      <button type="submit" aria-label="Tìm kiếm"><i class="fa-solid fa-magnifying-glass"></i></button>
    </form>

    <div class="header-user-actions">
      <a href="<?= url('cart.php') ?>" class="cart-btn">
        <i class="fa-solid fa-cart-shopping"></i>
        <span>Giỏ hàng</span>
        <?php if ($hdrCart > 0): ?><span class="cart-badge"><?= $hdrCart ?></span><?php endif; ?>
      </a>

      <?php if (da_dang_nhap()): ?>
        <a href="<?= url('profile.php') ?>" class="user-menu-btn">
          <span class="header-avatar"><?php if ($hdrAvatar): ?><img src="<?= e($hdrAvatar) ?>" alt="" style="width:100%;height:100%;border-radius:50%;object-fit:cover;"><?php else: ?><?= e($hdrLetter) ?><?php endif; ?></span>
          <span class="header-username"><?= e($hdrName) ?></span>
          <i class="fa-solid fa-chevron-right arrow-icon"></i>
        </a>
      <?php else: ?>
        <a href="<?= url('login.php') ?>" class="user-menu-btn">
          <span class="header-avatar"><i class="fa-regular fa-user"></i></span> <!--hình người-->
          <span class="header-username">Đăng nhập</span>
        </a>
      <?php endif; ?>
    </div>
  </div>
</header>
