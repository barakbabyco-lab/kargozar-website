<?php get_header(); ?>
<?php if (is_page('account')) : ?>
<main id="kg-main" class="kg-account-page">
  <section class="kg-account-hero" aria-label="معرفی کارگزار">
    <div class="kg-account-art" aria-hidden="true">
      <svg viewBox="0 0 980 420" role="presentation" xmlns="http://www.w3.org/2000/svg">
        <defs>
          <linearGradient id="kg-step" x1="0" y1="0" x2="1" y2="1"><stop stop-color="#fff"/><stop offset="1" stop-color="#d9d5e8"/></linearGradient>
          <linearGradient id="kg-arrow" x1="0" y1="1" x2="1" y2="0"><stop stop-color="#e30613"/><stop offset="1" stop-color="#ff7b82"/></linearGradient>
          <linearGradient id="kg-glass" x1="0" y1="0" x2="1" y2="1"><stop stop-color="#fff" stop-opacity=".95"/><stop offset="1" stop-color="#c9c4dc" stop-opacity=".62"/></linearGradient>
          <filter id="kg-shadow" x="-30%" y="-30%" width="160%" height="170%"><feDropShadow dx="0" dy="18" stdDeviation="15" flood-color="#08091d" flood-opacity=".22"/></filter>
        </defs>
        <ellipse cx="492" cy="370" rx="340" ry="25" fill="#17172f" opacity=".12"/>
        <g filter="url(#kg-shadow)">
          <path d="M170 300h150v-54h145v-58h145v-64h145v-58h82v234H170z" fill="url(#kg-step)" stroke="#fff" stroke-opacity=".8" stroke-width="2"/>
          <path d="M170 300h150v-54h145v-58h145v-64h145v-58h82" fill="none" stroke="#aaa5c2" stroke-width="3" opacity=".75"/>
          <path d="M252 290V250h55v40zm145-54v-42h55v42zm145-58v-44h55v44zm145-64V70h55v44z" fill="#b9b4cf" opacity=".55"/>
          <path d="M260 230 395 190 535 146 670 92 785 42" fill="none" stroke="url(#kg-arrow)" stroke-width="17" stroke-linecap="round" stroke-linejoin="round"/>
          <path d="m741 37 53 5-12 53" fill="none" stroke="#ff737b" stroke-width="17" stroke-linecap="round" stroke-linejoin="round"/>
        </g>
        <g filter="url(#kg-shadow)">
          <rect x="95" y="95" width="145" height="112" rx="20" fill="url(#kg-glass)" stroke="#fff" stroke-width="3"/>
          <rect x="116" y="119" width="103" height="9" rx="4.5" fill="#9d98b6"/>
          <rect x="116" y="140" width="68" height="8" rx="4" fill="#c0bbd2"/>
          <rect x="116" y="163" width="84" height="24" rx="7" fill="#e30613" opacity=".88"/>
          <circle cx="170" cy="76" r="22" fill="#fff" opacity=".9"/>
          <path d="M160 76h20m-10-10v20" stroke="#e30613" stroke-width="4" stroke-linecap="round"/>
        </g>
        <g filter="url(#kg-shadow)">
          <rect x="710" y="190" width="160" height="112" rx="18" fill="url(#kg-glass)" stroke="#fff" stroke-width="3"/>
          <path d="M735 269v-25m28 25v-43m28 43v-60m28 60v-76" stroke="#77728f" stroke-width="13" stroke-linecap="round"/>
          <path d="M735 269h104" stroke="#a9a4bb" stroke-width="3"/>
        </g>
        <g fill="#fff" opacity=".9"><circle cx="330" cy="70" r="7"/><circle cx="600" cy="45" r="5"/><circle cx="870" cy="140" r="8"/><circle cx="80" cy="270" r="5"/></g>
      </svg>
    </div>
    <div class="kg-account-intro">
      <p>در <strong>کارگزار</strong>، با راهکارهای تخصصی و ابزارهای هوشمند، مسیر پیشرفت کسب‌وکار شما را هموار می‌کنیم.</p>
    </div>
  </section>
  <section class="kg-account-entry">
    <div class="kg-account-entry-card">
      <span class="kg-account-kicker">فضای اختصاصی مشتریان</span>
      <h1>صفحه کاربری</h1>
      <p>برای دسترسی به خدمات و فضای اختصاصی خود وارد حساب کاربری شوید.</p>
      <a class="kg-account-login-button" href="<?php echo esc_url(home_url('/?pagename=login')); ?>">ورود به حساب کاربری <span aria-hidden="true">←</span></a>
    </div>
  </section>
</main>
<?php elseif (!is_page(array('services', 'business-companion', 'knowledge-media', 'login'))) : ?>
<main id="kg-main" class="kg-content">
  <div class="kg-container">
    <?php while (have_posts()) : the_post(); ?>
      <article <?php post_class('kg-content-card'); ?>>
        <h1 class="kg-entry-title"><?php the_title(); ?></h1>
        <div class="kg-entry-content"><?php the_content(); ?></div>
      </article>
    <?php endwhile; ?>
  </div>
</main>
<?php endif; ?>
<?php get_footer(); ?>
