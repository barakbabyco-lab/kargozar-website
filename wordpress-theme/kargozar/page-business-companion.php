<?php get_header(); ?>
<section class="kg-page-heading"><span class="kg-eyebrow">راهکارهای رشد و مدیریت کسب‌وکار</span><h1>همراه کسب‌وکار</h1><p>ابزارها و خدمات یکپارچه برای مدیریت و توسعه کسب‌وکار</p></section>
<section class="kg-companion-hero"><div><span>راهکارهای هوشمند کارگزار</span><strong>مدیریت یکپارچه کسب‌وکار</strong><small>حسابداری، منابع انسانی، ارتباط با مشتریان و مدیریت عملیات</small></div><div class="kg-screen-stack"><i></i><i></i><i></i></div></section>
<section class="kg-module-grid">
<?php $items=['استودیو طراحی کارگزار','نرم‌افزار حسابداری جامع کارگزار','نرم‌افزار مدیریت مشتریان (CRM)','نرم‌افزار حقوق و دستمزد','نرم‌افزار مدیریت قراردادها','شناسنامه محصول','صندوق فروشگاهی','بازاریابی و تبلیغات','پکیج‌های تخصصی کارگزار']; foreach($items as $i=>$item): ?>
<a class="kg-module-card" href="<?php echo esc_url(kargozar_page_link('business-companion/'.['design-studio','accounting','crm','payroll','contracts','product-profile','pos','marketing','specialized-packages'][$i])); ?>"><span class="kg-module-index"><?php echo esc_html(sprintf('%02d',$i+1)); ?></span><strong><?php echo esc_html($item); ?></strong><b>←</b></a>
<?php endforeach; ?>
</section>
<?php get_footer(); ?>
