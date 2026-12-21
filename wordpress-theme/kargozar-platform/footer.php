<?php
$kg_services_url = home_url('/?pagename=services');
?>
<footer class="kg-site-footer">
  <div class="kg-footer-inner">
    <div class="kg-footer-grid">
      <section class="kg-footer-column">
        <h2 class="kg-footer-title">خدمات و ماژول‌های کارگزار</h2>
        <ul class="kg-footer-links">
          <li><a href="<?php echo esc_url($kg_services_url . '#business-license'); ?>">اخذ جواز کسب صنفی</a></li>
          <li><a href="<?php echo esc_url($kg_services_url . '#company-registration'); ?>">ثبت شرکت با مسئولیت محدود</a></li>
          <li><a href="<?php echo esc_url($kg_services_url . '#logo-registration'); ?>">ثبت لوگو</a></li>
          <li><a href="<?php echo esc_url($kg_services_url . '#accounting'); ?>">حسابداری جامع</a></li>
          <li><a href="<?php echo esc_url($kg_services_url . '#payroll'); ?>">حقوق و دستمزد</a></li>
          <li><a href="<?php echo esc_url($kg_services_url . '#design-studio'); ?>">استودیو طراحی</a></li>
          <li><a href="<?php echo esc_url($kg_services_url . '#contracts'); ?>">مدیریت قراردادها</a></li>
        </ul>
      </section>

      <section class="kg-footer-column">
        <h2 class="kg-footer-title">لینک‌های مرتبط</h2>
        <ul class="kg-footer-links">
          <li><a href="https://mojavez.ir/" target="_blank" rel="noopener noreferrer">سامانه مجوزها</a></li>
          <li><a href="https://enamad.ir/" target="_blank" rel="noopener noreferrer">سامانه اینماد</a></li>
          <li><a href="https://otaghasnaftehran.ir/" target="_blank" rel="noopener noreferrer">سامانه اتاق اصناف تهران</a></li>
          <li><a href="https://epolice.ir/" target="_blank" rel="noopener noreferrer">سامانه پلیس اماکن</a></li>
          <li><a href="https://irsherkat.ssaa.ir/" target="_blank" rel="noopener noreferrer">سامانه ثبت شرکت‌ها</a></li>
          <li><a href="https://my.tax.gov.ir/" target="_blank" rel="noopener noreferrer">سامانه مؤدیان مالیاتی</a></li>
          <li><a href="https://my.gov.ir/" target="_blank" rel="noopener noreferrer">سامانه دولت هوشمند من</a></li>
        </ul>
      </section>

      <section class="kg-footer-column">
        <h2 class="kg-footer-title">کسب‌وکارها و مجموعه‌های ما</h2>
        <ul class="kg-footer-links">
          <li><a href="https://barakmod.ir/" target="_blank" rel="noopener noreferrer">باراک مد</a></li>
          <li><a href="https://kohanexir.ct.ws/" target="_blank" rel="noopener noreferrer">یگانه اکسیر کهن</a></li>
        </ul>
      </section>
    </div>

    <div class="kg-footer-social" aria-label="شبکه‌های اجتماعی کارگزار">
      <a href="https://www.instagram.com/kargozarr.ir/" target="_blank" rel="noopener noreferrer" aria-label="اینستاگرام کارگزار">
        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="17.5" cy="6.8" r="1.2" fill="currentColor"/></svg>
      </a>
      <a href="https://ble.ir/kargozarr" target="_blank" rel="noopener noreferrer" aria-label="بله کارگزار">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4.5h14a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-6l-4.5 3v-3H5a2 2 0 0 1-2-2v-9a2 2 0 0 1 2-2Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M7.5 9h9M7.5 12.5h6" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
      </a>
    </div>

    <p class="kg-footer-rights">کلیه حقوق مادی و معنوی این وب‌سایت و مطالب آن متعلق به مجموعه کارگزار است. استفاده از مطالب وب‌سایت با درج یا ذکر منبع مجاز است.</p>
    <div class="kg-footer-site"><a href="<?php echo esc_url(home_url('/')); ?>">kargozarr.ir</a></div>
  </div>
</footer>

<nav class="kg-bottom-nav" aria-label="صفحات اصلی سایت">
  <a href="<?php echo esc_url(home_url('/?pagename=account')); ?>" <?php echo is_page('account') ? 'aria-current="page"' : ''; ?>>حساب کاربری</a>
  <a href="<?php echo esc_url(home_url('/?pagename=services')); ?>" <?php echo is_page('services') ? 'aria-current="page"' : ''; ?>>خدمات</a>
  <a href="<?php echo esc_url(home_url('/?pagename=business-companion')); ?>" <?php echo is_page('business-companion') ? 'aria-current="page"' : ''; ?>>همراه کسب‌وکار</a>
  <a href="<?php echo esc_url(home_url('/?pagename=knowledge-media')); ?>" <?php echo is_page('knowledge-media') ? 'aria-current="page"' : ''; ?>>دانش و رسانه</a>
</nav>
<?php wp_footer(); ?>
</body>
</html>
