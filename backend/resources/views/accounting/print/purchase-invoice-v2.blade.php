@php
    $formatJalali = static function ($date): string {
        if (! $date) {
            return '—';
        }
        if (class_exists(\\IntlDateFormatter::class)) {
            $formatter = new \\IntlDateFormatter(
                'fa_IR@calendar=persian',
                \\IntlDateFormatter::NONE,
                \\IntlDateFormatter::NONE,
                'Asia/Tehran',
                \\IntlDateFormatter::TRADITIONAL,
                'yyyy/MM/dd'
            );
            $formatted = $formatter->format($date);
            if ($formatted !== false) {
                return $formatted;
            }
        }

        return $date->format('Y/m/d');
    };
@endphp
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>فاکتور خرید {{ $invoice->number }} | کارگزار</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f2f2f2;color:#171717;font-family:Tahoma,Arial,sans-serif;font-size:12px;line-height:1.9}.paper{width:210mm;min-height:297mm;margin:20px auto;background:#fff;padding:15mm;border:1px solid #ddd}.toolbar{width:210mm;margin:12px auto;display:flex;justify-content:flex-end;gap:8px}.toolbar button{border:1px solid #bbb;background:#fff;border-radius:5px;padding:8px 14px;cursor:pointer}.head{display:flex;justify-content:space-between;align-items:flex-start;border-bottom:2px solid #222;padding-bottom:14px}.brand{display:flex;gap:10px;align-items:center}.logo{width:42px;height:42px;background:#e30613;color:white;border-radius:7px;display:grid;place-items:center;font-size:22px;font-weight:bold}.brand h1{font-size:18px;margin:0}.brand small{color:#555}.doctype{text-align:left}.doctype h2{margin:0 0 5px;font-size:18px}.meta{display:grid;grid-template-columns:repeat(5,1fr);gap:8px;margin:15px 0}.meta div,.party{border:1px solid #ccc;padding:9px;border-radius:4px}.meta b,.party b{display:block;color:#444;font-size:10px}.parties{display:grid;grid-template-columns:1fr 1fr;gap:10px}.parties h3{margin:0 0 5px;font-size:12px}.table{margin-top:16px}table{width:100%;border-collapse:collapse}th,td{border:1px solid #aaa;padding:8px 6px;text-align:right}th{background:#f2f2f2;font-weight:bold}td.num,th.num{text-align:center}.totals{width:47%;margin:14px 0 0 auto}.totals td:first-child{width:55%;font-weight:bold;background:#f8f8f8}.grand td{font-size:14px;font-weight:bold;border-top:2px solid #333}.notes{border:1px solid #bbb;padding:9px;margin-top:16px;min-height:45px}.signatures{display:grid;grid-template-columns:1fr 1fr 1fr;gap:20px;margin-top:50px;text-align:center}.signatures div{border-top:1px solid #aaa;padding-top:8px}.foot{border-top:1px solid #aaa;margin-top:35px;padding-top:8px;text-align:center;color:#555;font-size:10px}
@media print{@page{size:A4;margin:0}body{background:#fff}.paper{margin:0;border:0;width:210mm;min-height:297mm;padding:14mm}.toolbar{display:none}*{-webkit-print-color-adjust:exact;print-color-adjust:exact}}
</style></head>
<body><div class="toolbar"><button onclick="window.print()">چاپ فاکتور</button><button onclick="window.close()">بستن</button></div>
<article class="paper">
<header class="head"><div class="brand"><div class="logo">ک</div><div><h1>کارگزار</h1><small>{{ $business->display_name }}</small></div></div><div class="doctype"><h2>فاکتور خرید</h2><div>شماره: <strong>{{ $invoice->number }}</strong></div><div>تاریخ: {{ $formatJalali($invoice->invoice_date) }}</div></div></header>
<div class="meta"><div><b>وضعیت سند</b>{{ ['draft' => 'پیش‌نویس', 'issued' => 'قطعی', 'reversed' => 'برگشت‌شده'][$invoice->status] ?? $invoice->status }}</div><div><b>نوع تسویه</b>{{ ['cash'=>'نقدی','credit'=>'اعتباری','mixed'=>'ترکیبی'][$invoice->settlement_type] ?? $invoice->settlement_type }}</div><div><b>انبار</b>{{ $invoice->warehouse->name ?? '—' }}</div><div><b>حساب تسویه</b>{{ $invoice->cashAccount->name ?? '—' }}</div><div><b>واحد پول</b>{{ $business->base_currency === 'IRT' ? 'تومان' : 'ریال' }}</div></div>
<div class="parties"><section class="party"><h3>خریدار</h3><b>نام کسب‌وکار</b>{{ $business->display_name }}<b>نشانی</b>{{ data_get($business->settings, 'address', '—') }}<b>تلفن</b>{{ data_get($business->settings, 'phone', '—') }}</section><section class="party"><h3>فروشنده</h3><b>نام شخص / شرکت</b>{{ $invoice->party->name }}<b>شناسه ملی</b>{{ $invoice->party->national_id ?: '—' }}<b>نشانی</b>{{ $invoice->party->address ?: '—' }}<b>تلفن</b>{{ $invoice->party->mobile ?: $invoice->party->phone ?: '—' }}</section></div>
<div class="table"><table><thead><tr><th class="num">ردیف</th><th>کد کالا</th><th>شرح کالا / خدمت</th><th>واحد</th><th class="num">تعداد</th><th class="num">قیمت واحد</th><th class="num">تخفیف</th><th class="num">مالیات</th><th class="num">مبلغ ردیف</th></tr></thead><tbody>
@foreach($invoice->lines as $line)
<tr><td class="num">{{ $loop->iteration }}</td><td>{{ $line->item_code_snapshot }}</td><td>{{ $line->item_name_snapshot }}</td><td>{{ $line->unit_snapshot }}</td><td class="num">{{ number_format((float) $line->quantity, 3) }}</td><td class="num">{{ number_format((float) $line->unit_price) }}</td><td class="num">{{ number_format((float) $line->discount_amount) }}</td><td class="num">{{ number_format((float) $line->tax_amount) }}</td><td class="num">{{ number_format((float) $line->line_total) }}</td></tr>
@endforeach
</tbody></table></div>
<table class="totals"><tbody><tr><td>جمع ناخالص</td><td>{{ number_format((float) $invoice->subtotal) }}</td></tr><tr><td>جمع تخفیف</td><td>{{ number_format((float) $invoice->discount_total) }}</td></tr><tr><td>مالیات و عوارض</td><td>{{ number_format((float) $invoice->tax_total) }}</td></tr><tr class="grand"><td>مبلغ نهایی</td><td>{{ number_format((float) $invoice->grand_total) }}</td></tr></tbody></table>
@if($invoice->paymentTerms->isNotEmpty())
<div class="table"><h3>برنامه پرداخت</h3><table><thead><tr><th>ردیف</th><th>تاریخ سررسید</th><th>مبلغ</th><th>شرح</th></tr></thead><tbody>@foreach($invoice->paymentTerms as $term)<tr><td>{{ $loop->iteration }}</td><td>{{ $formatJalali($term->due_date) }}</td><td>{{ number_format((float) $term->amount) }}</td><td>{{ $term->description ?: '—' }}</td></tr>@endforeach</tbody></table></div>
@endif
<div class="notes"><b>توضیحات:</b> {{ $invoice->description ?: '—' }}</div>
<div class="signatures"><div>مهر و امضای خریدار</div><div>نام و امضای فروشنده</div><div>تحویل‌گیرنده</div></div>
<footer class="foot">این سند توسط سامانه حسابداری کارگزار تهیه شده است.</footer>
</article></body></html>
