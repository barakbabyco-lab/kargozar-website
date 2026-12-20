<?php
get_header();

function kargozar_render_service_options($parent_id=0,$depth=0,$selected_id=0) {
    $items=get_posts([
        'post_type'=>'kg_service_node','post_status'=>'publish','post_parent'=>$parent_id,
        'numberposts'=>-1,'orderby'=>'menu_order ID','order'=>'ASC'
    ]);
    foreach($items as $item) {
        echo '<option value="'.esc_attr($item->ID).'" '.selected((int)$selected_id,(int)$item->ID,false).'>'.esc_html(str_repeat('— ',$depth).$item->post_title).'</option>';
        kargozar_render_service_options($item->ID,$depth+1,$selected_id);
    }
}
$notice=isset($_GET['kg_notice'])?sanitize_key(wp_unslash($_GET['kg_notice'])):'';
$avatar_initial='ک';
if (is_user_logged_in()) {
    $display_name=wp_get_current_user()->display_name;
    if (preg_match('/^./u',$display_name,$initial_match)) $avatar_initial=$initial_match[0];
}
$selected_service=isset($_GET['service_id'])?absint($_GET['service_id']):0;
$notice_messages=[
    'profile-saved'=>'اطلاعات حساب کاربری به‌روزرسانی شد.',
    'request-sent'=>'درخواست شما ثبت شد و پس از بررسی در همین صفحه قابل پیگیری است.',
    'logged-out'=>'از حساب کاربری خارج شدید.',
    'invalid-phone'=>'شماره تماس واردشده معتبر نیست.',
    'invalid-service'=>'خدمت انتخاب‌شده معتبر نیست. لطفاً دوباره انتخاب کنید.',
    'incomplete-request'=>'عنوان یا شرح درخواست کامل نیست.',
    'request-error'=>'ثبت درخواست با خطا مواجه شد. دوباره تلاش کنید.'
];
?>
<section class="kg-page-heading">
  <span class="kg-eyebrow">فضای اختصاصی مشتری</span>
  <h1><?php echo is_user_logged_in()?esc_html(wp_get_current_user()->display_name):'حساب کاربری من'; ?></h1>
  <p>اطلاعات حساب، درخواست‌های خدمات و پیام‌های پشتیبانی شما</p>
</section>
<?php if($notice && isset($notice_messages[$notice])): ?>
  <div class="kg-account-notice" role="status"><?php echo esc_html($notice_messages[$notice]); ?></div>
<?php endif; ?>

<?php if(!is_user_logged_in()): ?>
<section class="kg-login-panel">
  <div><h2>ورود به حساب کاربری</h2><p>برای مشاهده درخواست‌ها و پیام‌های خود وارد حساب کاربری شوید.</p></div>
  <?php wp_login_form(['echo'=>true,'redirect'=>kargozar_page_link('account'),'remember'=>true,'label_username'=>'نام کاربری یا ایمیل','label_password'=>'گذرواژه','label_remember'=>'مرا به خاطر بسپار','label_log_in'=>'ورود به حساب']); ?>
  <a class="kg-lost-password" href="<?php echo esc_url(wp_lostpassword_url(kargozar_page_link('account'))); ?>">گذرواژه را فراموش کرده‌اید؟</a>
  <?php if(get_option('users_can_register')): ?><a class="kg-register-link" href="<?php echo esc_url(wp_registration_url()); ?>">ایجاد حساب کاربری جدید</a><?php endif; ?>
  <p class="kg-account-security-note">ورود این نسخه از سازوکار استاندارد حساب کاربری وردپرس استفاده می‌کند. ورود با رمز یک‌بارمصرف تا زمان اتصال و آزمایش سرویس پیامکی فعال نیست.</p>
</section>
<?php else:
$user=wp_get_current_user();
$requests=get_posts(['post_type'=>'kg_customer_request','post_status'=>['pending','publish','draft','private'],'author'=>$user->ID,'numberposts'=>30,'orderby'=>'date','order'=>'DESC']);
$messages=get_posts(['post_type'=>'kg_customer_message','post_status'=>'publish','numberposts'=>30,'orderby'=>'date','order'=>'DESC','meta_query'=>[['key'=>'kg_recipient_user_id','value'=>(string)$user->ID,'compare'=>'=']]]);
?>
<section class="kg-account-profile">
  <div class="kg-account-profile-head"><div><span class="kg-eyebrow">مشخصات مشتری</span><h2><?php echo esc_html($user->display_name); ?></h2><small><?php echo esc_html($user->user_email); ?></small></div><span class="kg-account-avatar" aria-hidden="true"><?php echo esc_html($avatar_initial); ?></span></div>
  <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="kg-profile-form">
    <input type="hidden" name="action" value="kg_profile_update"><?php wp_nonce_field('kg_profile_update'); ?>
    <label>نام<input type="text" name="first_name" value="<?php echo esc_attr(get_user_meta($user->ID,'first_name',true)); ?>" autocomplete="given-name" required></label>
    <label>نام خانوادگی<input type="text" name="last_name" value="<?php echo esc_attr(get_user_meta($user->ID,'last_name',true)); ?>" autocomplete="family-name" required></label>
    <label>شماره تماس<input type="tel" name="kg_phone" value="<?php echo esc_attr(get_user_meta($user->ID,'kg_phone',true)); ?>" autocomplete="tel" dir="ltr"></label>
    <button class="kg-button kg-button-primary" type="submit">ذخیره اطلاعات</button>
  </form>
