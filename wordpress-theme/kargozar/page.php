<?php get_header(); ?>
<?php while(have_posts()): the_post(); ?>
<section class="kg-page-heading"><span class="kg-eyebrow">کارگزار</span><h1><?php the_title(); ?></h1><?php if(has_excerpt()): ?><p><?php the_excerpt(); ?></p><?php endif; ?></section>
<?php if(is_page('services')): ?>
<section class="kg-tree-wrap"><div class="kg-tree-intro"><h2>انتخاب خدمت</h2><p>دسته موردنظر را انتخاب کنید تا گزینه‌های مرحله بعد نمایش داده شوند.</p></div>
<div class="kg-service-tree" data-service-tree>
<?php
$roots=get_posts(['post_type'=>'kg_service_node','post_parent'=>0,'numberposts'=>-1,'orderby'=>'menu_order title','order'=>'ASC']);
foreach($roots as $root): ?>
<button class="kg-tree-option" type="button" data-node="<?php echo esc_attr($root->ID); ?>" data-children="<?php echo esc_attr(wp_json_encode(kargozar_children_data($root->ID))); ?>"><span><?php echo esc_html($root->post_title); ?></span><b>←</b></button>
<?php endforeach; ?>
<div class="kg-tree-next" aria-live="polite"></div><div class="kg-service-detail" hidden></div>
</div></section>
<?php elseif(is_singular('kg_service_node')): ?>
<?php $id=get_the_ID(); $source=get_post_meta($id,'kg_official_source_url',true); $image=get_post_meta($id,'kg_symbol_image',true); ?>
<article class="kg-detail-page"><div class="kg-detail-symbol"><?php if($image): ?><img src="<?php echo esc_url($image); ?>" alt=""><?php else: ?><span>KG</span><?php endif; ?></div><div class="kg-detail-content"><h2><?php the_title(); ?></h2><?php the_content(); ?>
<?php foreach(['kg_conditions'=>'شرایط و پیش‌نیازها','kg_documents'=>'مدارک موردنیاز','kg_steps'=>'مراحل دریافت','kg_cost_time'=>'هزینه و زمان','kg_issuer'=>'مرجع صادرکننده','kg_extra'=>'توضیحات تکمیلی'] as $key=>$label): $value=get_post_meta($id,$key,true); if($value): ?><section class="kg-info-group"><h3><?php echo esc_html($label); ?></h3><div><?php echo nl2br(esc_html($value)); ?></div></section><?php endif; endforeach; ?>
<?php if($source): ?><p class="kg-source">منبع رسمی: <a href="<?php echo esc_url($source); ?>" target="_blank" rel="noopener"><?php echo esc_html(get_post_meta($id,'kg_official_source_name',true) ?: wp_parse_url($source,PHP_URL_HOST)); ?></a></p><?php endif; ?>
<a class="kg-button kg-button-primary kg-order-button" href="tel:09360952800">ثبت سفارش و درخواست خدمت</a></div></article>
<?php else: ?><article class="kg-page-content"><?php the_content(); ?></article><?php endif; ?>
<?php endwhile; ?>
<?php get_footer(); ?>
<?php
function kargozar_children_data($parent_id) {
  $children=get_posts(['post_type'=>'kg_service_node','post_parent'=>$parent_id,'numberposts'=>-1,'orderby'=>'menu_order title','order'=>'ASC']);
  $out=[];
  foreach($children as $child) {
    $grand=get_posts(['post_type'=>'kg_service_node','post_parent'=>$child->ID,'numberposts'=>-1,'orderby'=>'menu_order title','order'=>'ASC']);
    $out[]=['id'=>$child->ID,'title'=>$child->post_title,'url'=>get_permalink($child),'leaf'=>empty($grand),'children'=>array_map(function($n){return ['id'=>$n->ID,'title'=>$n->post_title,'url'=>get_permalink($n),'leaf'=>true,'children'=>[]];},$grand)];
  }
  return $out;
}
?>
