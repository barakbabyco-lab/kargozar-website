<?php get_header(); ?>
<?php while(have_posts()): the_post(); ?>
<section class="kg-page-heading"><span class="kg-eyebrow">کارگزار</span><h1><?php the_title(); ?></h1><?php if(has_excerpt()): ?><p><?php the_excerpt(); ?></p><?php endif; ?></section>
<?php if(is_page('services')): ?>
<section class="kg-tree-wrap"><div class="kg-tree-intro"><h2>انتخاب خدمت</h2><p>دسته موردنظر را انتخاب کنید تا گزینه‌های مرحله بعد نمایش داده شوند.</p></div>
<div class="kg-catalog-disclaimer" role="note"><strong>توضیح درباره اطلاعات مجوزها:</strong> دسته‌بندی این صفحه برای راهنمایی و انتخاب اولیه خدمات کارگزار است و به‌تنهایی بیانگر عنوان رسمی یا شرایط قانونی مجوز نیست. عنوان، شناسه، شرایط، مدارک، هزینه و زمان هر مجوز فقط پس از تطبیق صفحه اختصاصی همان مجوز در <a href="https://mojavez.ir" target="_blank" rel="noopener">درگاه ملی مجوزهای کشور</a> تأیید و منتشر می‌شود. موارد بررسی‌نشده به‌عنوان اطلاعات قطعی معرفی نمی‌شوند.</div>
<div class="kg-service-tree" data-service-tree>
<?php
$roots=get_posts(['post_type'=>'kg_service_node','post_parent'=>0,'numberposts'=>-1,'orderby'=>'menu_order ID','order'=>'ASC']);
foreach($roots as $index=>$root): ?>
<button id="service-<?php echo esc_attr($index+1); ?>" class="kg-tree-option" type="button" data-node="<?php echo esc_attr($root->ID); ?>" data-children="<?php echo esc_attr(wp_json_encode(kargozar_children_data($root->ID))); ?>"><span><?php echo esc_html($root->post_title); ?></span><b>←</b></button>
<?php endforeach; ?>
<div class="kg-tree-next" aria-live="polite"></div><div class="kg-service-detail" hidden></div>
</div></section>
<?php else: ?><article class="kg-page-content"><?php the_content(); ?></article><?php endif; ?>
<?php endwhile; ?>
<?php get_footer(); ?>
<?php
function kargozar_children_data($parent_id) {
  $children=get_posts(['post_type'=>'kg_service_node','post_parent'=>$parent_id,'numberposts'=>-1,'orderby'=>'menu_order ID','order'=>'ASC']);
  $out=[];
  foreach($children as $child) {
    $grand=get_posts(['post_type'=>'kg_service_node','post_parent'=>$child->ID,'numberposts'=>-1,'orderby'=>'menu_order ID','order'=>'ASC']);
    $out[]=['id'=>$child->ID,'title'=>$child->post_title,'url'=>get_permalink($child),'leaf'=>empty($grand),'children'=>kargozar_children_data($child->ID)];
  }
  return $out;
}
?>
