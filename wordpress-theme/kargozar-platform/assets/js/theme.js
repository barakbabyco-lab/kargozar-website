(function () {
  const button = document.querySelector('.kg-menu-toggle');
  const nav = document.querySelector('.kg-nav');
  if (!button || !nav) return;
  button.addEventListener('click', function () {
    const open = nav.classList.toggle('is-open');
    button.setAttribute('aria-expanded', open ? 'true' : 'false');
  });
  nav.querySelectorAll('a').forEach(function (link) {
    link.addEventListener('click', function () {
      nav.classList.remove('is-open');
      button.setAttribute('aria-expanded', 'false');
    });
  });
})();


/* Shared WordPress-managed banner slider */
(function () {
  document.querySelectorAll('.banner-box').forEach(function (slider) {
    const slides = Array.from(slider.querySelectorAll('.banner-slide'));
    const dots = Array.from(slider.querySelectorAll('.banner-dots button'));
    if (slides.length < 2) return;
    let active = Math.max(0, slides.findIndex(function (slide) { return slide.classList.contains('active'); }));
    let timer = null;
    const autoplay = slider.dataset.autoplay === '1' && !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const interval = Math.max(2, Math.min(20, parseInt(slider.dataset.interval || '5', 10) || 5)) * 1000;

    function show(index) {
      active = (index + slides.length) % slides.length;
      slides.forEach(function (slide, i) {
        slide.classList.toggle('active', i === active);
        slide.setAttribute('aria-hidden', i === active ? 'false' : 'true');
      });
      dots.forEach(function (dot, i) {
        dot.classList.toggle('active', i === active);
        dot.setAttribute('aria-current', i === active ? 'true' : 'false');
      });
    }
    function stop() {
      if (timer) window.clearInterval(timer);
      timer = null;
    }
    function start() {
      stop();
      if (autoplay) timer = window.setInterval(function () { show(active + 1); }, interval);
    }
    dots.forEach(function (dot, i) {
      dot.addEventListener('click', function () { show(i); start(); });
    });
    slider.addEventListener('mouseenter', stop);
    slider.addEventListener('mouseleave', start);
    slider.addEventListener('focusin', stop);
    slider.addEventListener('focusout', start);
    document.addEventListener('visibilitychange', function () {
      if (document.hidden) stop(); else start();
    });
    show(active);
    start();
  });
})();


/* Native Progressive Web App installation */
(function () {
  const button = document.getElementById('installAppBtn');
  if (!button) return;

  let deferredPrompt = null;
  const isIOS = /iphone|ipad|ipod/i.test(window.navigator.userAgent) && !window.MSStream;
  const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;

  if (isStandalone) {
    button.hidden = true;
    return;
  }

  window.addEventListener('beforeinstallprompt', function (event) {
    event.preventDefault();
    deferredPrompt = event;
    button.hidden = false;
  });

  window.addEventListener('appinstalled', function () {
    deferredPrompt = null;
    button.hidden = true;
  });

  button.addEventListener('click', async function () {
    if (deferredPrompt) {
      const promptEvent = deferredPrompt;
      deferredPrompt = null;
      try {
        await promptEvent.prompt();
        const choice = await promptEvent.userChoice;
        if (choice && choice.outcome === 'accepted') button.hidden = true;
      } catch (error) {
        window.alert('امکان نمایش پنجره نصب در این لحظه وجود ندارد. از منوی مرورگر گزینه نصب برنامه را انتخاب کنید.');
      }
      return;
    }

    if (isIOS) {
      window.alert('برای نصب کارگزار در آیفون یا آیپد، در مرورگر Safari دکمه اشتراک‌گذاری را بزنید و گزینه «Add to Home Screen» یا «افزودن به صفحه اصلی» را انتخاب کنید.');
      return;
    }

    window.alert('برای نصب کارگزار، منوی مرورگر را باز کنید و گزینه «Install app» یا «افزودن به صفحه اصلی» را انتخاب کنید. اگر این گزینه نمایش داده نمی‌شود، مرورگر یا دستگاه فعلی از نصب وب‌اپ پشتیبانی نمی‌کند.');
  });
})();
