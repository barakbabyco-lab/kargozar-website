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


/* Native Progressive Web App installation: action sits beside each page title. */
(function () {
  let button = document.getElementById('installAppBtn');
  if (!button) {
    const target = document.querySelector('.kg-documents-topbar .kg-documents-topbar-spacer') || document.querySelector('.page-intro');
    if (!target) return;
    button = document.createElement('button');
    button.id = 'installAppBtn';
    button.type = 'button';
    button.className = 'kg-install-page-action';
    button.textContent = 'نصب اپلیکیشن';
    button.setAttribute('aria-label', 'نصب وب‌اپلیکیشن کارگزار');
    target.appendChild(button);
  }
  button.classList.add('kg-install-page-action');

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
    if (!document.querySelector('.kg-reference-page-account') || document.body.classList.contains('kg-account-authenticated')) button.hidden = false;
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


/* Customer account: OTP session and private profile editor */
(function () {
  const page = document.querySelector('.kg-reference-page-account');
  if (!page) return;

  const config = window.KG_ACCOUNT_CONFIG || {};
  const apiBase = String(config.apiBase || '').replace(/\/$/, '');
  const tokenKey = config.tokenKey || 'kg_customer_access_token';
  const tokenStore = window.localStorage;
  // Migrate an existing in-tab token once, then persist future logins across app restarts.
  try {
    const legacySessionToken = window.sessionStorage.getItem(tokenKey);
    if (!tokenStore.getItem(tokenKey) && legacySessionToken) tokenStore.setItem(tokenKey, legacySessionToken);
    window.sessionStorage.removeItem(tokenKey);
  } catch (_) {}
  const loginPanel = document.getElementById('accountPanel');
  const mobileInput = document.getElementById('accountMobile');
  const otpField = document.getElementById('otpField');
  const otpInput = document.getElementById('accountOtp');
  const loginButton = document.getElementById('accountSubmit');
  const loginMessage = document.getElementById('accountMessage');
  const sections = document.getElementById('customerAccountSections');
  const welcome = document.getElementById('accountWelcome');
  const accountHeading = document.getElementById('accountHeading');
  const installButton = document.getElementById('installAppBtn');
  let accountAuthenticated = false;
  if (installButton) installButton.hidden = true;
  const profileCard = document.getElementById('accountUserInfo');
  const nameSetupPanel = document.getElementById('nameSetupPanel');
  const usernameInput = document.getElementById('customerUsername');
  const usernameButton = document.getElementById('usernameSubmit');
  const usernameMessage = document.getElementById('usernameSetupMessage');
  const profileToggle = document.getElementById('accountUserInfoToggle');
  const profileForm = document.getElementById('kgCustomerProfileForm');
  const profileMessage = document.getElementById('kgProfileMessage');
  const saveButton = document.getElementById('kgProfileSave');
  if (!loginButton || !mobileInput) return;

  const accountParams = new URLSearchParams(window.location.search);
  const accountPreview = accountParams.get('account_preview') === '1';
  const forceLoginView = accountParams.get('mode') === 'login';
  if (forceLoginView) tokenStore.removeItem(tokenKey);
  let token = tokenStore.getItem(tokenKey) || '';
  if (forceLoginView) {
    const cleanUrl = new URL(window.location.href);
    cleanUrl.searchParams.delete('mode');
    window.history.replaceState({}, '', cleanUrl.toString());
  }
  let otpRequested = false;

  function digits(value) {
    return String(value || '').replace(/[۰-۹٠-٩]/g, function (digit) {
      const persian = '۰۱۲۳۴۵۶۷۸۹'.indexOf(digit);
      return String(persian >= 0 ? persian : '٠١٢٣٤٥٦٧٨٩'.indexOf(digit));
    });
  }

  function setMessage(node, message, error) {
    if (!node) return;
    node.textContent = message || '';
    node.classList.toggle('is-error', !!error);
    node.classList.toggle('is-success', !!message && !error);
  }

  async function request(path, options) {
    if (!apiBase) throw new Error('نشانی سرویس حساب کاربری تنظیم نشده است.');
    const headers = Object.assign({ Accept: 'application/json' }, (options && options.headers) || {});
    if (token) headers.Authorization = 'Bearer ' + token;
    if (options && options.body && !(options.body instanceof FormData)) headers['Content-Type'] = 'application/json';
    const controller = new AbortController();
    const timeout = window.setTimeout(function () { controller.abort(); }, 30000);
    let response;
    try {
      response = await fetch(apiBase + path, Object.assign(
        { method: 'GET', headers: headers, credentials: 'omit', signal: controller.signal },
        options || {},
        { headers: headers, signal: controller.signal }
      ));
    } catch (error) {
      if (error && error.name === 'AbortError') {
        throw new Error('پاسخ سرویس حساب کاربری بیش از ۳۰ ثانیه طول کشید. اتصال API را بررسی کنید.');
      }
      if (error instanceof TypeError) {
        throw new Error('ارتباط مرورگر با سرویس حساب کاربری برقرار نشد؛ احتمال اختلال شبکه یا تنظیم نبودن CORS در سرور وجود دارد.');
      }
      throw error;
    } finally {
      window.clearTimeout(timeout);
    }
    let data = {};
    try { data = await response.json(); } catch (_) {}
    if (!response.ok) {
      const message = data && data.error && data.error.message ? data.error.message : 'ارتباط با سرویس حساب کاربری برقرار نشد.';
      const error = new Error(message);
      error.status = response.status;
      error.data = data;
      throw error;
    }
    return data;
  }

  function profileField(name) {
    return profileForm ? profileForm.elements.namedItem(name) : null;
  }

  function setProfileEnabled(enabled) {
    if (!profileForm || !saveButton) return;
    Array.from(profileForm.elements).forEach(function (field) {
      if (field.name !== 'mobile' && field.type !== 'submit') field.disabled = !enabled;
    });
    saveButton.disabled = !enabled;
    if (!enabled) setMessage(profileMessage, 'برای مشاهده و ویرایش اطلاعات شخصی، ابتدا با شماره موبایل اصلی وارد حساب شوید.', false);
    else setMessage(profileMessage, '', false);
  }

  function renderCustomer(customer) {
    const username = String(customer.username || '').trim();
    if (loginPanel) loginPanel.classList.add('hidden');
    if (!username) {
      if (sections) sections.classList.add('hidden');
      if (welcome) welcome.classList.add('hidden');
      if (nameSetupPanel) nameSetupPanel.classList.remove('hidden');
      accountAuthenticated = false;
      document.body.classList.remove('kg-account-authenticated');
      if (installButton) installButton.hidden = true;
      if (accountHeading) accountHeading.textContent = 'تعیین نام کاربری';
      if (window.parent !== window) window.parent.postMessage({ type: 'kg-account-guest' }, window.location.origin);
      if (usernameInput) usernameInput.focus();
      return;
    }
    if (nameSetupPanel) nameSetupPanel.classList.add('hidden');
    if (sections) sections.classList.remove('hidden');
    accountAuthenticated = true;
    document.body.classList.add('kg-account-authenticated');
    if (installButton) installButton.hidden = false;
    if (accountHeading) accountHeading.textContent = username;
    if (window.parent !== window) window.parent.postMessage({ type: 'kg-account-auth', username: username }, window.location.origin);
    if (welcome) welcome.classList.remove('hidden');
    if (profileForm) {
    const fields = ['first_name','last_name','father_name','birth_date','place_of_issue','identity_number','national_code','email','postal_address','postal_code','secondary_phone_1','secondary_phone_2'];
    fields.forEach(function (name) {
      const field = profileField(name);
      if (field) field.value = customer[name] || '';
    });
    const mobileField = profileField('mobile');
    if (mobileField) mobileField.value = customer.mobile || '';
    }
    if (profileForm && Number(customer.profile_schema_version) !== 1) {
      setProfileEnabled(false);
      setMessage(profileMessage, 'سرویس ذخیره اطلاعات هنوز روی محیط آزمایشی فعال نشده است؛ تا تکمیل اتصال، امکان ثبت تغییرات وجود ندارد.', true);
      return;
    }
    setProfileEnabled(true);
  }

  async function loadProfile() {
    try {
      const result = await request('/me');
      renderCustomer(result.data || {});
    } catch (error) {
      if (error.status === 401) {
        tokenStore.removeItem(tokenKey);
        token = '';
        setProfileEnabled(false);
        if (loginPanel) loginPanel.classList.remove('hidden');
        setMessage(loginMessage, 'نشست شما پایان یافته است. دوباره وارد شوید.', true);
      } else {
        setMessage(profileMessage, error.message, true);
      }
    }
  }

  if (profileToggle && profileCard) profileToggle.addEventListener('click', function () {
    const expanded = profileCard.classList.toggle('is-expanded');
    profileToggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
  });

  loginButton.addEventListener('click', async function () {
    const mobile = digits(mobileInput.value).replace(/[^0-9]/g, '');
    if (!/^09[0-9]{9}$/.test(mobile)) {
      setMessage(loginMessage, 'شماره موبایل را با قالب ۰۹xxxxxxxxx وارد کنید.', true);
      mobileInput.focus();
      return;
    }
    loginButton.disabled = true;
    loginButton.textContent = otpRequested ? 'در حال بررسی کد…' : 'در حال ارسال کد…';
    setMessage(loginMessage, otpRequested ? 'در حال بررسی کد ورود…' : 'در حال اتصال به سرویس و ارسال درخواست کد…', false);
    try {
      if (!otpRequested) {
        const result = await request('/auth/otp/request', { method: 'POST', body: JSON.stringify({ mobile: mobile }) });
        otpRequested = true;
        otpField.classList.remove('hidden');
        otpInput.focus();
        setMessage(loginMessage, (result && result.message) || 'کد ورود ارسال شد.', false);
      } else {
        const code = digits(otpInput.value).replace(/[^0-9]/g, '');
        if (!/^[0-9]{5}$/.test(code)) throw new Error('کد پنج‌رقمی پیامک‌شده را وارد کنید.');
        const result = await request('/auth/otp/verify', { method: 'POST', body: JSON.stringify({ mobile: mobile, code: code }) });
        token = result.data && result.data.access_token ? result.data.access_token : '';
        if (!token) throw new Error('ورود انجام نشد؛ توکن معتبر از سرور دریافت نشد.');
        tokenStore.setItem(tokenKey, token);
        setMessage(loginMessage, 'ورود موفق بود.', false);
        await loadProfile();
      }
    } catch (error) {
      setMessage(loginMessage, error.message || 'خطای نامشخص در ارتباط با سرویس حساب کاربری.', true);
    } finally {
      loginButton.disabled = false;
      loginButton.textContent = otpRequested ? 'تأیید و ورود' : 'دریافت کد ورود';
    }
  });

  if (usernameButton) usernameButton.addEventListener('click', async function () {
    const username = String(usernameInput ? usernameInput.value : '').trim();
    if (!/^[\p{L}\p{N}][\p{L}\p{N}_.-]{2,29}$/u.test(username)) {
      setMessage(usernameMessage, 'نام کاربری باید ۳ تا ۳۰ نویسه و شامل حروف یا اعداد باشد؛ نقطه، خط تیره و زیرخط نیز مجاز است.', true);
      if (usernameInput) usernameInput.focus();
      return;
    }
    usernameButton.disabled = true;
    setMessage(usernameMessage, 'در حال ثبت نام کاربری…', false);
    try {
      await request('/me/username', { method: 'POST', body: JSON.stringify({ username: username }) });
      setMessage(usernameMessage, 'نام کاربری ثبت شد.', false);
      await loadProfile();
    } catch (error) {
      const fields = error.data && error.data.error && error.data.error.fields;
      const firstFieldError = fields ? Object.values(fields).flat()[0] : '';
      setMessage(usernameMessage, firstFieldError || error.message, true);
    } finally {
      usernameButton.disabled = false;
    }
  });

  if (profileForm) profileForm.addEventListener('submit', async function (event) {
    event.preventDefault();
    if (!token) {
      setMessage(profileMessage, 'ابتدا وارد حساب کاربری شوید.', true);
      return;
    }
    const payload = {};
    ['first_name','last_name','father_name','birth_date','place_of_issue','identity_number','national_code','email','postal_address','postal_code','secondary_phone_1','secondary_phone_2'].forEach(function (name) {
      const field = profileField(name);
      payload[name] = field ? field.value.trim() : '';
    });
    ['birth_date','national_code','postal_code','secondary_phone_1','secondary_phone_2'].forEach(function (name) {
      payload[name] = digits(payload[name]);
    });
    saveButton.disabled = true;
    setMessage(profileMessage, 'در حال ذخیره اطلاعات…', false);
    try {
      await request('/me/profile', { method: 'PATCH', body: JSON.stringify(payload) });
      await loadProfile();
      setMessage(profileMessage, 'اطلاعات کاربری با موفقیت ذخیره شد.', false);
    } catch (error) {
      const fields = error.data && error.data.error && error.data.error.fields;
      const firstFieldError = fields ? Object.values(fields).flat()[0] : '';
      setMessage(profileMessage, firstFieldError || error.message, true);
    } finally {
      saveButton.disabled = false;
    }
  });

  const logout = document.getElementById('accountLogout');
  if (logout) {
    logout.addEventListener('click', async function (event) {
      if (event.target && event.target.closest('a')) return;
      if (token) {
        try { await request('/auth/logout', { method: 'POST' }); } catch (_) {}
      }
      tokenStore.removeItem(tokenKey);
      token = '';
      window.location.reload();
    });
  }

  setProfileEnabled(false);
  if (nameSetupPanel) nameSetupPanel.classList.add('hidden');
  if (accountPreview && !token) {
    if (loginPanel) loginPanel.classList.add('hidden');
    if (sections) sections.classList.remove('hidden');
    if (welcome) {
      welcome.classList.remove('hidden');
      if (!welcome.querySelector('.kg-account-preview-note')) {
        const note = document.createElement('p');
        note.className = 'kg-account-preview-note';
        note.textContent = 'حالت پیش‌نمایش حساب کاربری؛ برای ثبت یا مشاهده اطلاعات خصوصی، ورود واقعی لازم است.';
        welcome.appendChild(note);
      }
    }
    if (accountHeading) accountHeading.textContent = 'حساب کاربری من';
    if (window.parent !== window) window.parent.postMessage({ type: 'kg-account-guest' }, window.location.origin);
    setProfileEnabled(false);
  } else {
    if (sections) sections.classList.add('hidden');
    if (!token && loginPanel) loginPanel.classList.remove('hidden');
    if (token) loadProfile();
  }
})();


/* Dedicated customer profile page: uses the same OTP session as the account page. */
(function () {
  const page = document.querySelector('.kg-reference-page-customer-info');
  if (!page) return;
  const config = window.KG_ACCOUNT_CONFIG || {};
  const apiBase = String(config.apiBase || '').replace(/\/$/, '');
  const tokenKey = config.tokenKey || 'kg_customer_access_token';
  const tokenStore = window.localStorage;
  const form = document.getElementById('kgCustomerProfileForm');
  const message = document.getElementById('kgProfileMessage');
  const save = document.getElementById('kgProfileSave');
  const greeting = document.getElementById('kgCustomerGreeting');
  if (!form || !save || !message) return;
  let token = tokenStore.getItem(tokenKey) || '';
  const names = ['first_name','last_name','father_name','birth_date','place_of_issue','identity_number','national_code','email','postal_address','postal_code','secondary_phone_1','secondary_phone_2'];
  function digits(value) { return String(value || '').replace(/[۰-۹٠-٩]/g, d => { const p='۰۱۲۳۴۵۶۷۸۹'.indexOf(d); return String(p>=0?p:'٠١٢٣٤٥٦٧٨٩'.indexOf(d)); }); }
  function say(text, error) { message.textContent=text||''; message.classList.toggle('is-error',!!error); message.classList.toggle('is-success',!!text&&!error); }
  function enabled(value) { Array.from(form.elements).forEach(el=>{if(el.name!=='mobile'&&el.type!=='submit')el.disabled=!value;}); save.disabled=!value; }
  async function request(path, options) {
    const headers=Object.assign({Accept:'application/json'},(options&&options.headers)||{});
    if(token)headers.Authorization='Bearer '+token;
    if(options&&options.body)headers['Content-Type']='application/json';
    const response=await fetch(apiBase+path,Object.assign({method:'GET',headers,credentials:'omit'},options||{},{headers}));
    let data={};try{data=await response.json();}catch(_){}
    if(!response.ok){const e=new Error(data&&data.error&&data.error.message?data.error.message:'ارتباط با سرویس حساب کاربری برقرار نشد.');e.status=response.status;e.data=data;throw e;}
    return data;
  }
  async function load() {
    if(!token){enabled(false);say('برای مشاهده و ویرایش اطلاعات، ابتدا از صفحه حساب کاربری وارد شوید.',true);return;}
    try {
      const result=await request('/me'); const customer=result.data||{};
      if(!customer.username){window.location.replace('/?pagename=account');return;}
      names.forEach(name=>{const field=form.elements.namedItem(name);if(field)field.value=customer[name]||'';});
      form.elements.namedItem('mobile').value=customer.mobile||'';
      if(greeting)greeting.textContent=(customer.username||customer.full_name||'کاربر')+' عزیز:';
      if(Number(customer.profile_schema_version)!==1){enabled(false);say('سرویس اطلاعات کاربری هنوز در این محیط فعال نشده است؛ امکان ثبت تغییرات فعلاً غیرفعال است.',true);return;}
      enabled(true);say('اطلاعات حساب شما بارگذاری شد.',false);
    } catch(error){enabled(false);say(error.status===401?'نشست ورود معتبر نیست؛ دوباره از صفحه حساب کاربری وارد شوید.':error.message,true);}
  }
  form.addEventListener('submit',async event=>{
    event.preventDefault();if(!token){say('ابتدا وارد حساب کاربری شوید.',true);return;}
    const payload={};names.forEach(name=>{const field=form.elements.namedItem(name);payload[name]=field?field.value.trim():'';});
    ['birth_date','national_code','postal_code','secondary_phone_1','secondary_phone_2'].forEach(name=>payload[name]=digits(payload[name]));
    save.disabled=true;say('در حال ذخیره اطلاعات…',false);
    try{await request('/me/profile',{method:'PATCH',body:JSON.stringify(payload)});await load();say('اطلاعات کاربری با موفقیت ذخیره شد.',false);}
    catch(error){const fields=error.data&&error.data.error&&error.data.error.fields;const first=fields?Object.values(fields).flat()[0]:'';say(first||error.message,true);}
    finally{save.disabled=false;}
  });
  enabled(false);load();
})();


/* Official business-permit catalogue search. Results are grouped by source category. */
(function () {
  const page = document.querySelector('.kg-permit-search-page');
  if (!page) return;
  const input = document.getElementById('kgPermitSearchInput');
  const status = document.getElementById('kgPermitSearchStatus');
  const results = document.getElementById('kgPermitSearchResults');
  let timer = null;
  let controller = null;
  const order = ['صنفی','خانگی','دستگاهی و صنعتی'];
  const labels = {'صنفی':'مشاغل صنفی','خانگی':'مشاغل خانگی','دستگاهی و صنعتی':'مجوزهای دستگاهی و صنعتی'};
  function escapeHtml(value) {
    return String(value || '').replace(/[&<>"']/g, function (c) {
      return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c];
    });
  }
  function render(groups) {
    results.innerHTML = '';
    order.forEach(function (key) {
      const items = groups && groups[key] ? groups[key] : [];
      if (!items.length) return;
      const section = document.createElement('section');
      section.className = 'kg-permit-result-group';
      section.innerHTML = '<h2>' + labels[key] + '</h2><div class="kg-permit-result-grid">' +
        items.map(function (item) {
          const details = [item.activity_type, item.issuing_authority].filter(Boolean).join(' · ');
          return '<button type="button" class="kg-permit-result-card" data-permit-id="' + escapeHtml(item.id) + '" data-permit-title="' + escapeHtml(item.title) + '"><span class="kg-permit-result-title">' + escapeHtml(item.title) + '</span>' + (details ? '<small class="kg-permit-result-meta">' + escapeHtml(details) + '</small>' : '') + '</button>';
        }).join('') + '</div>';
      results.appendChild(section);
    });
    results.querySelectorAll('.kg-permit-result-card').forEach(function (card) {
      card.addEventListener('click', function () {
        results.querySelectorAll('.kg-permit-result-card').forEach(function (other) { other.classList.remove('is-selected'); });
        card.classList.add('is-selected');
        status.textContent = 'عنوان «' + card.getAttribute('data-permit-title') + '» انتخاب شد.';
        page.dispatchEvent(new CustomEvent('kg:permit-selected', {detail:{id:card.getAttribute('data-permit-id'),title:card.getAttribute('data-permit-title')}}));
      });
    });
  }
  async function search() {
    const query = input.value.trim();
    if (controller) controller.abort();
    controller = new AbortController();
    if (query.length < 2) {
      results.innerHTML = '';
      status.textContent = query ? 'برای جست‌وجو حداقل دو نویسه وارد کنید.' : 'برای جست‌وجو، عنوان شغل را وارد کنید.';
      return;
    }
    status.textContent = 'در حال جست‌وجو…';
    try {
      const endpoint = window.location.origin + '/?rest_route=%2Fkg%2Fv1%2Fpermits&q=' + encodeURIComponent(query);
      const response = await fetch(endpoint, {headers:{Accept:'application/json'},signal:controller.signal});
      if (!response.ok) throw new Error('search_failed');
      const data = await response.json();
      render(data.groups || {});
      const count = Number(data.count || 0);
      status.textContent = count ? count.toLocaleString('fa-IR') + ' نتیجه پیدا شد.' : (data.catalog_ready ? 'نتیجه‌ای برای این عبارت پیدا نشد.' : 'بانک اطلاعات رسمی هنوز بارگذاری نشده است.');
    } catch (error) {
      if (error.name === 'AbortError') return;
      results.innerHTML = '';
      status.textContent = 'ارتباط با بانک اطلاعات مجوزها برقرار نشد.';
    }
  }
  input.addEventListener('input', function () {
    window.clearTimeout(timer);
    timer = window.setTimeout(search, 220);
  });
})();


/* Commercial-card person types are independently selectable. */
(function () {
  const page = document.querySelector('.kg-doc-cert-page');
  if (!page) return;
  page.querySelectorAll('.kg-commercial-card-options button').forEach(function (button) {
    button.addEventListener('click', function () {
      const selected = button.classList.toggle('is-selected');
      button.setAttribute('aria-pressed', selected ? 'true' : 'false');
      page.dispatchEvent(new CustomEvent('kg:service-selected', {
        detail: {
          service: 'commercial-card',
          title: button.textContent.trim(),
          selected: selected
        }
      }));
    });
  });
})();

/* One-page selectable catalogs for brand/IP and company-registration services. */
(function () {
  document.querySelectorAll('.kg-service-catalog-page').forEach(function (page) {
    const cards = Array.from(page.querySelectorAll('button.kg-service-catalog-card'));
    const status = page.querySelector('.kg-service-catalog-status');
    cards.forEach(function (card) {
      card.addEventListener('click', function () {
        cards.forEach(function (item) {
          item.classList.remove('is-selected');
          item.setAttribute('aria-pressed', 'false');
        });
        card.classList.add('is-selected');
        card.setAttribute('aria-pressed', 'true');
        const title = card.querySelector('strong');
        const selectedTitle = title ? title.textContent.trim() : card.textContent.trim();
        if (status) status.textContent = 'خدمت «' + selectedTitle + '» انتخاب شد.';
        page.dispatchEvent(new CustomEvent('kg:service-selected', {
          detail: {service: page.getAttribute('data-kg-catalog'), title: selectedTitle}
        }));
      });
    });
  });
})();

/* Give the payroll entry a stable in-page destination for the footer shortcut. */
(function(){
  const rows = document.querySelectorAll('#companionCards .icon-row');
  rows.forEach(function(row){
    const text = (row.textContent || '').replace(/\s+/g,' ');
    if (text.includes('حقوق و دستمزد')) row.id = 'kg-payroll';
  });
})();


/* Customer document cards: immediate preview, private upload and saved-document restore. */
(function () {
  const page = document.querySelector('.kg-documents-page');
  if (!page) return;

  const config = window.KG_ACCOUNT_CONFIG || {};
  const apiBase = String(config.apiBase || '').replace(/\/$/, '');
  const tokenKey = config.tokenKey || 'kg_customer_access_token';
  const token = window.localStorage.getItem(tokenKey) || '';
  const objectUrls = new Map();
  const allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];
  const maxBytes = 10 * 1024 * 1024;

  function setStatus(card, message, isError) {
    const history = card.querySelector('.kg-document-history');
    if (!history) return;
    history.textContent = message || '';
    history.style.color = isError ? '#b42318' : '#287a43';
  }

  function showFile(card, file, url) {
    const type = card.dataset.docType;
    const preview = card.querySelector('[data-preview="' + type + '"]');
    const name = card.querySelector('[data-file-name="' + type + '"]');
    if (!preview || !name) return;

    name.textContent = file.name || 'مدرک بارگذاری‌شده';
    preview.innerHTML = '';
    preview.disabled = false;
    preview.setAttribute('aria-label', 'نمایش ' + name.textContent);

    if ((file.type || '').startsWith('image/') || /\.(jpe?g|png|webp)$/i.test(file.name || '')) {
      const image = document.createElement('img');
      image.alt = name.textContent;
      image.src = url;
      preview.appendChild(image);
    } else {
      const label = document.createElement('span');
      label.className = 'kg-document-pdf';
      label.textContent = 'PDF';
      preview.appendChild(label);
    }
  }

  async function request(path, options) {
    const response = await window.fetch(apiBase + path, Object.assign({
      headers: { Authorization: 'Bearer ' + token, Accept: 'application/json' }
    }, options || {}));
    if (!response.ok) {
      let message = 'عملیات بارگذاری مدرک انجام نشد.';
      try {
        const body = await response.json();
        message = body && body.error && body.error.message ? body.error.message : message;
      } catch (error) {}
      if (response.status === 401) message = 'نشست ورود منقضی شده است؛ دوباره وارد حساب کاربری شوید.';
      throw new Error(message);
    }
    return response;
  }

  async function upload(input) {
    const card = input.closest('.kg-document-card');
    const file = input.files && input.files[0];
    if (!card || !file) return;

    const type = card.dataset.docType;
    const extension = (file.name.split('.').pop() || '').toLowerCase();
    if (!allowedExtensions.includes(extension)) {
      setStatus(card, 'فرمت فایل مجاز نیست؛ فقط PDF، JPG، PNG و WebP پذیرفته می‌شود.', true);
      input.value = '';
      return;
    }
    if (file.size > maxBytes) {
      setStatus(card, 'حجم فایل بیشتر از ۱۰ مگابایت است.', true);
      input.value = '';
      return;
    }

    const oldUrl = objectUrls.get(type);
    if (oldUrl) URL.revokeObjectURL(oldUrl);
    const previewUrl = URL.createObjectURL(file);
    objectUrls.set(type, previewUrl);
    showFile(card, file, previewUrl);

    if (!token || !apiBase) {
      setStatus(card, 'برای ذخیره مدرک ابتدا وارد حساب کاربری شوید.', true);
      input.value = '';
      return;
    }

    setStatus(card, 'در حال بارگذاری امن مدرک…', false);
    const formData = new FormData();
    formData.append('document', file, file.name);
    formData.append('document_type', type);

    try {
      await request('/me/documents', { method: 'POST', body: formData });
      setStatus(card, 'بارگذاری انجام شد؛ در حال بررسی ذخیره و بازیابی فایل…', false);
      const persisted = await restoreSavedDocuments(type);
      if (!persisted) {
        throw new Error('سرور پاسخ بارگذاری را پذیرفت، اما فایل پس از بازیابی از فهرست مدارک پیدا نشد؛ ذخیره نهایی تأیید نشد.');
      }
      setStatus(card, 'ذخیره روی سرور و بازیابی مجدد تأیید شد.', false);
    } catch (error) {
      setStatus(card, error.message || 'خطا در بارگذاری مدرک.', true);
    } finally {
      input.value = '';
    }
  }

  page.querySelectorAll('.kg-document-input').forEach(function (input) {
    input.addEventListener('change', function () { upload(input); });
  });

  page.querySelectorAll('.kg-document-preview').forEach(function (preview) {
    preview.addEventListener('click', function () {
      const type = preview.dataset.preview;
      const url = objectUrls.get(type);
      if (!url) return;
      const viewer = document.getElementById('kgDocumentViewer');
      const content = document.getElementById('kgDocumentViewerContent');
      if (!viewer || !content) return;
      content.innerHTML = '';
      if (url.startsWith('blob:') && /\.(pdf)$/i.test((preview.parentElement.querySelector('[data-file-name]') || {}).textContent || '')) {
        const frame = document.createElement('iframe');
        frame.src = url;
        frame.title = 'نمایش مدرک';
        content.appendChild(frame);
      } else {
        const image = document.createElement('img');
        image.src = url;
        image.alt = 'نمایش مدرک';
        content.appendChild(image);
      }
      viewer.hidden = false;
    });
  });

  const viewer = document.getElementById('kgDocumentViewer');
  const closeViewer = document.getElementById('kgCloseViewer');
  if (closeViewer && viewer) closeViewer.addEventListener('click', function () { viewer.hidden = true; });

  async function restoreSavedDocuments(targetType) {
    if (!token || !apiBase) {
      page.querySelectorAll('.kg-document-card').forEach(function (card) {
        setStatus(card, 'برای بارگذاری و مشاهده مدارک، ابتدا از حساب کاربری وارد شوید.', true);
      });
      return;
    }

    try {
      const response = await request('/me/documents');
      const body = await response.json();
      const documents = body && Array.isArray(body.data) ? body.data : [];
      const latestByType = new Map();
      documents.forEach(function (item) {
        if (item && item.document_type && !latestByType.has(item.document_type)) latestByType.set(item.document_type, item);
      });

      let restoredTarget = false;
      await Promise.all(Array.from(latestByType.entries()).map(async function (entry) {
        const type = entry[0];
        const item = entry[1];
        const card = page.querySelector('.kg-document-card[data-doc-type="' + type + '"]');
        if (!card) return;
        try {
          const fileResponse = await window.fetch(apiBase + '/me/documents/' + encodeURIComponent(item.id), {
            headers: { Authorization: 'Bearer ' + token, Accept: '*/*' }
          });
          if (!fileResponse.ok) throw new Error('دریافت فایل ذخیره‌شده ناموفق بود.');
          const blob = await fileResponse.blob();
          if (!blob.size) throw new Error('فایل ذخیره‌شده خالی دریافت شد.');
          const url = URL.createObjectURL(blob);
          const previousUrl = objectUrls.get(type);
          if (previousUrl) URL.revokeObjectURL(previousUrl);
          objectUrls.set(type, url);
          showFile(card, { name: item.name, type: item.mime_type }, url);
          setStatus(card, 'آخرین نسخه ذخیره‌شده', false);
          if (targetType === type) restoredTarget = true;
        } catch (error) {
          setStatus(card, 'نام فایل ثبت شده، اما دریافت فایل از سرور ممکن نشد.', true);
        }
      }));
      return targetType ? restoredTarget : true;
    } catch (error) {
      page.querySelectorAll('.kg-document-card').forEach(function (card) {
        setStatus(card, error.message || 'دریافت مدارک ذخیره‌شده ممکن نشد.', true);
      });
      return false;
    }
  }

  restoreSavedDocuments();
  window.addEventListener('beforeunload', function () {
    objectUrls.forEach(function (url) { URL.revokeObjectURL(url); });
  });
})();


