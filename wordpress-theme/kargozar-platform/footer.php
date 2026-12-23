<?php
$kg_services_url = home_url('/?page_id=6');
$kg_permits_url = home_url('/?pagename=business-permits');
$kg_company_url = home_url('/?pagename=company-registration');
$kg_brand_url = home_url('/?pagename=brand-ip');
$kg_companion_url = home_url('/?pagename=business-companion');
$kg_accounting_url = home_url('/accounting/');
$kg_is_reference_page = is_front_page() || is_page(array('account', 'services', 'business-companion', 'knowledge-media'));
$kg_requested_footer_slug = isset($_GET['pagename']) && is_string($_GET['pagename']) ? sanitize_title(wp_unslash($_GET['pagename'])) : '';
$kg_is_light_footer_page = $kg_is_reference_page || is_page('identity-verification') || $kg_requested_footer_slug === 'identity-verification';
$kg_footer_class = $kg_is_light_footer_page ? 'kg-site-footer kg-site-footer-light' : 'kg-site-footer';
?>
<?php if ($kg_is_reference_page) : ?>
  <section class="kg-trust-strip" aria-label="نمادها و درگاه‌های پرداخت">
    <div class="kg-trust-strip-inner">
      <div class="kg-trust-badge kg-trust-enamad">
        <a referrerpolicy='origin' target='_blank' href='https://trustseal.enamad.ir/?id=9229128&Code=lDJ9AFNIlD0mBAhU1tj6opsCgwAA4eZa'><img referrerpolicy='origin' src='https://trustseal.enamad.ir/logo.aspx?id=9229128&Code=lDJ9AFNIlD0mBAhU1tj6opsCgwAA4eZa' alt='' style='cursor:pointer' code='lDJ9AFNIlD0mBAhU1tj6opsCgwAA4eZa'></a>
      </div>
      <div class="kg-trust-badge kg-trust-mojavez">
        <a href="https://mojavez.ir/" target="_blank" rel="noopener noreferrer" aria-label="درگاه ملی مجوزهای کشور">
          <img src="https://upload.wikimedia.org/wikipedia/commons/1/18/%D8%AF%D8%B1%DA%AF%D8%A7%D9%87_%D9%85%D9%84%DB%8C_%D9%85%D8%AC%D9%88%D8%B2%D9%87%D8%A7%DB%8C_%DA%A9%D8%B4%D9%88%D8%B1.jpg" alt="درگاه ملی مجوزهای کشور">
        </a>
      </div>
      <div class="kg-trust-badge kg-trust-ssaa-company">
        <a href="https://my.ssaa.ir/portal/company" target="_blank" rel="noopener noreferrer" aria-label="ثبت شرکت‌ها و مؤسسات غیرتجاری">
          <img src="https://logoyab.com/wp-content/uploads/2025/03/Land-Registry-Office-Logo.png" alt="نشان سازمان ثبت اسناد و املاک کشور">
        </a>
      </div>
      <div class="kg-trust-badge kg-trust-otagh">
        <a href="https://otaghasnaftehran.ir/" target="_blank" rel="noopener noreferrer" aria-label="اتاق اصناف تهران">
          <img src="https://otaghasnaftehran.ir/wp-content/uploads/2023/08/logo-black.png" alt="نشان اتاق اصناف تهران">
        </a>
      </div>
    </div>
  </section>
