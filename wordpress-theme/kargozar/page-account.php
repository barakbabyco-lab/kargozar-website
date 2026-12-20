<?php get_header(); ?>
<section class="kg-page-heading"><span class="kg-eyebrow">فضای اختصاصی مشتری</span><h1><?php echo is_user_logged_in() ? esc_html(wp_get_current_user()->display_name) : 'حساب کاربری من'; ?></h1><p>مدیریت اطلاعات، مدارک، درخواست‌ها و پیام‌های شما</p></section>
<section class="kg-account-grid">
<?php
$groups=[
['اطلاعات کاربری',['مشخصات فردی','اطلاعات تماس و نشانی']],
['مدارک و مستندات',['کارت ملی','شناسنامه','رسید کارت ملی','مدارک مالکیت','سایر مدارک']],
['سطح کاربری و احراز هویت',['تأیید شماره موبایل','احراز کد ملی','احراز کدپستی','احراز هویت تصویری']],
['سرویس‌ها و خدمات من',['مجوزهای دریافتی','مدارک ثبتی','سرویس‌های فعال','درخواست‌های من']],
['ارسال پیام',['ایمیل','بازوی رسمی بله','ثبت تیکت']],
['صندوق پیام‌های من',[]],
['خروج از حساب کاربری',[]]
];
foreach($groups as $i=>$group): ?>
<section class="kg-account-card"><h2><?php echo esc_html($group[0]); ?></h2><?php if($group[1]): ?><div class="kg-account-subgrid"><?php foreach($group[1] as $sub): ?><button type="button" class="kg-account-subitem"><?php echo esc_html($sub); ?></button><?php endforeach; ?></div><?php else: ?><button type="button" class="kg-account-subitem"><?php echo $i===5?'مشاهده صندوق پیام‌ها':'خروج از حساب'; ?></button><?php endif; ?></section>
<?php endforeach; ?>
</section>
<?php get_footer(); ?>
