@php
    $formatJalali = static function ($date): string {
        if (! $date) {
            return '—';
        }
        if (class_exists(IntlDateFormatter::class)) {
            $formatter = new IntlDateFormatter('fa_IR@calendar=persian', IntlDateFormatter::NONE, IntlDateFormatter::NONE, 'Asia/Tehran', IntlDateFormatter::TRADITIONAL, 'yyyy/MM/dd');
            $formatted = $formatter->format($date);
            if ($formatted !== false) {
                return $formatted;
            }
        }
        return $date->format('Y/m/d');
    };
    $kindLabels = ['opening' => 'موجودی افتتاحیه', 'increase' => 'افزایش موجودی', 'decrease' => 'کاهش موجودی'];
    $currencyLabel = $business->base_currency === 'IRT' ? 'تومان' : 'ریال';
@endphp
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $kindLabels[$adjustment->kind] ?? 'تعدیل موجودی' }} {{ $adjustment->number }} | کارگزار</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f2f2f2;color:#171717;font-family:Tahoma,Arial,sans-serif;font-size:12px;line-height:1.9}.paper{width:210mm;min-height:297mm;margin:20px auto;background:#fff;padding:15mm;border:1px solid #ddd}.toolbar{width:210mm;margin:12px auto;display:flex;justify-content:flex-end;gap:8px}.toolbar button{border:1px solid #bbb;background:#fff;border-radius:5px;padding:8px 14px;cursor:pointer}.head{display:flex;justify-content:space-between;align-items:flex-start;border-bottom:2px solid #222;padding-bottom:14px}.brand{display:flex;gap:10px;align-items:center}.logo{width:42px;height:42px;background:#e30613;color:white;border-radius:7px;display:grid;place-items:center;font-size:22px;font-weight:bold}.brand h1{font-size:18px;margin:0}.brand small{color:#555}.doctype{text-align:left}.doctype h2{margin:0 0 5px;font-size:18px}.meta{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin:15px 0}.meta div{border:1px solid #ccc;padding:9px;border-radius:4px}.meta b{display:block;color:#444;font-size:10px}table{width:100%;border-collapse:collapse;margin-top:18px}th,td{border:1px solid #aaa;padding:9px;text-align:right}th{background:#f2f2f2}.num{text-align:center}.notes{border:1px solid #bbb;padding:9px;margin-top:16px;min-height:45px}.signatures{display:grid;grid-template-columns:1fr 1fr 1fr;gap:20px;margin-top:70px;text-align:center}.signatures div{border-top:1px solid #aaa;padding-top:8px}.foot{border-top:1px solid #aaa;margin-top:35px;padding-top:8px;text-align:center;color:#555;font-size:10px}
@media print{@page{size:A4;margin:0}body{background:#fff}.paper{margin:0;border:0;width:210mm;min-height:297mm;padding:14mm}.toolbar{display:none}*{-webkit-print-color-adjust:exact;print-color-adjust:exact}}
</style></head>
<body><div class="toolbar"><button onclick="window.print()">چاپ سند</button><button onclick="window.close()">بستن</button></div>
<article class="paper">
<header class="head"><div class="brand"><div class="logo">ک</div><div><h1>کارگزار</h1><small>{{ $business->display_name }}</small></div></div><div class="doctype"><h2>{{ $kindLabels[$adjustment->kind] ?? 'تعدیل موجودی' }}</h2><div>شماره: <strong>{{ $adjustment->number }}</strong></div><div>تاریخ: {{ $formatJalali($adjustment->adjustment_date) }}</div></div></header>
<div class="meta"><div><b>وضعیت</b>{{ $adjustment->status === 'issued' ? 'قطعی' : 'پیش‌نویس' }}</div><div><b>انبار</b>{{ $adjustment->warehouse->name }}</div><div><b>واحد پول</b>{{ $currencyLabel }}</div></div>
<table><thead><tr><th class="num">ردیف</th><th>کد کالا</th><th>شرح کالا</th><th>واحد</th><th class="num">تعداد</th><th class="num">بهای واحد</th><th class="num">ارزش</th></tr></thead><tbody>
@foreach($adjustment->lines as $line)
<tr><td class="num">{{ $loop->iteration }}</td><td>{{ $line->item_code_snapshot }}</td><td>{{ $line->item_name_snapshot }}</td><td>{{ $line->unit_snapshot }}</td><td class="num">{{ number_format((float) $line->quantity, 3) }}</td><td class="num">{{ number_format((float) $line->unit_cost) }}</td><td class="num">{{ number_format((float) $line->total_cost) }}</td></tr>
@endforeach
</tbody></table>
<div class="meta"><div><b>شماره سند حسابداری</b>{{ $adjustment->journalEntry?->number ?? '—' }}</div><div><b>جمع ارزش</b>{{ number_format((float) $adjustment->lines->sum('total_cost')) }} {{ $currencyLabel }}</div><div><b>نوع عملیات</b>{{ $kindLabels[$adjustment->kind] ?? $adjustment->kind }}</div></div>
<div class="notes"><b>شرح:</b> {{ $adjustment->description ?: '—' }}</div>
<div class="signatures"><div>تنظیم‌کننده</div><div>مسئول انبار</div><div>تأیید حسابداری</div></div>
<footer class="foot">این سند توسط سامانه حسابداری کارگزار تهیه شده است.</footer>
</article></body></html>
