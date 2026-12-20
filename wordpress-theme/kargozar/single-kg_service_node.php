<?php get_header(); ?>
<?php while(have_posts()): the_post(); $id=get_the_ID(); $source=get_post_meta($id,'kg_official_source_url',true); $image=get_post_meta($id,'kg_symbol_image',true); $verified=get_post_meta($id,'kg_official_verified',true)==='1'; ?>
<?php $ancestors=array_reverse(get_post_ancestors($id)); ?>
<nav class="kg-breadcrumb" aria-label="مسیر صفحه">
  <a href="<?php echo esc_url(kargozar_page_link('services')); ?>">خدمات</a>
  <?php foreach($ancestors as $ancestor): ?><span aria-hidden="true"> / </span><a href="<?php echo esc_url(get_permalink($ancestor)); ?>"><?php echo esc_html(get_the_title($ancestor)); ?></a><?php endforeach; ?>
  <span aria-hidden="true"> / </span><span><?php the_title(); ?></span>
</nav>
<article class="kg-detail-page">
  <div class="kg-detail-symbol">
    <?php if($image): ?><img src="<?php echo esc_url($image); ?>" alt="نماد خدمت <?php echo esc_attr(get_the_title()); ?>">
    <?php else: ?><img src="<?php echo esc_url(KARGOZAR_URI.'/assets/images/service-symbol.svg'); ?>" alt="" aria-hidden="true"><?php endif; ?>
  </div>
  <div class="kg-detail-content">
    <h1><?php the_title(); ?></h1>
    <?php if($verified): ?><p class="kg-verified-label">اطلاعات این خدمت با مرجع رسمی تطبیق داده شده است.</p><?php else: ?><p class="kg-unverified-label">اطلاعات اختصاصی این گزینه هنوز از صفحه رسمی همان خدمت بررسی و تأیید نشده است.</p><?php endif; ?>
    <div class="kg-detail-description"><?php the_content(); ?></div>
    <?php $has_official_data=false; foreach(['kg_conditions','kg_documents','kg_steps','kg_cost_time','kg_issuer','kg_extra'] as $check_key){ if(get_post_meta($id,$check_key,true)){$has_official_data=true;break;} } ?>
    <?php if(!$has_official_data): ?>
      <div class="kg-data-pending" role="note">شرایط، مدارک، مراحل، هزینه و زمان صدور تا زمان بررسی صفحه رسمی همین خدمت منتشر نمی‌شوند. برای دریافت راهنمایی و ثبت درخواست با کارگزار در ارتباط باشید.</div>
    <?php endif; ?>
    <?php foreach(['kg_conditions'=>'شرایط و پیش‌نیازها','kg_documents'=>'مدارک موردنیاز','kg_steps'=>'مراحل دریافت','kg_cost_time'=>'هزینه و زمان','kg_issuer'=>'مرجع صادرکننده','kg_extra'=>'توضیحات تکمیلی'] as $key=>$label): $value=get_post_meta($id,$key,true); if($value): ?>
      <section class="kg-info-group"><h2><?php echo esc_html($label); ?></h2><div><?php echo nl2br(esc_html($value)); ?></div></section>
    <?php endif; endforeach; ?>
    <?php $license_id=get_post_meta($id,'kg_official_license_id',true); $checked_at=get_post_meta($id,'kg_official_checked_at',true); ?>
    <?php if($source): ?>
      <p class="kg-source"><?php echo $verified?'صفحه رسمی بررسی‌شده:':'مرجع مرتبط (تأیید اختصاصی در انتظار بررسی):'; ?> <a href="<?php echo esc_url($source); ?>" target="_blank" rel="noopener"><?php echo esc_html(get_post_meta($id,'kg_official_source_name',true) ?: wp_parse_url($source,PHP_URL_HOST)); ?></a></p>
    <?php else: ?><p class="kg-source kg-source-pending">پیوند مرجع رسمی اختصاصی این خدمت هنوز ثبت نشده است.</p><?php endif; ?>
    <?php if($verified && $license_id): ?><p class="kg-source">شناسه رسمی مجوز: <strong><?php echo esc_html($license_id); ?></strong></p><?php endif; ?>
    <?php if($verified && $checked_at): ?><p class="kg-source">آخرین بررسی: <?php echo esc_html($checked_at); ?></p><?php endif; ?>
    <a class="kg-button kg-button-primary kg-order-button" href="<?php echo esc_url(add_query_arg('service_id',$id,kargozar_page_link('account'))); ?>">ثبت درخواست این خدمت</a>
  </div>
</article>
<?php endwhile; ?>
<?php get_footer(); ?>