</section>

<section class="kg-customer-request-panel">
  <div class="kg-account-section-heading"><div><h2>ثبت درخواست جدید</h2><p>خدمت موردنظر را انتخاب و شرح درخواست را ثبت کنید.</p></div><a href="<?php echo esc_url(kargozar_page_link('services')); ?>">مشاهده فهرست خدمات ←</a></div>
  <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="kg-request-form">
    <input type="hidden" name="action" value="kg_customer_request"><?php wp_nonce_field('kg_customer_request'); ?>
    <label>انتخاب خدمت<select name="kg_service_id" required><option value="">انتخاب کنید</option><?php kargozar_render_service_options(0,0,$selected_service); ?></select></label>
    <label>عنوان درخواست<input type="text" name="kg_request_subject" maxlength="160" required placeholder="موضوع درخواست را بنویسید"></label>
    <label>شرح درخواست<textarea name="kg_request_details" rows="5" minlength="10" required placeholder="جزئیات موردنیاز برای بررسی درخواست را توضیح دهید."></textarea></label>
    <button class="kg-button kg-button-primary" type="submit">ثبت و ارسال درخواست</button>
  </form>
  <div class="kg-document-privacy-note"><strong>مدارک هویتی و اسناد شخصی:</strong> در این نسخه امکان بارگذاری امن و خصوصی فایل هنوز فعال نشده است. لطفاً تصویر کارت ملی، شناسنامه یا اسناد محرمانه را در شرح درخواست وارد یا از طریق فرم عمومی ارسال نکنید. بخش بارگذاری پس از پیاده‌سازی فضای ذخیره‌سازی خصوصی و کنترل دسترسی فعال می‌شود.</div>
</section>

<section class="kg-account-lists">
  <div class="kg-customer-list-panel">
    <div class="kg-account-section-heading"><h2>درخواست‌های من</h2><span><?php echo esc_html(count($requests)); ?> مورد</span></div>
    <?php if($requests): ?><div class="kg-customer-list"><?php foreach($requests as $request):
      $response=get_post_meta($request->ID,'kg_admin_response',true);
      $status=$response?'پاسخ کارگزار ثبت شده':($request->post_status==='pending'?'در انتظار بررسی':'در حال بررسی');
      ?>
      <article class="kg-customer-list-item"><div><strong><?php echo esc_html($request->post_title); ?></strong><small><?php echo esc_html(get_post_meta($request->ID,'kg_requested_service_title',true)); ?> · <?php echo esc_html(get_the_date('Y/m/d',$request)); ?></small></div><span class="kg-request-status"><?php echo esc_html($status); ?></span><p><?php echo esc_html(wp_trim_words(wp_strip_all_tags($request->post_content),22)); ?></p><?php if($response): ?><div class="kg-staff-response"><strong>پاسخ کارگزار</strong><p><?php echo nl2br(esc_html($response)); ?></p></div><?php endif; ?></article>
    <?php endforeach; ?></div><?php else: ?><p class="kg-empty-state">هنوز درخواستی ثبت نکرده‌اید.</p><?php endif; ?>
  </div>
  <div class="kg-customer-list-panel">
    <div class="kg-account-section-heading"><h2>صندوق پیام‌های من</h2><span><?php echo esc_html(count($messages)); ?> پیام</span></div>
    <?php if($messages): ?><div class="kg-customer-list"><?php foreach($messages as $message): ?>
      <article class="kg-customer-message"><strong><?php echo esc_html($message->post_title); ?></strong><small><?php echo esc_html(get_the_date('Y/m/d',$message)); ?></small><div><?php echo wp_kses_post(wpautop($message->post_content)); ?></div></article>
    <?php endforeach; ?></div><?php else: ?><p class="kg-empty-state">پیام جدیدی برای شما ثبت نشده است.</p><?php endif; ?>
  </div>
</section>
<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="kg-logout-form">
  <input type="hidden" name="action" value="kg_customer_logout"><?php wp_nonce_field('kg_customer_logout'); ?>
  <button type="submit" class="kg-button kg-button-ghost">خروج از حساب کاربری</button>
</form>
<?php endif; ?>
<?php get_footer(); ?>