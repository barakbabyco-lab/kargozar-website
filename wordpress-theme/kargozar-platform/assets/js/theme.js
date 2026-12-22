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


/* Customer account: OTP session and private profile editor */
(function () {
  const page = document.querySelector('.kg-reference-page-account');
  if (!page) return;

  const config = window.KG_ACCOUNT_CONFIG || {};
  const apiBase = String(config.apiBase || '').replace(/\/$/, '');
  const tokenKey = config.tokenKey || 'kg_customer_access_token';
  const tokenStore = window.sessionStorage;
  const loginPanel = document.getElementById('accountPanel');
  const mobileInput = document.getElementById('accountMobile');
  const otpField = document.getElementById('otpField');
  const otpInput = document.getElementById('accountOtp');
  const loginButton = document.getElementById('accountSubmit');
  const loginMessage = document.getElementById('accountMessage');
  const sections = document.getElementById('customerAccountSections');
  const welcome = document.getElementById('accountWelcome');
  const accountHeading = document.getElementById('accountHeading');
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
      if (accountHeading) accountHeading.textContent = 'تعیین نام کاربری';
      if (usernameInput) usernameInput.focus();
      return;
    }
    if (nameSetupPanel) nameSetupPanel.classList.add('hidden');
    if (sections) sections.classList.remove('hidden');
    if (accountHeading) accountHeading.textContent = username;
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
    logout.addEventListener('click', async function () {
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
  const tokenStore = window.sessionStorage;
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
