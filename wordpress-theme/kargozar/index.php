<?php get_header(); ?>
<section class="kg-page-heading"><h1><?php bloginfo('name'); ?></h1></section>
<div class="kg-page-content"><?php if(have_posts()): while(have_posts()): the_post(); ?><article><h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2><?php the_excerpt(); ?></article><?php endwhile; else: ?><p>محتوایی برای نمایش وجود ندارد.</p><?php endif; ?></div>
<?php get_footer(); ?>