<?php endif; ?>
<?php if (!is_page(array('business-permits','trade-license','home-business-license','commercial-card','establishment-license','business-permits','brand-ip','company-registration','documents-certifications','banking-services','legal-contractual','internet-commercial','property-contracts','business-development','other-specialized-services'))) : ?>
<footer class="<?php echo esc_attr($kg_footer_class); ?>">

  <div class="kg-footer-inner">
    <div class="kg-footer-grid">
      <section class="kg-footer-column">
        <h2 class="kg-footer-title">دسترسی سریع</h2>
        <ul class="kg-footer-links">
          <li><a href="<?php echo esc_url($kg_permits_url); ?>">اخذ جواز کسب</a></li>
          <li><a href="<?php echo esc_url($kg_company_url); ?>">ثبت شرکت</a></li>
          <li><a href="<?php echo esc_url($kg_brand_url); ?>">ثبت لوگو</a></li>
          <li><a href="<?php echo esc_url($kg_accounting_url); ?>">حسابداری جامع</a></li>
          <li><a href="<?php echo esc_url($kg_companion_url . '#kg-payroll'); ?>">حقوق و دستمزد</a></li>
          <li><a href="<?php echo esc_url($kg_companion_url . '#kg-design-studio'); ?>">استودیو طراحی</a></li>
          <li><a href="<?php echo esc_url($kg_companion_url . '#kg-contract-management'); ?>">مدیریت قراردادها</a></li>
        </ul>
      </section>

      <section class="kg-footer-column">
        <h2 class="kg-footer-title">لینک‌های مرتبط</h2>
        <ul class="kg-footer-links">
          <li><a href="https://mojavez.ir/" target="_blank" rel="noopener noreferrer">سامانه مجوزها</a></li>
          <li><a href="https://enamad.ir/" target="_blank" rel="noopener noreferrer">سامانه اینماد</a></li>
          <li><a href="https://otaghasnaftehran.ir/" target="_blank" rel="noopener noreferrer">اتاق اصناف تهران</a></li>
          <li><a href="https://epolice.ir/" target="_blank" rel="noopener noreferrer">پلیس اماکن عمومی</a></li>
          <li><a href="https://irsherkat.ssaa.ir/" target="_blank" rel="noopener noreferrer">ثبت شرکت‌ها</a></li>
          <li><a href="https://my.tax.gov.ir/" target="_blank" rel="noopener noreferrer">مؤدیان مالیاتی</a></li>
          <li><a href="https://my.gov.ir/" target="_blank" rel="noopener noreferrer">سامانه دولت هوشمند من</a></li>
        </ul>
      </section>

      <section class="kg-footer-column">
        <h2 class="kg-footer-title">کسب‌وکارهای ما</h2>
        <ul class="kg-footer-links">
          <li><a href="https://barakmod.ir/" target="_blank" rel="noopener noreferrer">باراک مد</a></li>
          <li><a href="https://kohanexir.ct.ws/" target="_blank" rel="noopener noreferrer">یگانه اکسیر کهن</a></li>
        </ul>
      </section>
    </div>

    <div class="kg-footer-social" aria-label="شبکه‌های اجتماعی کارگزار">
      <span class="kg-social-icon" role="img" aria-label="اینستاگرام" title="اینستاگرام">
        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="1.9"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="1.9"/><circle cx="17.5" cy="6.8" r="1.2" fill="currentColor"/></svg>
      </span>
      <span class="kg-social-icon" role="img" aria-label="پینترست" title="پینترست">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2a10 10 0 0 0-3.64 19.31c-.02-.83 0-1.83.2-2.7l1.45-6.15s-.36-.72-.36-1.78c0-1.67.97-2.91 2.18-2.91 1.03 0 1.53.77 1.53 1.7 0 1.04-.66 2.6-1 4.04-.28 1.2.6 2.18 1.78 2.18 2.14 0 3.58-2.75 3.58-6.01 0-2.48-1.67-4.34-4.7-4.34-3.43 0-5.57 2.56-5.57 5.42 0 .99.29 1.69.74 2.23.21.25.24.35.16.64l-.23.93c-.08.3-.32.4-.59.29-1.64-.67-2.4-2.46-2.4-4.48 0-3.33 2.8-7.32 8.36-7.32 4.47 0 7.41 3.24 7.41 6.72 0 4.6-2.55 8.03-6.31 8.03-1.26 0-2.45-.68-2.86-1.45l-.82 3.28c-.25.95-.73 1.9-1.17 2.64A10 10 0 1 0 12 2Z"/></svg>
      </span>
      <span class="kg-social-icon" role="img" aria-label="بله" title="بله">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2.5a9.5 9.5 0 0 0-8.1 14.46L2.7 21l4.2-1.12A9.5 9.5 0 1 0 12 2.5Zm-4.1 6.2h8.2v1.8H7.9zm0 3.5h6.1V14H7.9z"/></svg>
      </span>
      <span class="kg-social-icon" role="img" aria-label="تلگرام" title="تلگرام">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M21.7 4.3 18.5 20c-.24 1.1-.88 1.37-1.78.86l-4.9-3.61-2.36 2.27c-.26.26-.48.48-.98.48l.35-4.98 9.07-8.2c.4-.35-.09-.55-.62-.2L6.07 13.8l-4.83-1.5c-1.05-.33-1.07-1.05.22-1.56L20.35 3.6c.87-.32 1.63.21 1.35.7Z"/></svg>
      </span>
      <span class="kg-social-icon" role="img" aria-label="یوتیوب" title="یوتیوب">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M23.5 6.2a3 3 0 0 0-2.1-2.12C19.55 3.56 12 3.56 12 3.56s-7.55 0-9.4.52A3 3 0 0 0 .5 6.2 31.3 31.3 0 0 0 0 12a31.3 31.3 0 0 0 .5 5.8 3 3 0 0 0 2.1 2.12c1.85.52 9.4.52 9.4.52s7.55 0 9.4-.52a3 3 0 0 0 2.1-2.12A31.3 31.3 0 0 0 24 12a31.3 31.3 0 0 0-.5-5.8ZM9.55 15.6V8.4L15.8 12z"/></svg>
      </span>
      <span class="kg-social-icon kg-social-aparat" role="img" aria-label="آپارات" title="آپارات">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2.2a9.8 9.8 0 1 0 9.8 9.8A9.81 9.81 0 0 0 12 2.2Zm-2.1 5.2 7.1 4.1-7.1 4.1z"/><circle cx="5" cy="5" r="1.2" fill="currentColor"/><circle cx="19" cy="5" r="1.2" fill="currentColor"/></svg>
      </span>
    </div>

    <div class="kg-footer-rights">
      <p>تمامی حقوق مادی و معنوی این وب‌سایت و محتوای منتشرشده در آن متعلق به مجموعه کارگزار است.</p>
      <p>استفاده از مطالب وب‌سایت با درج یا ذکر منبع مجاز است.</p>
    </div>
    <div class="kg-footer-site"><a href="<?php echo esc_url(home_url('/')); ?>">www.kargozarr.ir</a></div>
  </div>
