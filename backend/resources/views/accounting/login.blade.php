<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#E30613">
<title>ورود به حسابداری کارگزار</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<style>
:root{--red:#E30613;--purple:#171a32;--ink:#f7f6fc;--muted:#c0bed0;--line:#77758f;--bg:#101222;--panel:#191b33}*{box-sizing:border-box}body{margin:0;min-height:100vh;background:radial-gradient(circle at 50% 10%,#20213d 0%,#101222 58%);font-family:Vazirmatn,Tahoma,sans-serif;color:var(--ink);display:grid;place-items:center;padding:22px}.login-wrap{width:min(440px,100%)}.brand{text-align:center;margin-bottom:22px}.mark{width:72px;height:58px;object-fit:contain}.brand strong{display:block;font-size:20px;margin-top:8px;color:#fff}.brand small{color:var(--muted);font-size:11px}.card{background:var(--panel);border:1px solid var(--line);border-radius:15px;padding:26px;box-shadow:0 18px 55px #05061166}.card h1{font-size:19px;margin:0 0 7px;color:#fff}.desc{font-size:12px;color:var(--muted);line-height:2;margin:0 0 18px}.field{display:grid;gap:7px;margin:12px 0}.field label{font-size:11px;font-weight:700;color:#fff}.field input{width:100%;border:1px solid var(--line);background:#111429;color:#fff;border-radius:8px;padding:13px;font:inherit;outline:0}.field input:focus{border-color:#fff;box-shadow:0 0 0 2px #ffffff18}.btn{width:100%;border:1px solid var(--red);border-radius:8px;padding:13px;background:var(--red);color:white;font:700 12px Vazirmatn;cursor:pointer;margin-top:8px}.btn:disabled{opacity:.55;cursor:wait}.msg{min-height:24px;color:var(--muted);font-size:11px;margin-top:10px;line-height:1.8}.divider{display:flex;align-items:center;gap:10px;color:var(--muted);font-size:10px;margin:19px 0}.divider:before,.divider:after{content:"";height:1px;background:var(--line);flex:1}.main-link{display:block;text-align:center;text-decoration:none;border:1px solid var(--line);background:#20223d;color:#fff;border-radius:8px;padding:11px;font-size:11px;font-weight:700}.back{display:block;text-align:center;color:var(--muted);font-size:10px;text-decoration:none;margin-top:18px}.hidden{display:none!important}
</style>
</head>
<body>
<main class="login-wrap">
 <header class="brand"><img class="mark" src="/kargozar-pwa.svg" alt="کارگزار"><strong>حسابداری کارگزار</strong><small>ورود به فضای اختصاصی کسب‌وکار</small></header>
 <section class="card">
  <h1>ورود به نرم‌افزار حسابداری</h1>
  <p class="desc">با همان شماره موبایلی که در کارگزار ثبت کرده‌اید وارد شوید. حساب کاربری و اطلاعات ورود شما مشترک است.</p>
  <form id="loginForm">
   <div class="field"><label for="mobile">شماره موبایل</label><input id="mobile" name="mobile" inputmode="numeric" autocomplete="tel" maxlength="11" placeholder="09xxxxxxxxx" required></div>
   <div class="field hidden" id="codeField"><label for="code">کد یک‌بارمصرف</label><input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="5" placeholder="کد پیامک‌شده"></div>
   <button class="btn" id="submitBtn" type="submit">دریافت کد ورود</button>
   <div class="msg" id="message" role="status"></div>
  </form>
  <div class="divider">یا</div>
  <a class="main-link" href="/?login=1&amp;return_to=%2Faccounting#account">ورود از صفحه اصلی کارگزار</a>
 </section>
 <a class="back" href="/">بازگشت به وب‌سایت کارگزار</a>
</main>
<script>
const API='/api/v1', tokenKey='kargozar_access_token';
const form=document.getElementById('loginForm'), mobileEl=document.getElementById('mobile'), codeEl=document.getElementById('code'), codeField=document.getElementById('codeField'), button=document.getElementById('submitBtn'), message=document.getElementById('message');
let requested=false;
function normalize(v){return String(v||'').replace(/[۰-۹]/g,d=>'۰۱۲۳۴۵۶۷۸۹'.indexOf(d)).replace(/[٠-٩]/g,d=>'٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/\s/g,'')}
async function api(path,options={}){const headers={'Accept':'application/json','Content-Type':'application/json',...(options.headers||{})};const token=localStorage.getItem(tokenKey);if(token)headers.Authorization='Bearer '+token;const response=await fetch(API+path,{...options,headers});const data=await response.json().catch(()=>({}));if(!response.ok)throw new Error(data?.error?.message||'ارتباط با سرور برقرار نشد.');return data}
(async()=>{const token=localStorage.getItem(tokenKey);if(!token)return;try{await api('/me');location.replace('/accounting')}catch(e){if(e.status===401){localStorage.removeItem(tokenKey);return}message.textContent='توکن ورود موجود است، اما بررسی حساب با خطای سرور روبه‌رو شد: '+e.message+'؛ نشست حذف نشده است.'}})();
form.addEventListener('submit',async e=>{e.preventDefault();button.disabled=true;message.textContent='';try{const mobile=normalize(mobileEl.value),code=normalize(codeEl.value);if(!/^09\d{9}$/.test(mobile))throw new Error('شماره موبایل معتبر وارد کنید.');if(!requested){const requestedResult=await api('/auth/otp/request',{method:'POST',body:JSON.stringify({mobile})});requested=true;codeField.classList.remove('hidden');button.textContent='تأیید کد و ورود';message.textContent=requestedResult.test_mode?'ورود آزمایشی فعال است؛ کد آزمایشی تعریف‌شده در تنظیمات را وارد کنید.':'کد ورود ارسال شد.';codeEl.focus()}else{if(!/^\d{5}$/.test(code))throw new Error('کد پنج‌رقمی را وارد کنید.');const result=await api('/auth/otp/verify',{method:'POST',body:JSON.stringify({mobile,code})});const data=result?.data||{};if(!data.access_token)throw new Error('پاسخ ورود معتبر نیست.');localStorage.setItem(tokenKey,data.access_token);localStorage.setItem('kargozar_mobile',mobile);if(data.customer?.full_name)localStorage.setItem('kargozar_full_name',data.customer.full_name);location.replace('/accounting')}}catch(error){message.textContent=error.message}finally{button.disabled=false}});
</script>
</body></html>
