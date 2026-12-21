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
        <h3 class="kg-footer-title">دسترسی سریع</h3>
        <?php
        if (has_nav_menu('footer')) {
            wp_nav_menu(array('theme_location' => 'footer', 'container' => false, 'menu_class' => 'kg-footer-links', 'fallback_cb' => false));
        } else {
            echo '<ul class="kg-footer-links"><li><a href="' . esc_url(home_url('/#services')) . '">خدمات</a></li><li><a href="' . esc_url(home_url('/#modules')) . '">ماژول‌ها</a></li><li><a href="' . esc_url(home_url('/#growth')) . '">توسعه کسب‌وکار</a></li><li><a href="' . esc_url(home_url('/#contact')) . '">پشتیبانی و تماس</a></li></ul>';
        }
        ?>
      </div>
      <div>
        <h3 class="kg-footer-title">ارتباط با کارگزار</h3>
        <ul class="kg-footer-links">
          <li><a href="mailto:info@kargozarr.ir">info@kargozarr.ir</a></li>
          <li><a href="<?php echo esc_url(home_url('/#contact')); ?>">ثبت درخواست پشتیبانی</a></li>
          <li><a href="<?php echo esc_url(home_url('/#modules')); ?>">آشنایی با ماژول‌ها</a></li>
        </ul>
      </div>
    </div>
    <div class="kg-footer-bottom">
      <span>© <?php echo esc_html(wp_date('Y')); ?> کارگزار؛ تمامی حقوق محفوظ است.</span>
      <span>مجموعه خدمات اداری، تجاری و توسعه کسب‌وکار</span>
    </div>
  </div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
