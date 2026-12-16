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
    $typeLabels = ['receipt' => 'رسید دریافت وجه', 'payment' => 'حواله پرداخت وجه', 'transfer' => 'رسید انتقال بین حساب‌ها'];
    $currencyLabel = $business->base_currency === 'IRT' ? 'تومان' : 'ریال';
@endphp
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $typeLabels[$transaction->type] ?? 'سند خزانه' }} {{ $transaction->number }} | کارگزار</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f2f2f2;color:#171717;font-family:Tahoma,Arial,sans-serif;font-size:12px;line-height:1.9}.paper{width:210mm;min-height:297mm;margin:20px auto;background:#fff;padding:15mm;border:1px solid #ddd}.toolbar{width:210mm;margin:12px auto;display:flex;justify-content:flex-end;gap:8px}.toolbar button{border:1px solid #bbb;background:#fff;border-radius:5px;padding:8px 14px;cursor:pointer}.head{display:flex;justify-content:space-between;align-items:flex-start;border-bottom:2px solid #222;padding-bottom:14px}.brand{display:flex;gap:10px;align-items:center}.logo{width:42px;height:42px;background:#e30613;color:white;border-radius:7px;display:grid;place-items:center;font-size:22px;font-weight:bold}.brand h1{font-size:18px;margin:0}.brand small{color:#555}.doctype{text-align:left}.doctype h2{margin:0 0 5px;font-size:18px}.meta{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin:15px 0}.meta div,.party{border:1px solid #ccc;padding:9px;border-radius:4px}.meta b,.party b{display:block;color:#444;font-size:10px}.parties{display:grid;grid-template-columns:1fr 1fr;gap:10px}.parties h3{margin:0 0 5px;font-size:12px}table{width:100%;border-collapse:collapse;margin-top:18px}th,td{border:1px solid #aaa;padding:9px;text-align:right}th{background:#f2f2f2}.amount{font-size:20px;font-weight:bold;text-align:center;border:2px solid #222;padding:16px;margin-top:20px}.notes{border:1px solid #bbb;padding:9px;margin-top:16px;min-height:45px}.signatures{display:grid;grid-template-columns:1fr 1fr 1fr;gap:20px;margin-top:70px;text-align:center}.signatures div{border-top:1px solid #aaa;padding-top:8px}.foot{border-top:1px solid #aaa;margin-top:35px;padding-top:8px;text-align:center;color:#555;font-size:10px}
@media print{@page{size:A4;margin:0}body{background:#fff}.paper{margin:0;border:0;width:210mm;min-height:297mm;padding:14mm}.toolbar{display:none}*{-webkit-print-color-adjust:exact;print-color-adjust:exact}}
</style></head>
<body><div class="toolbar"><button onclick="window.print()">چاپ سند</button><button onclick="window.close()">بستن</button></div>
<article class="paper">
<header class="head"><div class="brand"><div class="logo">ک</div><div><h1>کارگزار</h1><small>{{ $business->display_name }}</small></div></div><div class="doctype"><h2>{{ $typeLabels[$transaction->type] ?? 'سند خزانه' }}</h2><div>شماره: <strong>{{ $transaction->number }}</strong></div><div>تاریخ: {{ $formatJalali($transaction->transaction_date) }}</div></div></header>
<div class="meta"><div><b>وضعیت</b>{{ $transaction->status === 'reversed' ? 'برگشت‌شده' : 'قطعی' }}</div><div><b>شماره سند حسابداری</b>{{ $transaction->journalEntry?->number ?? '—' }}</div><div><b>واحد پول</b>{{ $currencyLabel }}</div></div>
<div class="parties"><section class="party"><h3>حساب خزانه</h3><b>حساب</b>{{ $transaction->cashAccount?->name ?? '—' }}<b>نوع حساب</b>{{ $transaction->cashAccount?->kind ?? '—' }}</section><section class="party"><h3>طرف حساب / مقصد</h3><b>نام</b>{{ $transaction->party?->name ?? ($transaction->relatedCashAccount?->name ?? '—') }}<b>شناسه</b>{{ $transaction->party?->national_id ?? '—' }}</section></div>
<table><tbody><tr><th>شرح عملیات</th><td>{{ $transaction->description ?: '—' }}</td></tr><tr><th>شماره پیگیری / مرجع</th><td>{{ $transaction->reference ?: '—' }}</td></tr></tbody></table>
<div class="amount">{{ number_format((float) $transaction->amount) }} {{ $currencyLabel }}</div>
<div class="notes"><b>توضیحات تکمیلی:</b> {{ $transaction->description ?: '—' }}</div>
<div class="signatures"><div>مهر و امضای تحویل‌دهنده</div><div>امضای دریافت‌کننده</div><div>تأیید حسابداری</div></div>
<footer class="foot">این سند توسط سامانه حسابداری کارگزار تهیه شده است.</footer>
</article></body></html>
