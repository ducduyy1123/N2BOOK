<footer class="site-footer">
  <div class="container footer-grid">
    <div>
      <strong class="footer-logo">N2BOOK</strong>
      <p>Nhà sách trực tuyến: văn học, kinh tế, kỹ năng và nhiều đầu sách khác.</p>
    </div>
    <div>
      <strong>Chính sách</strong>
      <p>Miễn phí vận chuyển cho đơn từ <?= number_format(FREESHIP_FROM, 0, ',', '.') ?>đ.<br>
         Hủy đơn miễn phí khi đơn chưa giao cho đơn vị vận chuyển.</p>
    </div>
    <div>
      <strong>Liên hệ</strong>
      <p>Hotline: <?= e(EWALLET_NUMBER) ?><br>Email: admin@n2book.com</p>
    </div>
  </div>
  <div class="footer-copy">© <?= date('Y') ?> N2BOOK. Đồ án môn Công nghệ thông tin.</div>
</footer>