/* Postal identity gateway: authenticated server-side Zohal inquiry. */
(function () {
  document.querySelectorAll('[data-postal-gateway]').forEach(function (card) {
    const form = card.querySelector('.kg-postal-form');
    const input = card.querySelector('.kg-postal-input');
    const result = card.querySelector('.kg-postal-result');
    const submit = card.querySelector('.kg-postal-submit');
    const config = window.KG_ACCOUNT_CONFIG || {};
    const apiBase = String(config.apiBase || '').replace(/\/$/, '');
    const tokenKey = config.tokenKey || 'kg_customer_access_token';
    if (!form || !input || !result || !submit) return;

    function showMessage(message, isError) {
      result.replaceChildren();
      result.classList.toggle('is-error', !!isError);
      result.classList.toggle('is-success', !!message && !isError);
      if (message) {
        const node = document.createElement('div');
        node.className = 'kg-postal-result-message';
        node.textContent = message;
        result.appendChild(node);
      }
    }

    function fieldLabel(key) {
      const labels = {
        address: 'نشانی کامل',
        full_address: 'نشانی کامل',
        postal_address: 'نشانی',
        province: 'استان',
        province_name: 'استان',
        city: 'شهر',
        city_name: 'شهر',
        town: 'شهرستان',
        district: 'محله',
        street: 'خیابان',
        street_name: 'خیابان',
        street2: 'کوچه',
        alley: 'کوچه',
        number: 'پلاک',
        house_number: 'پلاک',
        building_number: 'شماره ساختمان',
        floor: 'طبقه',
        side_floor: 'سمت طبقه',
        building_name: 'نام ساختمان',
        description: 'توضیحات',
        unit: 'واحد',
        postal_code: 'کدپستی',
        message: 'پیام سرویس'
      };
      if (labels[key]) return labels[key];
      return String(key || 'اطلاعات').replace(/_/g, ' ');
    }

    function renderData(data) {
      result.replaceChildren();
      result.classList.remove('is-error');
      result.classList.add('is-success');
      if (typeof data === 'string' || typeof data === 'number') {
        showMessage(String(data), false);
        return;
      }
      const rows = [];
      function collect(value, key, depth) {
        if (value === null || value === undefined || depth > 3) return;
        if (typeof value === 'string' && (!value.trim() || value.trim().toLowerCase() === 'null')) return;
        if (Array.isArray(value)) {
          if (value.every(function (item) { return item === null || ['string','number','boolean'].includes(typeof item); })) {
            if (value.length) rows.push([fieldLabel(key), value.join('، ')]);
          } else {
            value.forEach(function (item, index) { collect(item, String(index + 1), depth + 1); });
          }
          return;
        }
        if (typeof value === 'object') {
          Object.keys(value).forEach(function (childKey) { collect(value[childKey], childKey, depth + 1); });
          return;
        }
        rows.push([fieldLabel(key), String(value)]);
      }
      if (data && typeof data === 'object') {
        Object.keys(data).forEach(function (key) { collect(data[key], key, 0); });
      }
      if (!rows.length) {
        showMessage('استعلام با موفقیت انجام شد.', false);
        return;
      }
      rows.forEach(function (row) {
        const line = document.createElement('div');
        line.className = 'kg-postal-result-row';
        const label = document.createElement('strong');
        label.textContent = row[0];
        const value = document.createElement('span');
        value.textContent = row[1];
        line.append(label, value);
        result.appendChild(line);
      });
    }

    input.addEventListener('focus', function () { input.placeholder = ''; });
    input.addEventListener('blur', function () { if (!input.value) input.placeholder = 'درج کدپستی'; });
    input.addEventListener('input', function () {
      const persian = '۰۱۲۳۴۵۶۷۸۹';
      const arabic = '٠١٢٣٤٥٦٧٨٩';
      input.value = input.value
        .replace(/[۰-۹]/g, function (d) { return String(persian.indexOf(d)); })
        .replace(/[٠-٩]/g, function (d) { return String(arabic.indexOf(d)); })
        .replace(/[^0-9]/g, '')
        .slice(0, 10);
      input.setCustomValidity(input.value.length === 10 ? '' : 'کدپستی باید دقیقاً ۱۰ رقم باشد.');
    });

    form.addEventListener('submit', async function (event) {
      event.preventDefault();
      const postalCode = input.value;
      if (!/^[0-9]{10}$/.test(postalCode)) {
        showMessage('کدپستی نامعتبر است؛ دقیقاً ۱۰ رقم وارد کنید.', true);
        input.focus();
        return;
      }
      const token = window.localStorage.getItem(tokenKey) || '';
      if (!token) {
        showMessage('برای انجام استعلام، ابتدا وارد حساب کاربری شوید.', true);
        return;
      }
      if (!apiBase) {
        showMessage('اتصال به سامانه کارگزار تنظیم نشده است.', true);
        return;
      }

      submit.disabled = true;
      submit.textContent = 'در حال استعلام…';
      try {
        const response = await window.fetch(apiBase + '/identity-verification/zohal/postal-code', {
          method: 'POST',
          headers: {
            Authorization: 'Bearer ' + token,
            Accept: 'application/json',
            'Content-Type': 'application/json'
          },
          body: JSON.stringify({ postal_code: postalCode })
        });
        let body = {};
        try { body = await response.json(); } catch (_) {}
        if (response.status === 401) {
          window.localStorage.removeItem(tokenKey);
          throw new Error('نشست ورود منقضی شده است؛ دوباره وارد حساب کاربری شوید.');
        }
        if (!response.ok) {
          const message = body && body.error && body.error.message
            ? body.error.message
            : 'استعلام انجام نشد. لطفاً دوباره تلاش کنید.';
          throw new Error(message);
        }
        const provider = body.provider_response || {};
        const envelope = provider.response_body || {};
        const apiResult = Number(provider.result);
        if (apiResult !== 1) {
          const detail = envelope.message || provider.message || 'سرویس زحل درخواست را نپذیرفت.';
          const code = envelope.error_code || provider.error_code;
          throw new Error(code ? detail + ' (' + code + ')' : detail);
        }
        renderData(envelope.data !== undefined ? envelope.data : provider.data);
      } catch (error) {
        showMessage(error.message || 'ارتباط با سرویس زحل برقرار نشد.', true);
      } finally {
        submit.disabled = false;
        submit.textContent = 'استعلام';
      }
    });
  });
})();

