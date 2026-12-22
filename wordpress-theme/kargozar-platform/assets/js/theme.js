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
  const profileToggle = document.getElementById('accountUserInfoToggle');
  const profileForm = document.getElementById('kgCustomerProfileForm');
  const profileMessage = document.getElementById('kgProfileMessage');
  const saveButton = document.getElementById('kgProfileSave');
  if (!loginButton || !mobileInput) return;

  const forceLoginView = new URLSearchParams(window.location.search).get('mode') === 'login';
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
    const response = await fetch(apiBase + path, Object.assign({ method: 'GET', headers: headers, credentials: 'omit' }, options || {}, { headers: headers }));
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
    if (sections) sections.classList.remove('hidden');
    const username = String(customer.username || '').trim();
    if (accountHeading) accountHeading.textContent = username ? username + ' (برنزی)' : 'حساب کاربری من';
    if (welcome) welcome.classList.toggle('hidden', !username);
    if (loginPanel) loginPanel.classList.add('hidden');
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
    try {
      if (!otpRequested) {
        const result = await request('/auth/otp/request', { method: 'POST', body: JSON.stringify({ mobile: mobile }) });
        otpRequested = true;
        otpField.classList.remove('hidden');
        otpInput.focus();
        loginButton.textContent = 'تأیید و ورود';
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
      setMessage(loginMessage, error.message, true);
    } finally {
      loginButton.disabled = false;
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
  if (sections) sections.classList.add('hidden');
  if (!token && loginPanel) loginPanel.classList.remove('hidden');
  if (token) loadProfile();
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


/* Shared service navigation and single-page progressive category explorer. */
(function () {
  document.querySelectorAll('[data-service-open="business-permits"]').forEach(function (button) {
    button.addEventListener('click', function () {
      window.location.assign('/?pagename=business-permits');
    });
  });

  const root = document.querySelector('[data-service-explorer="business-permits"]');
  if (!root) return;
  const stage = document.getElementById('kgExplorerStage');
  const breadcrumb = document.getElementById('kgExplorerBreadcrumb');
  const back = document.getElementById('kgExplorerBack');
  const reset = document.getElementById('kgExplorerReset');

  // Demonstration tree. Final occupation labels are placeholders pending official catalogue extraction.
  const tree = [
    { title: 'جواز کسب‌وکار صنفی', children: [
      { title: 'تولیدی', children: [
        { title: 'پوشاک و نساجی', jobs: ['خیاطی','تولید پوشاک','تولید لباس کودک','تولید لباس کار','تولید منسوجات'] },
        { title: 'صنایع غذایی', jobs: ['تولید نان و شیرینی','تولید فرآورده‌های گوشتی','تولید لبنیات','تولید کنسرو و غذای آماده','تولید روغن و فرآورده‌های غذایی'] },
        { title: 'صنایع چوبی', jobs: ['نجاری','تولید مبلمان','کابینت‌سازی','ساخت مصنوعات چوبی','تولید در و پنجره چوبی'] },
        { title: 'فلز و مصنوعات فلزی', jobs: ['آهنگری','تولید در و پنجره فلزی','ساخت سازه‌های فلزی','تولید مصنوعات فلزی','تراشکاری'] },
        { title: 'صنایع‌دستی و هنری', jobs: ['ساخت زیورآلات دست‌ساز','سفالگری','معرق‌کاری','قلم‌زنی','تولید محصولات چرمی دست‌دوز'] },
        { title: 'مصالح ساختمانی و صنایع معدنی غیرفلزی', jobs: ['تولید آجر و سفال','تولید سیمان و بتن آماده','تولید کاشی و سرامیک','برش و فرآوری سنگ','تولید گچ و محصولات گچی'] },
        { title: 'صنایع شیمیایی و پتروشیمی', jobs: ['تولید مواد شیمیایی صنعتی','تولید رنگ و رزین','تولید شوینده‌ها','تولید چسب و مواد آب‌بندی','تولید فرآورده‌های شیمیایی'] },
        { title: 'صنایع پلاستیک و لاستیک', jobs: ['تولید ظروف پلاستیکی','تولید قطعات پلاستیکی','تزریق پلاستیک','تولید لوله و اتصالات پلیمری','تولید قطعات لاستیکی'] },
        { title: 'کاغذ، چاپ و بسته‌بندی', jobs: ['تولید کاغذ و مقوا','تولید کارتن و جعبه','چاپ و بسته‌بندی محصولات','تولید پاکت و لفاف','تولید محصولات کاغذی'] },
        { title: 'ماشین‌آلات و تجهیزات صنعتی', jobs: ['ساخت ماشین‌آلات صنعتی','تولید تجهیزات کارگاهی','ساخت قطعات و ابزار صنعتی','تولید تجهیزات کشاورزی','مونتاژ ماشین‌آلات'] },
        { title: 'برق، الکترونیک و تجهیزات', jobs: ['تولید تابلو برق','تولید سیم و کابل','ساخت قطعات الکترونیکی','مونتاژ تجهیزات برقی','تولید لوازم و تجهیزات الکتریکی'] },
        { title: 'خودرو و قطعات وسایل نقلیه', jobs: ['تولید قطعات خودرو','تولید قطعات موتورسیکلت','ساخت قطعات بدنه','تولید تریلر و یدک‌کش','مونتاژ تجهیزات وسایل نقلیه'] },
        { title: 'دارویی، بهداشتی و تجهیزات پزشکی', jobs: ['تولید محصولات دارویی','تولید محصولات آرایشی و بهداشتی','تولید تجهیزات پزشکی','تولید محصولات گیاهی و درمانی','تولید ملزومات پزشکی'] }
      ]},
      { title: 'خدماتی', children: [
        { title: 'خودرو و موتورسیکلت', jobs: ['مکانیکی خودرو','برق خودرو','صافکاری','نقاشی خودرو','تعمیر موتورسیکلت'] },
        { title: 'تأسیسات و خدمات ساختمان', jobs: ['لوله‌کشی ساختمان','تعمیر پکیج','نصب و تعمیر کولر','برق‌کاری ساختمان','تعمیر آسانسور'] },
        { title: 'لوازم خانگی و تجهیزات', jobs: ['تعمیر یخچال','تعمیر ماشین لباسشویی','تعمیر اجاق گاز','تعمیر لوازم برقی','تعمیر تجهیزات سرمایشی'] },
        { title: 'الکترونیک و رایانه', jobs: ['تعمیر تلفن همراه','تعمیر رایانه','تعمیر تجهیزات صوتی','تعمیر تجهیزات الکترونیکی','خدمات شبکه'] },
        { title: 'خوراک و پذیرایی', jobs: ['رستوران','اغذیه‌فروشی','کافی‌شاپ','تهیه غذا','قنادی'] },
        { title: 'آرایش و پیرایش', jobs: ['آرایشگاه مردانه','آرایشگاه زنانه','پیرایش و اصلاح','خدمات ناخن','خدمات مراقبت زیبایی'] },
        { title: 'خدمات شخصی و روزمره', jobs: ['خشکشویی','شست‌وشوی خودرو','خدمات چاپ و تکثیر','خدمات عکاسی','خدمات بسته‌بندی'] },
        { title: 'خدمات تخصصی و حرفه‌ای', jobs: ['خدمات حسابداری','خدمات رایانه‌ای','خدمات تبلیغاتی','خدمات طراحی','خدمات مشاوره‌ای'] }
      ]},
      { title: 'توزیعی', children: [
        { title: 'مواد غذایی و خواربار', jobs: ['خواربارفروشی','سوپرمارکت','خشکبارفروشی','فروشگاه مواد پروتئینی','عطاری'] },
        { title: 'پوشاک و کفش', jobs: ['فروش پوشاک','فروش کفش','فروش کیف','فروش پارچه','فروش لباس کودک'] },
        { title: 'لوازم و تجهیزات', jobs: ['فروش لوازم خانگی','فروش ابزارآلات','فروش قطعات خودرو','فروش تجهیزات رایانه','فروش لوازم ساختمانی'] },
        { title: 'آرایشی و بهداشتی', jobs: ['فروش لوازم آرایشی','فروش محصولات بهداشتی','فروش عطر و ادکلن','فروش محصولات مراقبت پوست','فروش محصولات بهداشت مو'] }
      ]}
    ]},
    { title: 'جواز کسب‌وکار خانگی', children: [
      { title: 'تولیدات و صنایع‌دستی', children: [{title:'پوشاک و دوخت',jobs:['خیاطی خانگی','تولید لباس کودک','گلدوزی','بافتنی','تولید کیف پارچه‌ای']},{title:'خوراکی‌های خانگی',jobs:['تهیه شیرینی خانگی','تهیه ترشی','تهیه مربا','بسته‌بندی خشکبار','تهیه غذای خانگی']},{title:'هنر و صنایع‌دستی',jobs:['زیورآلات دست‌ساز','سفالگری','محصولات چرمی','بافت محصولات تزئینی','نقاشی و نگارگری']}]},
      { title: 'خدمات قابل ارائه در منزل', children: [{title:'خدمات آموزشی',jobs:['آموزش زبان','آموزش هنر','تدریس خصوصی','آموزش رایانه','آموزش مهارت']},{title:'خدمات دیجیتال',jobs:['طراحی گرافیک','تولید محتوا','برنامه‌نویسی','خدمات ترجمه','مدیریت شبکه اجتماعی']}]}
    ]},
    { title: 'کارت بازرگانی', children: [
      {title:'نوع متقاضی',children:[{title:'شخص حقیقی',jobs:['کارت بازرگانی حقیقی - نمونه ۱','کارت بازرگانی حقیقی - نمونه ۲','کارت بازرگانی حقیقی - نمونه ۳','کارت بازرگانی حقیقی - نمونه ۴','کارت بازرگانی حقیقی - نمونه ۵']},{title:'شخص حقوقی',jobs:['کارت بازرگانی حقوقی - نمونه ۱','کارت بازرگانی حقوقی - نمونه ۲','کارت بازرگانی حقوقی - نمونه ۳','کارت بازرگانی حقوقی - نمونه ۴','کارت بازرگانی حقوقی - نمونه ۵']}]}
    ]},
    { title: 'جوازهای تأسیس', children: [
      {title:'حوزه فعالیت',children:[{title:'صنعتی',jobs:['تأسیس واحد تولیدی - نمونه ۱','تأسیس واحد صنعتی - نمونه ۲','تأسیس کارگاه - نمونه ۳','تأسیس واحد بسته‌بندی - نمونه ۴','تأسیس واحد مونتاژ - نمونه ۵']},{title:'کشاورزی',jobs:['تأسیس واحد گلخانه - نمونه ۱','تأسیس واحد دامداری - نمونه ۲','تأسیس واحد پرورش طیور - نمونه ۳','تأسیس واحد شیلات - نمونه ۴','تأسیس واحد فرآوری محصولات - نمونه ۵']},{title:'خدماتی',jobs:['تأسیس مرکز خدماتی - نمونه ۱','تأسیس مرکز آموزشی - نمونه ۲','تأسیس مرکز فنی - نمونه ۳','تأسیس مجموعه گردشگری - نمونه ۴','تأسیس مرکز درمانی - نمونه ۵']}]}
    ]}
  ];
  let path = [];
  let current = tree;
  // The page root is a permanent, clickable breadcrumb in every explorer state.
  let breadcrumbLabels = ['مجوزهای کسب‌وکار'];

  function render() {
    breadcrumb.hidden = false;
    breadcrumb.innerHTML = breadcrumbLabels.map(function (label, index) {
      return '<button type="button" data-crumb="' + index + '">' + label + '</button>';
    }).join('<span aria-hidden="true">‹</span>');
    back.disabled = path.length === 0;
    reset.hidden = path.length === 0;
    if (current && current.length) {
      stage.innerHTML = '<div class="kg-explorer-options">' +
        current.map(function (item, index) {
          return '<button type="button" class="kg-explorer-option" data-option="' + index + '"><span class="kg-explorer-option-index">' + String(index + 1).padStart(2, '0') + '</span><span>' + item.title + '</span><span class="kg-explorer-chevron">‹</span></button>';
        }).join('') + '</div>';
    } else {
      const jobs = (current && current.jobs) || [];
      stage.innerHTML = '<div class="kg-explorer-jobs">' +
        jobs.map(function (job) {
          const length = String(job).length;
          const fontSize = length > 36 ? 7 : length > 30 ? 8 : length > 24 ? 9 : length > 18 ? 10 : 11;
          return '<div class="kg-explorer-job" style="--kg-job-font:' + fontSize + 'px"><strong>' + job + '</strong></div>';
        }).join('') + '</div>';
    }
    stage.querySelectorAll('[data-option]').forEach(function (button) {
      button.addEventListener('click', function () {
        const selected = current[Number(button.getAttribute('data-option'))];
        path.push({ list: current, selected: selected });
        breadcrumbLabels.push(selected.title);
        current = selected.children || selected;
        render();
      });
    });

    breadcrumb.querySelectorAll('[data-crumb]').forEach(function (button) {
      button.addEventListener('click', function () {
        const index = Number(button.getAttribute('data-crumb'));
        path = path.slice(0, index);
        breadcrumbLabels = breadcrumbLabels.slice(0, index + 1);
        current = index === 0 ? tree : (path[index - 1].selected.children || path[index - 1].selected);
        render();
      });
    });
  }
  back.addEventListener('click', function () {
    if (!path.length) return;
    const previous = path.pop();
    breadcrumbLabels.pop();
    current = previous.list;
    render();
  });
  reset.addEventListener('click', function () {
    path = [];
    breadcrumbLabels = ['مجوزهای کسب‌وکار'];
    current = tree;
    render();
  });
  render();
})();
