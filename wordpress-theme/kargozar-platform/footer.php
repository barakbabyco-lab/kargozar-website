<?php
$kg_primary_blank_pages = array('account', 'services', 'business-companion', 'knowledge-media');
$kg_is_blank_primary_page = is_page($kg_primary_blank_pages);
if (!$kg_is_blank_primary_page) :
?>
<footer class="kg-site-footer">
  <div class="kg-container">
    <div class="kg-footer-grid">
      <div class="kg-footer-about">
        <a class="kg-brand" href="<?php echo esc_url(home_url('/')); ?>">
          <span class="kg-brand-mark" aria-hidden="true">ک</span><span>کارگزار</span>
        </a>
        <p>مجموعه خدمات اداری، تجاری و توسعه کسب‌وکار؛ بستری یکپارچه برای ساده‌سازی فرایندها و مدیریت هوشمند فعالیت‌های شما.</p>
      </div>
      <div>
        <h3 class="kg-footer-title">ارتباط با کارگزار</h3>
        <ul class="kg-footer-links">
          <li><a href="mailto:info@kargozarr.ir">info@kargozarr.ir</a></li>
          <li><a href="<?php echo esc_url(home_url('/support-contact/')); ?>">ثبت درخواست پشتیبانی</a></li>
        </ul>
      </div>
    </div>
    <div class="kg-footer-bottom">
      <span>© <?php echo esc_html(wp_date('Y')); ?> کارگزار؛ تمامی حقوق محفوظ است.</span>
      <span>مجموعه خدمات اداری، تجاری و توسعه کسب‌وکار</span>
    </div>
  </div>
</footer>
<?php endif; ?>
<nav class="kg-bottom-nav" aria-label="صفحات اصلی سایت">
  <a href="<?php echo esc_url(home_url('/?pagename=account')); ?>" <?php echo is_page('account') ? 'aria-current="page"' : ''; ?>>حساب کاربری</a>
  <a href="<?php echo esc_url(home_url('/?pagename=services')); ?>" <?php echo is_page('services') ? 'aria-current="page"' : ''; ?>>خدمات</a>
  <a href="<?php echo esc_url(home_url('/?pagename=business-companion')); ?>" <?php echo is_page('business-companion') ? 'aria-current="page"' : ''; ?>>همراه کسب‌وکار</a>
  <a href="<?php echo esc_url(home_url('/?pagename=knowledge-media')); ?>" <?php echo is_page('knowledge-media') ? 'aria-current="page"' : ''; ?>>دانش و رسانه</a>
</nav>
<?php wp_footer(); ?>
</body>
</html>
