<?php
// Nút thao tác cho 1 đơn của khách. Cần biến $order (1 dòng bảng donhang).
// Dùng ở profile.php và order-success.php
?>
<div class="order-actions">
  <?php if (can_tt_online($order)): ?>
    <a class="btn-green" href="<?= url('payment.php?id=' . (int)$order['donhang_id']) ?>"><i class="fa-solid fa-credit-card"></i> Thanh toán ngay</a>
  <?php endif; ?>

  <?php if (khach_huy_duoc($order)): ?>
    <form class="cancel-form" method="POST" action="<?= url('profile.php') ?>"
          onsubmit="return confirm('Bạn chắc chắn muốn hủy đơn <?= e($order['ma_donhang']) ?>?');">
      <input type="hidden" name="action" value="cancel_order">
      <input type="hidden" name="order_id" value="<?= (int)$order['donhang_id'] ?>">
      <select name="reason" aria-label="Lý do hủy">
        <option value="Đổi ý, không muốn mua nữa">Đổi ý, không muốn mua nữa</option>
        <option value="Đặt nhầm sản phẩm / số lượng">Đặt nhầm sản phẩm / số lượng</option>
        <option value="Muốn đổi địa chỉ hoặc thông tin nhận hàng">Muốn đổi địa chỉ / thông tin nhận hàng</option>
        <option value="Tìm được giá tốt hơn">Tìm được giá tốt hơn</option>
        <option value="Lý do khác">Lý do khác</option>
      </select>
      <button class="btn-danger" type="submit"><i class="fa-regular fa-circle-xmark"></i> Hủy đơn</button>
    </form>
  <?php endif; ?>

  <?php if ($order['trangthai_donhang'] === 'DaHuy'): ?>
    <small class="tag-muted">
      Đã hủy<?= $order['ngay_huy'] ? ' lúc ' . ngay($order['ngay_huy']) : '' ?>
      <?= $order['ly_do_huy'] ? '· ' . e($order['ly_do_huy']) : '' ?>
      <?php if ((int)$order['hoan_tien'] === 1): ?> · <strong>Đang chờ shop hoàn tiền</strong><?php endif; ?>
      <?php if ((int)$order['hoan_tien'] === 2): ?> · <strong>Đã hoàn tiền</strong><?php endif; ?>
    </small>
  <?php elseif (!khach_huy_duoc($order)): ?>
    <small class="tag-muted">Đơn đã giao cho đơn vị vận chuyển nên không thể hủy. Cần hỗ trợ vui lòng liên hệ shop.</small>
  <?php endif; ?>
</div>
