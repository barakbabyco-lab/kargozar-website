<?php
$kg_services_url = home_url('/#kg-services-title');
$kg_permits_url = home_url('/#kg-services-title');
$kg_company_url = home_url('/#kg-services-title');
$kg_brand_url = home_url('/#kg-services-title');
$kg_companion_url = home_url('/');
$kg_accounting_url = home_url('/#kg-modules-title');
$kg_is_reference_page = is_front_page() || is_page(array('account', 'services', 'business-companion', 'knowledge-media'));
$kg_requested_footer_slug = isset($_GET['pagename']) && is_string($_GET['pagename']) ? sanitize_title(wp_unslash($_GET['pagename'])) : '';
$kg_is_light_footer_page = false; // Use the black site-wide footer.
$kg_footer_class = $kg_is_light_footer_page ? 'kg-site-footer kg-site-footer-light' : 'kg-site-footer';
?>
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
          <li><a href="<?php echo esc_url(home_url('/#kg-modules-title')); ?>">حقوق و دستمزد</a></li>
          <li><a href="<?php echo esc_url(home_url('/#kg-design-studio-title')); ?>">استودیو طراحی</a></li>
          <li><a href="<?php echo esc_url(home_url('/#kg-modules-title')); ?>">مدیریت قراردادها</a></li>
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
          <li><a href="<?php echo esc_url(home_url('/shop/')); ?>">فروشگاه</a></li>
        </ul>
      </section>
    </div>



    <div class="kg-trust-logos" aria-label="نمادها و نشان‌های کارگزار">
      <span class="kg-trust-logo kg-trust-logo-enamad"><a referrerpolicy="origin" target="_blank" rel="noopener noreferrer" href="https://trustseal.enamad.ir/?id=9229128&amp;Code=lDJ9AFNIlD0mBAhU1tj6opsCgwAA4eZa"><img referrerpolicy="origin" src="https://trustseal.enamad.ir/logo.aspx?id=9229128&amp;Code=lDJ9AFNIlD0mBAhU1tj6opsCgwAA4eZa" alt="نماد اعتماد الکترونیکی اینماد" loading="lazy" decoding="async" style="max-width:54px;max-height:60px;cursor:pointer" code="lDJ9AFNIlD0mBAhU1tj6opsCgwAA4eZa"></a></span>
      <span class="kg-trust-logo kg-trust-logo-mojavez"><a href="https://mojavez.ir/" target="_blank" rel="noopener noreferrer"><img src="https://kargozarr.ir/wp-content/uploads/2026/12/mojavez-national-portal.jpg" alt="لوگوی درگاه ملی مجوزهای کشور" loading="lazy" decoding="async"></a></span>
      <span class="kg-trust-logo kg-trust-logo-payment"><a onclick="window.open(&quot;https://panel.aqayepardakht.ir/trustGateway/111259&quot;,null,&quot;width=400, height=600, scrollbars=no, resizable=no&quot;)" href="javascript:void(0)" referrerpolicy="strict-origin-when-cross-origin" title="پرداخت امن آقای پرداخت"><img style="border-radius: 0px;margin-right: 10px;" src="https://cdn.aqayepardakht.ir/trustlogo/1.svg" alt="پرداخت امن آقای پرداخت"></a></span>
      <span class="kg-trust-logo kg-trust-logo-kargozar"><img src="https://kargozarr.ir/wp-content/uploads/2026/12/kargozar-logo-512x512-1.png" alt="لوگوی کارگزار" loading="lazy" decoding="async"></span>
     </div>

    <div class="kg-footer-rights">
      <p>تمامی حقوق مادی و معنوی این وب‌سایت و محتوای منتشرشده در آن متعلق به مجموعه کارگزار است.</p>
      <p>استفاده از مطالب وب‌سایت با درج یا ذکر منبع مجاز است.</p>
    </div>
    <div class="kg-footer-site"><a href="<?php echo esc_url(home_url('/')); ?>">www.kargozarr.ir</a></div>
  </div>
</footer>
<?php endif; ?>

<?php wp_footer(); ?>
</body>
</html>
