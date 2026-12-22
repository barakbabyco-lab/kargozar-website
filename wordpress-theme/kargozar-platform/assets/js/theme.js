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
        (function(){const leaf=(title,jobs)=>({title,jobs});const branch=(title,groups)=>({title,children:groups.map(g=>leaf(g[0],g[1]))});return branch('پوشاک و نساجی',[
          ['ریسندگی و آماده‌سازی الیاف',['ریسندگی الیاف طبیعی','ریسندگی الیاف مصنوعی','تولید نخ پنبه‌ای','تولید نخ پشمی','آماده‌سازی الیاف نساجی']],
          ['بافندگی و تولید پارچه',['بافندگی پارچه تاری‌پودی','بافندگی پارچه حلقوی','تولید پارچه کشباف','تولید پارچه مبلی','تولید پارچه صنعتی']],
          ['رنگرزی، چاپ و تکمیل پارچه',['رنگرزی پارچه','چاپ پارچه','تکمیل و آهار پارچه','شست‌وشو و تثبیت رنگ','تولید پارچه روکش‌دار']],
          ['پوشاک مردانه',['تولید کت و شلوار مردانه','تولید پیراهن مردانه','تولید شلوار مردانه','تولید لباس زیر مردانه','تولید لباس راحتی مردانه']],
          ['پوشاک زنانه',['تولید مانتو و پالتو','تولید لباس مجلسی زنانه','تولید شومیز و بلوز','تولید دامن و شلوار زنانه','تولید لباس زیر زنانه']],
          ['پوشاک کودک و نوزاد',['تولید لباس نوزاد','تولید لباس کودک','تولید لباس نوجوان','تولید لباس مدرسه','تولید لباس بچگانه راحتی']],
          ['پوشاک تخصصی و حرفه‌ای',['تولید لباس کار','تولید لباس فرم اداری','تولید لباس ایمنی','تولید لباس بیمارستانی','تولید لباس نظامی','تولید لباس ورزشی']],
          ['پوشاک بافتنی و کشباف',['تولید جوراب','تولید لباس بافتنی','تولید لباس زیر کشباف','تولید کلاه و شال','تولید دستکش پارچه‌ای']],
          ['منسوجات خانگی و جانبی',['تولید ملحفه و روبالشی','تولید پتو و لحاف','تولید حوله','تولید پرده','تولید فرش و قالیچه ماشینی']],
          ['چرم، کیف و کفش',['تولید محصولات چرمی','تولید کیف و چمدان','تولید کفش','تولید صندل و دمپایی','تولید کمربند و لوازم چرمی']]
        ]);})(),
        (function(){const leaf=(title,jobs)=>({title,jobs});return {title:'صنایع غذایی',children:[
          {title:'فرآوری گوشت، مرغ و آبزیان',jobs:['تولید فرآورده‌های گوشتی','بسته‌بندی گوشت و مرغ','فرآوری ماهی و میگو','تولید سوسیس و کالباس','تولید غذاهای نیمه‌آماده پروتئینی']},
          {title:'لبنیات و فرآورده‌های شیر',jobs:['تولید شیر و خامه','تولید ماست و دوغ','تولید پنیر','تولید کره و کشک','تولید بستنی و دسر لبنی']},
          {title:'آرد، غلات و محصولات نانوایی',jobs:['آسیابانی و تولید آرد','تولید نان صنعتی','تولید ماکارونی و رشته','تولید غلات صبحانه','تولید آرد و پودرهای ترکیبی']},
          {title:'شیرینی، شکلات و تنقلات',jobs:['تولید شیرینی و کیک','تولید بیسکویت و ویفر','تولید شکلات و آبنبات','تولید چیپس و اسنک','تولید آجیل فرآوری‌شده']},
          {title:'میوه، سبزی و محصولات کشاورزی',jobs:['خشک‌کردن میوه و سبزی','تولید کمپوت و کنسرو','تولید رب و سس','تولید ترشی و شور','فرآوری و بسته‌بندی حبوبات']},
          {title:'روغن، چاشنی و افزودنی غذایی',jobs:['تولید روغن خوراکی','تولید سرکه','تولید انواع سس','تولید ادویه و چاشنی','تولید افزودنی‌های مجاز غذایی']},
          {title:'غذاهای آماده و بسته‌بندی',jobs:['تولید غذای آماده بسته‌بندی','تولید غذای منجمد','تولید کنسرو غذا','تولید سوپ و عصاره','بسته‌بندی مواد غذایی']},
          {title:'نوشیدنی‌ها',jobs:['تولید آب آشامیدنی بسته‌بندی','تولید آبمیوه و نکتار','تولید نوشیدنی‌های گیاهی','تولید شربت و کنسانتره','تولید نوشیدنی غیرالکلی']},
          {title:'خوراک دام، طیور و آبزیان',jobs:['تولید خوراک دام','تولید خوراک طیور','تولید خوراک آبزیان','تولید مکمل خوراک دام','فرآوری نهاده‌های خوراکی']}
        ]};})(),
        {title:'صنایع چوبی',children:[
          {title:'مصنوعات و سازه‌های چوبی',jobs:['تولید در و پنجره چوبی','تولید چهارچوب و قرنیز','تولید پارتیشن چوبی','تولید نرده و سازه چوبی','تولید مصنوعات دکوراتیو']},
          {title:'مبلمان و دکوراسیون',jobs:['تولید مبلمان','تولید صندلی و میز','تولید سرویس خواب','تولید مبلمان اداری','تولید مصنوعات دکوراسیون داخلی']},
          {title:'کابینت و مصنوعات آشپزخانه',jobs:['تولید کابینت آشپزخانه','تولید کمد دیواری','تولید مصنوعات MDF','روکش‌کاری مصنوعات چوبی','تولید صفحه و یونیت کابینت']},
          {title:'فرآوری و محصولات اولیه چوب',jobs:['برش و加工 چوب','تولید تخته چندلایی','تولید نئوپان و MDF','خشک‌کردن و عمل‌آوری چوب','تولید الوار و قطعات چوبی']},
          {title:'بسته‌بندی و محصولات حصیری',jobs:['تولید پالت چوبی','تولید جعبه و صندوق چوبی','تولید ظروف چوبی','تولید محصولات حصیری','تولید سبد و مصنوعات بامبو']}
        ]},
        {title:'فلز و مصنوعات فلزی',children:[
          {title:'سازه‌ها و درب و پنجره فلزی',jobs:['ساخت سازه فلزی','تولید در و پنجره آلومینیومی','تولید در و پنجره آهنی','ساخت نرده و حفاظ','ساخت اسکلت و خرپا']},
          {title:'قطعه‌سازی و ماشین‌کاری',jobs:['تراشکاری صنعتی','فرزکاری و CNC','تولید قطعات فلزی','قالب‌سازی فلزی','برشکاری و خمکاری ورق']},
          {title:'ظروف و لوازم فلزی',jobs:['تولید ظروف فلزی','تولید قفسه و تجهیزات فروشگاهی','تولید کابینت فلزی','تولید مخزن و تانکر','تولید لوازم آشپزخانه فلزی']},
          {title:'ریخته‌گری و شکل‌دهی فلز',jobs:['ریخته‌گری قطعات فلزی','آهنگری و فورج','نوردکاری فلزات','دایکست و ریخته‌گری تحت فشار','تولید قطعات پرس‌کاری‌شده']},
          {title:'پوشش و پرداخت فلزات',jobs:['آبکاری فلزات','رنگ‌آمیزی صنعتی فلز','گالوانیزه‌کاری','پولیش و پرداخت فلز','عملیات حرارتی قطعات فلزی']}
        ]},
        {title:'صنایع‌دستی و هنری',children:[
          {title:'هنرهای سفالی و سرامیکی',jobs:['سفالگری','تولید ظروف سرامیکی دست‌ساز','کاشی‌کاری هنری','لعاب‌کاری و تزئین سفال','مجسمه‌سازی سفالی']},
          {title:'هنرهای چوبی و تزئینی',jobs:['منبت‌کاری','معرق‌کاری','خراطی چوب','مشبک‌کاری','ساخت تابلوهای تزئینی']},
          {title:'هنرهای فلزی و زیورآلات',jobs:['قلم‌زنی','ساخت زیورآلات دست‌ساز','ساخت مصنوعات مسی','ساخت محصولات برنجی','میناکاری فلز']},
          {title:'هنرهای بافت و دوخت سنتی',jobs:['قالیبافی','گلیم‌بافی','جاجیم‌بافی','گلدوزی و رودوزی سنتی','چاپ و نقاشی روی پارچه']},
          {title:'محصولات چرمی و هنری',jobs:['تولید محصولات چرمی دست‌دوز','ساخت کیف دست‌دوز','ساخت عروسک دست‌ساز','ساخت شمع تزئینی','ساخت آثار هنری ترکیبی']}
        ]},
        {title:'مصالح ساختمانی و صنایع معدنی غیرفلزی',children:[
          {title:'آجر، سفال و محصولات رسی',jobs:['تولید آجر','تولید سفال ساختمانی','تولید بلوک رسی','تولید لوله سفالی','تولید قطعات نسوز رسی']},
          {title:'سیمان، بتن و گچ',jobs:['تولید سیمان','تولید بتن آماده','تولید قطعات بتنی پیش‌ساخته','تولید گچ ساختمانی','تولید پانل و بلوک گچی']},
          {title:'سنگ و فرآوری مواد معدنی',jobs:['برش سنگ ساختمانی','ساب و صیقل سنگ','تولید سنگ مصنوعی','فرآوری پودرهای معدنی','تولید مصنوعات سنگی']},
          {title:'کاشی، سرامیک و شیشه',jobs:['تولید کاشی و سرامیک','تولید چینی بهداشتی','تولید شیشه ساختمانی','فرآوری شیشه و آینه','تولید عایق معدنی']},
          {title:'عایق و فرآورده‌های ساختمانی',jobs:['تولید عایق حرارتی','تولید عایق رطوبتی','تولید پانل ساختمانی','تولید کفپوش و دیوارپوش','تولید قطعات پیش‌ساخته ساختمانی']}
        ]},
        {title:'صنایع شیمیایی و پتروشیمی',children:[
          {title:'مواد شیمیایی پایه و صنعتی',jobs:['تولید مواد شیمیایی پایه','تولید حلال‌های صنعتی','تولید اسیدها و بازهای صنعتی','تولید گازهای صنعتی','تولید مواد شیمیایی آزمایشگاهی']},
          {title:'رنگ، رزین و پوشش‌ها',jobs:['تولید رنگ ساختمانی','تولید رنگ صنعتی','تولید رزین','تولید جوهر و مرکب چاپ','تولید پوشش‌های محافظ']},
          {title:'شوینده و محصولات بهداشتی',jobs:['تولید مایع ظرفشویی','تولید مایع لباسشویی','تولید پودر شوینده','تولید سفیدکننده و جرم‌گیر','تولید محصولات پاک‌کننده سطوح']},
          {title:'پتروشیمی و مواد پلیمری پایه',jobs:['تولید مواد اولیه پلیمری','تولید گرانول پلیمری','تولید کامپاند پلیمری','تولید الیاف مصنوعی','تولید لاستیک مصنوعی']},
          {title:'چسب، افزودنی و فرآورده‌های شیمیایی',jobs:['تولید چسب صنعتی','تولید چسب ساختمانی','تولید افزودنی بتن','تولید مواد آب‌بندی','تولید فرآورده‌های شیمیایی تخصصی']}
        ]},
        {title:'صنایع پلاستیک و لاستیک',children:[
          {title:'تزریق و قالب‌گیری پلاستیک',jobs:['تزریق قطعات پلاستیکی','تولید ظروف پلاستیکی','تولید لوازم خانه پلاستیکی','تولید قطعات صنعتی پلاستیکی','تولید قطعات خودرو پلاستیکی']},
          {title:'اکستروژن و محصولات پلیمری',jobs:['تولید لوله و اتصالات پلیمری','تولید پروفیل UPVC','تولید ورق و فیلم پلاستیکی','تولید شیلنگ و تیوب','تولید فوم پلیمری']},
          {title:'بسته‌بندی پلاستیکی',jobs:['تولید بطری پلاستیکی','تولید ظروف بسته‌بندی','تولید نایلون و نایلکس','تولید فیلم استرچ و شیرینگ','تولید درپوش پلاستیکی']},
          {title:'لاستیک و قطعات لاستیکی',jobs:['تولید قطعات لاستیکی صنعتی','تولید شلنگ لاستیکی','تولید ضربه‌گیر لاستیکی','روکش و بازسازی قطعات لاستیکی','تولید محصولات لاستیکی مصرفی']},
          {title:'بازیافت و مواد اولیه پلیمری',jobs:['بازیافت ضایعات پلاستیک','آسیاب و گرانول‌سازی پلاستیک','تولید کامپاند بازیافتی','بازیافت لاستیک','تولید محصولات پلیمری بازیافتی']}
        ]},
        {title:'کاغذ، چاپ و بسته‌بندی',children:[
          {title:'کاغذ، مقوا و محصولات سلولزی',jobs:['تولید کاغذ','تولید مقوا','تولید دستمال کاغذی','تولید محصولات بهداشتی سلولزی','تولید پاکت کاغذی']},
          {title:'کارتن و بسته‌بندی کاغذی',jobs:['تولید کارتن','تولید جعبه مقوایی','تولید شانه و بسته‌بندی کاغذی','تولید لفاف کاغذی','تولید بسته‌بندی لمینتی']},
          {title:'چاپ و خدمات وابسته',jobs:['چاپ افست','چاپ دیجیتال','چاپ فلکسو','چاپ سیلک','صحافی و جلدسازی']},
          {title:'لیبل و بسته‌بندی انعطاف‌پذیر',jobs:['تولید لیبل و برچسب','تولید لفاف بسته‌بندی','تولید پاکت چندلایه','چاپ روی بسته‌بندی','تولید ملزومات بسته‌بندی']}
        ]},
        {title:'ماشین‌آلات و تجهیزات صنعتی',children:[
          {title:'ماشین‌آلات عمومی و کارگاهی',jobs:['ساخت ماشین‌آلات صنعتی','تولید دستگاه‌های کارگاهی','ساخت تجهیزات جابه‌جایی','تولید کمپرسور و پمپ','ساخت تجهیزات تهویه صنعتی']},
          {title:'ماشین‌آلات صنایع تخصصی',jobs:['ساخت ماشین‌آلات صنایع غذایی','ساخت ماشین‌آلات نساجی','ساخت ماشین‌آلات بسته‌بندی','ساخت ماشین‌آلات کشاورزی','ساخت ماشین‌آلات معدنی']},
          {title:'ابزار و قطعات صنعتی',jobs:['تولید ابزار صنعتی','ساخت قالب و فیکسچر','تولید یاتاقان و قطعات انتقال نیرو','ساخت قطعات دقیق','تولید تجهیزات اندازه‌گیری مکانیکی']},
          {title:'تجهیزات حمل‌ونقل و بالابر',jobs:['تولید بالابر صنعتی','تولید جرثقیل و تجهیزات بلندکردن','تولید نوار نقاله','ساخت تجهیزات انبارداری','مونتاژ تجهیزات حمل مواد']}
        ]},
        {title:'برق، الکترونیک و تجهیزات',children:[
          {title:'تابلو برق و تجهیزات توزیع',jobs:['تولید تابلو برق صنعتی','تولید تابلو برق ساختمانی','تولید کلید و فیوز','تولید تجهیزات کنترل و حفاظت','مونتاژ تجهیزات توزیع برق']},
          {title:'سیم، کابل و تجهیزات روشنایی',jobs:['تولید سیم و کابل','تولید کابل شبکه','تولید چراغ و تجهیزات روشنایی','تولید لامپ LED','تولید تجهیزات روشنایی صنعتی']},
          {title:'قطعات و تجهیزات الکترونیکی',jobs:['ساخت قطعات الکترونیکی','مونتاژ برد الکترونیکی','تولید منابع تغذیه','تولید تجهیزات مخابراتی','تولید تجهیزات کنترلی']},
          {title:'لوازم و تجهیزات برقی',jobs:['تولید لوازم برقی خانگی','تولید موتور الکتریکی','تولید ترانسفورماتور','تولید باتری و تجهیزات ذخیره انرژی','تولید تجهیزات برق صنعتی']}
        ]},
        {title:'خودرو و قطعات وسایل نقلیه',children:[
          {title:'قطعات خودرو و موتورسیکلت',jobs:['تولید قطعات موتور خودرو','تولید قطعات بدنه','تولید قطعات جلوبندی','تولید قطعات موتورسیکلت','تولید قطعات سیستم ترمز']},
          {title:'تجهیزات و لوازم جانبی خودرو',jobs:['تولید صندلی و تودوزی خودرو','تولید شیشه خودرو','تولید لاستیک و تیوب','تولید فیلتر خودرو','تولید لوازم جانبی خودرو']},
          {title:'بدنه، تریلر و وسایل نقلیه',jobs:['ساخت اتاق و بدنه خودرو','تولید تریلر و نیمه‌تریلر','تولید یدک‌کش','ساخت بدنه خودروهای کاربری','مونتاژ وسایل نقلیه']}
        ]},
        {title:'دارویی، بهداشتی و تجهیزات پزشکی',children:[
          {title:'دارو و فرآورده‌های سلامت',jobs:['تولید فرآورده‌های دارویی','تولید مکمل‌های مجاز','تولید فرآورده‌های گیاهی سلامت','تولید مواد اولیه دارویی','بسته‌بندی دارویی']},
          {title:'آرایشی و بهداشتی',jobs:['تولید محصولات مراقبت پوست','تولید محصولات مراقبت مو','تولید عطر و ادکلن','تولید محصولات آرایشی','تولید محصولات بهداشت فردی']},
          {title:'تجهیزات و ملزومات پزشکی',jobs:['تولید تجهیزات پزشکی','تولید ملزومات مصرفی پزشکی','تولید تجهیزات توانبخشی','تولید لوازم آزمایشگاهی','تولید تجهیزات دندانپزشکی']}
        ]}
      ]},
      {title:'خدماتی',children:[
        {title:'خودرو و موتورسیکلت',children:[
          {title:'تعمیرات مکانیکی',jobs:['مکانیکی خودرو','تعمیر موتور خودرو','تعمیر گیربکس','تعمیر جلوبندی','تعمیر سیستم تعلیق']},
          {title:'برق و الکترونیک خودرو',jobs:['برق خودرو','تعمیر ECU','نصب تجهیزات برقی خودرو','باتری‌سازی','عیب‌یابی الکترونیکی خودرو']},
          {title:'بدنه و ظاهر خودرو',jobs:['صافکاری','نقاشی خودرو','صافکاری بدون رنگ','تزئینات و تودوزی خودرو','پولیش و دیتیلینگ خودرو']},
          {title:'خدمات موتورسیکلت',jobs:['تعمیر موتورسیکلت','برق موتورسیکلت','تعمیر سیستم انتقال قدرت','پنچرگیری موتورسیکلت','سرویس دوره‌ای موتورسیکلت']}
        ]},
        {title:'تأسیسات و خدمات ساختمان',children:[
          {title:'تأسیسات آب و فاضلاب',jobs:['لوله‌کشی آب و فاضلاب','نصب و تعمیر پمپ آب','رفع نشتی و گرفتگی لوله','نصب تجهیزات بهداشتی','اجرای سیستم آبرسانی']},
          {title:'گرمایشی و سرمایشی',jobs:['تعمیر پکیج','نصب و تعمیر کولر','نصب و تعمیر چیلر','تعمیر موتورخانه','نصب سیستم گرمایش از کف']},
          {title:'برق و ایمنی ساختمان',jobs:['برق‌کاری ساختمان','نصب دوربین مداربسته','نصب سیستم اعلام حریق','نصب دزدگیر','هوشمندسازی ساختمان']},
          {title:'آسانسور و تجهیزات مکانیکی',jobs:['نصب و تعمیر آسانسور','سرویس پله‌برقی','تعمیر درب اتوماتیک','نصب بالابر ساختمانی','سرویس تجهیزات مکانیکی']},
          {title:'نماسازی و تکمیل ساختمان',jobs:['کاشی‌کاری و سرامیک‌کاری','نقاشی ساختمان','گچ‌کاری و سفیدکاری','کناف و سقف کاذب','کف‌سازی و سنگ‌کاری']}
        ]},
        {title:'لوازم خانگی و تجهیزات',children:[
          {title:'لوازم سرمایشی و گرمایشی',jobs:['تعمیر یخچال و فریزر','تعمیر کولر گازی','تعمیر بخاری و آبگرمکن','تعمیر پکیج خانگی','تعمیر جاروبرقی']},
          {title:'لوازم آشپزخانه',jobs:['تعمیر ماشین لباسشویی','تعمیر ماشین ظرفشویی','تعمیر اجاق گاز','تعمیر مایکروویو','تعمیر هود']},
          {title:'تجهیزات صوتی و تصویری',jobs:['تعمیر تلویزیون','تعمیر سیستم صوتی','تعمیر تجهیزات تصویری','نصب تجهیزات صوتی','تعمیر گیرنده دیجیتال']}
        ]},
        {title:'الکترونیک و رایانه',children:[
          {title:'تلفن همراه و ارتباطات',jobs:['تعمیر تلفن همراه','تعمیر تبلت','تعمیر تجهیزات مخابراتی','تعمیر تجهیزات شبکه','خدمات نرم‌افزاری تلفن همراه']},
          {title:'رایانه و تجهیزات جانبی',jobs:['تعمیر رایانه','تعمیر لپ‌تاپ','تعمیر چاپگر','تعمیر تجهیزات ذخیره‌سازی','اسمبل و ارتقای رایانه']},
          {title:'نرم‌افزار و خدمات دیجیتال',jobs:['نصب و پشتیبانی نرم‌افزار','راه‌اندازی شبکه','پشتیبانی رایانه','بازیابی اطلاعات','طراحی و پشتیبانی وب']}
        ]},
        {title:'خوراک و پذیرایی',children:[
          {title:'رستوران و غذای ایرانی',jobs:['رستوران ایرانی','چلوکبابی','تهیه غذای سنتی','آش و حلیم‌فروشی','کترینگ غذای ایرانی']},
          {title:'فست‌فود و غذای سریع',jobs:['فست‌فود','ساندویچی','پیتزافروشی','برگر و سوخاری','تهیه غذای بیرون‌بر']},
          {title:'کافه، نوشیدنی و دسر',jobs:['کافی‌شاپ','آبمیوه و بستنی‌فروشی','چایخانه و قهوه‌خانه','دسر و شیرینی‌فروشی','کافه نانوایی']},
          {title:'غذاهای آماده و تخصصی',jobs:['تهیه غذای شرکتی','غذای رژیمی','غذای سرد و سالادبار','تهیه غذای مراسم','آشپزخانه مرکزی']},
          {title:'نان و شیرینی',jobs:['نانوایی','قنادی','شیرینی‌پزی','کیک و دسر سفارشی','بیسکویت و کلوچه‌پزی']}
        ]},
        {title:'آرایش و پیرایش',children:[
          {title:'پیرایش و آرایش مو',jobs:['آرایشگاه مردانه','آرایشگاه زنانه','پیرایش و اصلاح','رنگ و مش مو','بافت و اکستنشن مو']},
          {title:'زیبایی و مراقبت پوست',jobs:['پاکسازی پوست','مراقبت پوست','میکاپ و گریم','اصلاح و طراحی ابرو','اپیلاسیون']},
          {title:'خدمات ناخن و تخصصی',jobs:['خدمات ناخن','کاشت و ترمیم ناخن','مانیکور و پدیکور','ماساژ و مراقبت بدن','خدمات زیبایی مجاز']}
        ]},
        {title:'خدمات شخصی و روزمره',children:[
          {title:'شست‌وشو و نظافت',jobs:['خشکشویی','شست‌وشوی لباس','قالیشویی','مبل‌شویی','نظافت ساختمان']},
          {title:'عکاسی، چاپ و تکثیر',jobs:['خدمات عکاسی','عکاسی مراسم','چاپ و تکثیر','خدمات فتوکپی','خدمات طراحی و چاپ']},
          {title:'تعمیرات و خدمات عمومی',jobs:['تعمیر کفش','کلیدسازی','تعمیر ساعت','تعمیر دوچرخه','بسته‌بندی و جابه‌جایی']}
        ]},
        {title:'خدمات آموزشی',children:[
          {title:'آموزش عمومی و تقویتی',jobs:['آموزشگاه علمی و تقویتی','تدریس خصوصی','آمادگی آزمون‌ها','آموزش پیش‌دبستانی','آموزش سوادآموزی']},
          {title:'آموزش زبان و مهارت‌های ارتباطی',jobs:['آموزشگاه زبان خارجی','آموزش زبان فارسی به غیرفارسی‌زبانان','آموزش فن بیان','آموزش مکالمه و مهارت‌های ارتباطی']},
          {title:'آموزش فنی و مهارتی',jobs:['آموزشگاه فنی و حرفه‌ای آزاد','آموزش مهارت‌های رایانه‌ای','آموزش حسابداری و امور مالی','آموزش مهارت‌های کسب‌وکار','آموزش مهارت‌های صنعتی']},
          {title:'آموزش تخصصی و سازمانی',jobs:['آموزش‌های تخصصی سازمانی','آموزش مدیریت و منابع انسانی','آموزش ایمنی و بهداشت کار','آموزش کشاورزی و دامپروری']}
        ]},
        {title:'خدمات فرهنگی',children:[
          {title:'مراکز و فعالیت‌های فرهنگی',jobs:['مرکز فرهنگی و فرهنگسرا','خانه فرهنگ','کانون فرهنگی','برگزاری رویدادهای فرهنگی','خدمات فرهنگی و اجتماعی']},
          {title:'کتاب، نشر و مطالعات',jobs:['کتابخانه و خدمات کتابداری','کتاب‌فروشی فرهنگی','خدمات نشر و آماده‌سازی کتاب','پژوهش و مطالعات فرهنگی','خدمات آرشیو و اسناد']},
          {title:'رسانه و محتوای فرهنگی',jobs:['تولید محتوای فرهنگی','خدمات رسانه‌ای فرهنگی','برگزاری نشست و همایش فرهنگی','فعالیت‌های ترویج کتاب‌خوانی']}
        ]},
        {title:'خدمات هنری',children:[
          {title:'هنرهای تجسمی و صنایع خلاق',jobs:['آتلیه نقاشی و طراحی','آموزشگاه هنرهای تجسمی','خدمات تصویرسازی','خدمات مجسمه‌سازی و سفال هنری','طراحی و اجرای آثار هنری']},
          {title:'موسیقی و هنرهای اجرایی',jobs:['آموزشگاه آزاد موسیقی','خدمات استودیوی ضبط موسیقی','اجرای موسیقی و برنامه هنری','خدمات تئاتر و نمایش','خدمات گروه‌های هنری']},
          {title:'هنرهای تصویری و تولید آثار',jobs:['خدمات فیلم‌سازی','تولید آثار پویانمایی','خدمات تدوین و صداگذاری','عکاسی هنری','خدمات طراحی صحنه و لباس']},
          {title:'هنرهای سنتی و کاربردی',jobs:['خدمات خوشنویسی','طراحی و اجرای هنرهای سنتی','مرمت آثار هنری','طراحی صنایع‌دستی','خدمات هنری و تزئینی']}
        ]},
        {title:'خدمات تخصصی و حرفه‌ای',children:[
          {title:'خدمات مالی و اداری',jobs:['خدمات حسابداری','تنظیم اسناد مالی','خدمات دفتری و اداری','خدمات مالیاتی مجاز','تایپ و ترجمه']},
          {title:'طراحی، رسانه و تبلیغات',jobs:['طراحی گرافیک','خدمات تبلیغاتی','تولید محتوای رسانه‌ای','عکاسی صنعتی','طراحی دکوراسیون']},
          {title:'مشاوره و خدمات کارشناسی',jobs:['مشاوره کسب‌وکار','مشاوره مدیریت','خدمات کارشناسی فنی','مشاوره تخصصی','خدمات مهندسی مجاز']}
        ]}
      ]},
      {title:'توزیعی',children:[
        {title:'مواد غذایی و خواربار',children:[
          {title:'خواربار و اقلام روزمره',jobs:['خواربارفروشی','سوپرمارکت','فروشگاه مواد غذایی','فروشگاه محصولات بسته‌بندی','فروشگاه شبانه‌روزی']},
          {title:'گوشت، مرغ و فرآورده‌های پروتئینی',jobs:['قصابی','مرغ‌فروشی','فروشگاه ماهی و آبزیان','فروشگاه فرآورده‌های پروتئینی','فروشگاه محصولات منجمد']},
          {title:'میوه، سبزی و محصولات کشاورزی',jobs:['میوه‌فروشی','سبزی‌فروشی','خشکبارفروشی','حبوبات و غلات‌فروشی','فروشگاه محصولات ارگانیک']},
          {title:'نان، شیرینی و تنقلات',jobs:['نان‌فروشی','شیرینی‌فروشی','آجیل و خشکبار','شکلات و تنقلات‌فروشی','فروشگاه محصولات قنادی']},
          {title:'نوشیدنی و محصولات خاص',jobs:['عطاری','فروشگاه چای و قهوه','فروشگاه نوشیدنی','فروشگاه محصولات رژیمی','فروشگاه مکمل‌های غذایی مجاز']}
        ]},
        {title:'پوشاک و کفش',children:[
          {title:'پوشاک مردانه و زنانه',jobs:['فروش پوشاک مردانه','فروش پوشاک زنانه','فروش لباس مجلسی','فروش لباس راحتی','فروش لباس زیر']},
          {title:'پوشاک کودک و تخصصی',jobs:['فروش لباس کودک و نوزاد','فروش لباس ورزشی','فروش لباس کار','فروش لباس فرم','فروش لباس سنتی']},
          {title:'پارچه و ملزومات خیاطی',jobs:['پارچه‌فروشی','فروش لوازم خیاطی','فروش نخ و کاموا','فروش ملزومات نساجی','فروش پرده و منسوجات خانگی']},
          {title:'کیف، کفش و چرم',jobs:['کفش‌فروشی','کیف‌فروشی','فروش محصولات چرمی','فروش چمدان و لوازم سفر','فروش کمربند و اکسسوری']}
        ]},
        {title:'لوازم و تجهیزات',children:[
          {title:'لوازم خانگی و آشپزخانه',jobs:['فروش لوازم خانگی','فروش لوازم آشپزخانه','فروش ظروف و بلور','فروش مبلمان و سرویس خواب','فروش فرش و موکت']},
          {title:'ابزار، یراق و تجهیزات صنعتی',jobs:['فروش ابزارآلات','فروش یراق‌آلات','فروش تجهیزات صنعتی','فروش ماشین‌آلات کارگاهی','فروش تجهیزات ایمنی']},
          {title:'قطعات و لوازم خودرو',jobs:['فروش قطعات خودرو','فروش لوازم موتورسیکلت','فروش لاستیک و باتری','فروش روغن و فیلتر','فروش لوازم جانبی خودرو']},
          {title:'رایانه، موبایل و الکترونیک',jobs:['فروش تجهیزات رایانه','فروش تلفن همراه','فروش لوازم جانبی موبایل','فروش تجهیزات شبکه','فروش قطعات الکترونیکی']},
          {title:'مصالح و تجهیزات ساختمان',jobs:['فروش لوازم ساختمانی','فروش شیرآلات و تجهیزات بهداشتی','فروش رنگ و ابزار نقاشی','فروش کاشی و سرامیک','فروش تأسیسات ساختمانی']}
        ]},
        {title:'آرایشی و بهداشتی',children:[
          {title:'آرایشی و مراقبت پوست و مو',jobs:['فروش لوازم آرایشی','فروش محصولات مراقبت پوست','فروش محصولات مراقبت مو','فروش عطر و ادکلن','فروش محصولات بهداشت فردی']},
          {title:'بهداشتی و سلولزی',jobs:['فروش محصولات بهداشتی','فروش محصولات سلولزی','فروش شوینده و پاک‌کننده','فروش محصولات بهداشت کودک','فروش تجهیزات بهداشتی']},
          {title:'تجهیزات و ملزومات تخصصی',jobs:['فروش تجهیزات آرایشگاهی','فروش ملزومات پزشکی مجاز','فروش تجهیزات ورزشی','فروش محصولات سلامت‌محور مجاز','فروش لوازم و تجهیزات حرفه‌ای']}
        ]}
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
    }).join('');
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