/* Other identity cards keep a blank result area until their Zohal API is connected. */
(function () {
  document.querySelectorAll('[data-unconnected-gateway]').forEach(function (card) {
    const form = card.querySelector('.kg-identity-gateway-form');
    const result = card.querySelector('.kg-identity-result');
    if (!form || !result) return;
    form.addEventListener('submit', function (event) {
      event.preventDefault();
      result.replaceChildren();
      result.classList.add('is-error');
      const message = document.createElement('div');
      message.className = 'kg-postal-result-message';
      message.textContent = 'این درگاه هنوز به سرویس زحل متصل نشده است.';
      result.appendChild(message);
    });
  });
})();

/* Identity gateway numeric fields: normalize Persian/Arabic digits and distribute them across the usable width. */
(function () {
  const fields = Array.from(document.querySelectorAll('.kg-reference-page-identity-verification [data-numeric-width], .kg-inline-identity-grid [data-numeric-width]'));
  if (!fields.length) return;
  const persian = '۰۱۲۳۴۵۶۷۸۹';
  const arabic = '٠١٢٣٤٥٦٧٨٩';
  function normalize(field) {
    const max = Number(field.dataset.numericWidth || field.maxLength || 0);
    field.value = field.value
      .replace(/[۰-۹]/g, function (digit) { return String(persian.indexOf(digit)); })
      .replace(/[٠-٩]/g, function (digit) { return String(arabic.indexOf(digit)); })
      .replace(/[^0-9]/g, '')
      .slice(0, max || undefined);
    field.setAttribute('dir', 'ltr');
    field.style.fontVariantNumeric = 'tabular-nums';
    field.setCustomValidity(field.value.length === max ? '' : 'تعداد ارقام واردشده کامل نیست.');
    spread(field);
  }
  function spread(field) {
    const count = Number(field.dataset.numericWidth || field.maxLength || 10);
    const width = field.clientWidth;
    if (!width || count < 2) return;
    const style = window.getComputedStyle(field);
    const fontSize = parseFloat(style.fontSize) || 14;
    const digitWidth = fontSize * 0.62;
    const available = width - (parseFloat(style.paddingLeft) || 0) - (parseFloat(style.paddingRight) || 0) - digitWidth * count;
    field.style.letterSpacing = Math.max(0, Math.min(64, available / (count - 1))) + 'px';
  }
  fields.forEach(function (field) {
    field.addEventListener('input', function () { normalize(field); });
    field.addEventListener('blur', function () { if (!field.value) field.style.letterSpacing = 'normal'; });
    spread(field);
  });
  window.addEventListener('resize', function () { fields.forEach(spread); }, { passive: true });
})();


/* Dedicated account logout confirmation page. */
(function () {
  const button = document.getElementById('kgConfirmLogout');
  if (!button) return;
  button.addEventListener('click', async function () {
    const config = window.KG_ACCOUNT_CONFIG || {};
    const apiBase = String(config.apiBase || '').replace(/\/$/, '');
    const tokenKey = config.tokenKey || 'kg_customer_access_token';
    const token = window.localStorage.getItem(tokenKey) || '';
    button.disabled = true;
    button.textContent = 'در حال خروج…';
    if (token && apiBase) {
      try {
        await window.fetch(apiBase + '/auth/logout', {
          method: 'POST',
          headers: { Authorization: 'Bearer ' + token, Accept: 'application/json' },
          credentials: 'omit'
        });
      } catch (_) {}
    }
    window.localStorage.removeItem(tokenKey);
    window.location.href = '/?pagename=account';
  });
})();