</footer>
<?php endif; ?>

<!-- Primary destinations are pinned to the verified WordPress page IDs 5–8. -->
<?php if (!is_page(array('business-permits','brand-ip','company-registration','documents-certifications','banking-services','legal-contractual','internet-commercial','property-contracts','business-development','other-specialized-services'))) : ?>
<nav class="kg-bottom-nav" aria-label="صفحات اصلی سایت">
  <a href="<?php echo esc_url(home_url('/?page_id=5')); ?>" <?php echo (is_page(5) || (isset($_GET['page_id']) && (int) $_GET['page_id'] === 5)) ? 'aria-current="page"' : ''; ?>>حساب کاربری</a>
  <a href="<?php echo esc_url(home_url('/?page_id=6')); ?>" <?php echo (is_page(6) || (isset($_GET['page_id']) && (int) $_GET['page_id'] === 6)) ? 'aria-current="page"' : ''; ?>>خدمات</a>
  <a href="<?php echo esc_url(home_url('/?page_id=7')); ?>" <?php echo (is_page(7) || (isset($_GET['page_id']) && (int) $_GET['page_id'] === 7)) ? 'aria-current="page"' : ''; ?>>همراه کسب‌وکار</a>
  <a href="<?php echo esc_url(home_url('/?page_id=8')); ?>" <?php echo (is_page(8) || (isset($_GET['page_id']) && (int) $_GET['page_id'] === 8)) ? 'aria-current="page"' : ''; ?>>دانش و رسانه</a>
</nav>
<?php endif; ?>
<?php wp_footer(); ?>
</body>
</html>
