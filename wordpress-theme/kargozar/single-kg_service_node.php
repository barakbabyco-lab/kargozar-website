<?php get_header(); ?>
<?php while(have_posts()): the_post(); $id=get_the_ID(); $source=get_post_meta($id,'kg_official_source_url',true); $image=get_post_meta($id,'kg_symbol_image',true); ?>
<nav class="kg-breadcrumb"><a href="<?php echo esc_url(home_url('/services/')); ?>">خدمات</a><span> / </span><?php the_title(); ?></nav>
<article class="kg-detail-page">
  <div class="kg-detail-symbol"><?php if($image): ?><img src="<?php echo esc_url($image); ?>" alt=""><?php else: ?><span>KG</span><?php endif; ?></div>
  <div class="kg-detail-content">
    <h1><?php the_title(); ?></h1>
    <div class="kg-detail-description"><?php the_content(); ?></div>
    <?php foreach(['kg_conditions'=>'شرایط و پیش‌نیازها','kg_documents'=>'مدارک موردنیاز','kg_steps'=>'مراحل دریافت','kg_cost_time'=>'هزینه و زمان','kg_issuer'=>'مرجع صادرکننده','kg_extra'=>'توضیحات تکمیلی'] as $key=>$label): $value=get_post_meta($id,$key,true); if($value): ?>
      <section class="kg-info-group"><h2><?php echo esc_html($label); ?></h2><div><?php echo nl2br(esc_html($value)); ?></div></section>
    <?php endif; endforeach; ?>
    <?php if($source): ?><p class="kg-source">منبع رسمی: <a href="<?php echo esc_url($source); ?>" target="_blank" rel="noopener"><?php echo esc_html(get_post_meta($id,'kg_official_source_name',true) ?: wp_parse_url($source,PHP_URL_HOST)); ?></a></p><?php endif; ?>
    <a class="kg-button kg-button-primary kg-order-button" href="tel:09360952800">ثبت سفارش و درخواست خدمت</a>
  </div>
</article>
<?php endwhile; ?>
<?php get_footer(); ?>
