async function renderAttendance(){
 $('mainContent').innerHTML='<div class="heading"><div><h1>حضور و غیاب و کارکرد</h1><p>ورود گروهی فایل اکسل یا CSV، کنترل خطاها و ثبت پیش‌نویس کارکرد</p></div></div><section class="panel"><h2>ورود گروهی از فایل</h2><p class="muted">فایل باید در ردیف اول عنوان ستون‌ها و در ردیف‌های بعد اطلاعات داشته باشد. ستون‌های الزامی: employee_code، work_date، worked_minutes. ستون‌های اختیاری: overtime_minutes، late_minutes، early_leave_minutes، absence_minutes، paid_leave_minutes، unpaid_leave_minutes، arduous_minutes. عنوان‌های فارسی معادل نیز پذیرفته می‌شوند.</p><form id="attendanceImportForm"><div class="form-grid"><div class="field full"><label>انتخاب فایل اکسل یا CSV (حداکثر ۵ مگابایت و ۲۰۰۰ ردیف)</label><input id="attendanceImportFile" type="file" accept=".xlsx,.csv,.txt" required></div></div><div class="form-actions"><button class="primary" type="submit">بررسی و پیش‌نمایش فایل</button></div><div id="attendanceImportStatus" class="status"></div></form></section><section class="panel"><h2>نتیجه پیش‌نمایش</h2><div id="attendanceImportPreview" class="muted">هنوز فایلی بررسی نشده است.</div></section><section class="panel"><h2>سوابق کارکرد ثبت‌شده</h2><div id="attendanceRecords" class="muted">در حال دریافت...</div></section>';
 let currentBatch=null;
 const form=$('attendanceImportForm');
 form.onsubmit=async event=>{
  event.preventDefault();
  const file=$('attendanceImportFile').files[0];
  if(!file)return;
  const body=new FormData();body.append('file',file);
  const headers={'Accept':'application/json','Authorization':'Bearer '+(localStorage.getItem(tokenKey)||'')};
  if(activeBusinessId)headers['X-Business-Id']=String(activeBusinessId);
  $('attendanceImportStatus').textContent='در حال خواندن و اعتبارسنجی فایل...';
  $('attendanceImportPreview').textContent='در حال ساخت پیش‌نمایش...';
  try{
   const response=await fetch(API+'/payroll/attendance-imports/preview',{method:'POST',headers,body});
   const result=await response.json().catch(()=>({}));
   if(!response.ok)throw new Error(result?.error?.message||'فایل قابل پردازش نیست.');
   currentBatch=result.data;
   const rows=currentBatch.rows||[];
   const summary=result.summary||{};
   $('attendanceImportStatus').textContent='فایل بررسی شد: '+summary.total+' ردیف؛ '+summary.valid+' ردیف معتبر و '+summary.invalid+' ردیف دارای خطا.';
   $('attendanceImportPreview').innerHTML='<div class="toolbar"><span class="status-pill">کل: '+summary.total+'</span><span class="status-pill">معتبر: '+summary.valid+'</span><span class="status-pill">خطادار: '+summary.invalid+'</span></div><div class="table-wrap"><table><thead><tr><th>ردیف فایل</th><th>کد پرسنلی</th><th>تاریخ</th><th>کارکرد</th><th>اضافه‌کاری</th><th>وضعیت / خطا</th></tr></thead><tbody>'+rows.map(r=>'<tr><td>'+r.row_number+'</td><td>'+esc(r.employee_code)+'</td><td>'+esc(r.work_date)+'</td><td>'+esc(r.worked_minutes)+'</td><td>'+esc(r.overtime_minutes)+'</td><td>'+(r.valid?'<span class="status-pill">معتبر</span>':'<span class="status">'+esc((r.errors||[]).join('؛ '))+'</span>')+'</td></tr>').join('')+'</tbody></table></div>'+(summary.invalid===0&&currentBatch.status!=='committed'?'<div class="form-actions"><button class="primary" id="commitAttendanceImport">ثبت ردیف‌ها به‌صورت پیش‌نویس</button></div>':'')+(currentBatch.status==='committed'?'<p class="status">این فایل قبلاً ثبت شده است.</p>':'');
   const commit=$('commitAttendanceImport');
   if(commit)commit.onclick=async()=>{
    if(!confirm('تمام '+summary.valid+' ردیف معتبر به‌صورت پیش‌نویس کارکرد ثبت شود؟'))return;
    commit.disabled=true;commit.textContent='در حال ثبت...';
    try{await payrollApi('/payroll/attendance-imports/'+currentBatch.id+'/commit',{method:'POST',body:'{}'});$('attendanceImportStatus').textContent='ردیف‌ها به‌صورت پیش‌نویس ثبت شدند؛ برای اثرگذاری در محاسبات باید تأیید شوند.';currentBatch.status='committed';await renderAttendance();}
    catch(error){$('attendanceImportStatus').textContent=error.message;commit.disabled=false;commit.textContent='ثبت ردیف‌ها به‌صورت پیش‌نویس';}
   };
  }catch(error){$('attendanceImportStatus').textContent=error.message;$('attendanceImportPreview').textContent='پیش‌نمایش انجام نشد.';}
 };
 try{
  const result=await payrollApi('/payroll/attendance?per_page=100');
  const rows=result.data?.data||[];
  $('attendanceRecords').innerHTML=rows.length?'<div class="table-wrap"><table><thead><tr><th>تاریخ</th><th>پرسنل</th><th>کارکرد</th><th>اضافه‌کاری</th><th>غیبت</th><th>وضعیت</th><th>عملیات</th></tr></thead><tbody>'+rows.map(r=>'<tr><td>'+esc(r.work_date)+'</td><td>'+esc((r.employee?.first_name||'')+' '+(r.employee?.last_name||''))+' ('+esc(r.employee?.employee_code||'')+')</td><td>'+esc(r.worked_minutes)+'</td><td>'+esc(r.overtime_minutes)+'</td><td>'+esc(r.absence_minutes)+'</td><td>'+esc(r.status)+'</td><td>'+(r.status==='draft'?'<button class="secondary" data-approve-attendance="'+r.id+'">تأیید کارکرد</button>':'—')+'</td></tr>').join('')+'</tbody></table></div>':'هنوز رکورد کارکردی ثبت نشده است.';
  $('attendanceRecords').querySelectorAll('[data-approve-attendance]').forEach(button=>button.onclick=async()=>{if(!confirm('رکورد کارکرد تأیید شود؟'))return;try{await payrollApi('/payroll/attendance/'+button.dataset.approveAttendance+'/approve',{method:'POST',body:'{}'});await renderAttendance()}catch(error){alert(error.message)}});
 }catch(error){$('attendanceRecords').textContent=error.message;}
}
