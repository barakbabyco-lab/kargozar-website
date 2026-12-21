<?php get_header(); ?>
<main id="kg-main" class="kg-content">
  <div class="kg-container">
    <?php if (have_posts()) : ?>
      <div class="kg-post-list">
        <?php while (have_posts()) : the_post(); ?>
          <article <?php post_class('kg-post-card'); ?>>
            <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
            <p><?php echo esc_html(get_the_date()); ?></p>
            <?php the_excerpt(); ?>
            <a class="kg-btn kg-btn-primary" href="<?php the_permalink(); ?>">ادامه مطلب</a>
          </article>
        <?php endwhile; ?>
      </div>
      <div class="kg-pagination"><?php the_posts_pagination(); ?></div>
    <?php else : ?>
      <div class="kg-content-card kg-empty">محتوایی برای نمایش وجود ندارد.</div>
    <?php endif; ?>
  </div>
</main>
<?php get_footer(); ?>
