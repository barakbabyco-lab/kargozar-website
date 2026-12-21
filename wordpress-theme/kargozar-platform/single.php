<?php get_header(); ?>
<main id="kg-main" class="kg-content">
  <div class="kg-container">
    <?php while (have_posts()) : the_post(); ?>
      <article <?php post_class('kg-content-card'); ?>>
        <h1 class="kg-entry-title"><?php the_title(); ?></h1>
        <p style="color:#8a8291;font-size:12px"><?php echo esc_html(get_the_date()); ?></p>
        <?php if (has_post_thumbnail()) : ?><div style="margin:22px 0"><?php the_post_thumbnail('large'); ?></div><?php endif; ?>
        <div class="kg-entry-content"><?php the_content(); ?></div>
      </article>
    <?php endwhile; ?>
  </div>
</main>
<?php get_footer(); ?>
