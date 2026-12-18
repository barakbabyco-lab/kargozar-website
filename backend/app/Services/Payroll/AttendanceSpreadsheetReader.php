<?php

namespace App\Services\Payroll;

use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

class AttendanceSpreadsheetReader
{
    private const HEADERS = [
        'employee_code' => ['employee_code', 'کد پرسنلی', 'کدکارمندی', 'کد کارمندی'],
        'work_date' => ['work_date', 'تاریخ', 'تاریخ کارکرد', 'تاریخ حضور'],
        'worked_minutes' => ['worked_minutes', 'دقایق کارکرد', 'کارکرد دقیقه', 'دقایق حضور'],
        'overtime_minutes' => ['overtime_minutes', 'اضافه کاری', 'اضافه‌کاری', 'دقایق اضافه کاری'],
        'late_minutes' => ['late_minutes', 'تاخیر', 'تأخیر', 'دقایق تاخیر'],
        'early_leave_minutes' => ['early_leave_minutes', 'تعجیل', 'ترک زودتر', 'دقایق تعجیل'],
        'absence_minutes' => ['absence_minutes', 'غیبت', 'دقایق غیبت'],
        'paid_leave_minutes' => ['paid_leave_minutes', 'مرخصی با حقوق', 'مرخصی باحقوق'],
        'unpaid_leave_minutes' => ['unpaid_leave_minutes', 'مرخصی بدون حقوق', 'مرخصی بی حقوق'],
        'arduous_minutes' => ['arduous_minutes', 'کار سخت', 'دقایق کار سخت'],
    ];

    public function read(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        if ($extension === 'xlsx') {
            if (!class_exists(ZipArchive::class)) {
                throw new RuntimeException('امکان خواندن فایل XLSX روی سرور فعال نیست؛ افزونه PHP ZIP باید نصب باشد.');
            }
            $rows = $this->readXlsx($file->getRealPath());
        } elseif (in_array($extension, ['csv', 'txt'], true)) {
            $rows = $this->readCsv($file->getRealPath());
        } else {
            throw new RuntimeException('فرمت فایل باید XLSX یا CSV باشد.');
        }

        if (count($rows) < 2) throw new RuntimeException('فایل باید یک ردیف عنوان ستون و حداقل یک ردیف اطلاعات داشته باشد.');
        $headers = array_map(fn ($value) => $this->normalizeHeader((string) $value), array_shift($rows));
        $map = [];
        foreach (self::HEADERS as $field => $aliases) {
            foreach ($aliases as $alias) {
                $position = array_search($this->normalizeHeader($alias), $headers, true);
                if ($position !== false) { $map[$field] = $position; break; }
            }
        }
        foreach (['employee_code', 'work_date', 'worked_minutes'] as $required) {
            if (!array_key_exists($required, $map)) throw new RuntimeException('ستون الزامی «' . $required . '» در ردیف عنوان فایل پیدا نشد.');
        }

        $result = [];
        foreach ($rows as $index => $cells) {
            if (count(array_filter($cells, fn ($v) => trim((string) $v) !== '')) === 0) continue;
            $row = [];
            foreach ($map as $field => $position) {
                $value = trim((string) ($cells[$position] ?? ''));
                if ($value === '') continue;
                if ($field === 'work_date') $value = $this->normalizeDate($value);
                elseif ($field !== 'employee_code') {
                    $value = str_replace([',', '٬', '،'], '', $value);
                    if (!preg_match('/^\d+$/', $value)) throw new RuntimeException('مقدار عددی نامعتبر در ردیف ' . ($index + 2) . '، ستون ' . $field . '.');
                    $value = (int) $value;
                }
                $row[$field] = $value;
            }
            $row['employee_code'] = $row['employee_code'] ?? '';
            $row['work_date'] = $row['work_date'] ?? '';
            $row['worked_minutes'] = $row['worked_minutes'] ?? null;
            $result[] = $row;
            if (count($result) > 2000) throw new RuntimeException('حداکثر ۲۰۰۰ ردیف اطلاعات در هر فایل مجاز است.');
        }
        if (!$result) throw new RuntimeException('هیچ ردیف اطلاعاتی در فایل پیدا نشد.');
        return $result;
    }

    private function readCsv(string $path): array
    {
        $handle = fopen($path, 'rb');
        if (!$handle) throw new RuntimeException('فایل CSV قابل خواندن نیست.');
        $rows = [];
        while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
            if (isset($row[0])) $row[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $row[0]);
            $rows[] = $row;
            if (count($rows) > 2001) break;
        }
        fclose($handle);
        return $rows;
    }

    private function readXlsx(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) throw new RuntimeException('ساختار فایل XLSX معتبر نیست.');
        try {
            if ($zip->numFiles > 1000) throw new RuntimeException('تعداد اجزای فایل XLSX غیرعادی است.');
            $expandedBytes = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                $expandedBytes += (int) ($stat['size'] ?? 0);
                if ($expandedBytes > 20 * 1024 * 1024) {
                    throw new RuntimeException('حجم بازشده فایل XLSX از حد مجاز بیشتر است.');
                }
            }
            $mainNamespace = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
            $relationshipNamespace = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
            $packageNamespace = 'http://schemas.openxmlformats.org/package/2006/relationships';
            $workbook = $this->xml($zip->getFromName('xl/workbook.xml'));
            $relations = $this->xml($zip->getFromName('xl/_rels/workbook.xml.rels'));
            $sheetNodes = $workbook->xpath('//*[local-name()="sheet"]') ?: [];
            $firstSheet = $sheetNodes[0] ?? null;
            $relationshipId = '';
            if ($firstSheet) {
                foreach ($firstSheet->getNamespaces(true) as $namespaceUri) {
                    foreach ($firstSheet->attributes($namespaceUri) as $attributeName => $attributeValue) {
                        if ($attributeName === 'id') $relationshipId = (string) $attributeValue;
                    }
                }
            }
            $target = null;
            foreach ($relations->xpath('//*[local-name()="Relationship"]') ?: [] as $relation) {
                if ((string) $relation['Id'] === $relationshipId) $target = (string) $relation['Target'];
            }
            if (!$target) throw new RuntimeException('برگه اول فایل XLSX پیدا نشد.');
            $sheetPath = str_starts_with($target, '/') ? ltrim($target, '/') : 'xl/' . ltrim($target, '/');
            $sheetPath = $this->normalizeZipPath($sheetPath);
            $sheet = $this->xml($zip->getFromName($sheetPath));
            $shared = [];
            $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
            if ($sharedXml !== false) {
                $sharedRoot = $this->xml($sharedXml);
                foreach ($sharedRoot->children($mainNamespace)->si as $item) {
                    $sharedText = (string) $item->children($mainNamespace)->t;
                    $shared[] = $sharedText !== '' ? $sharedText : $this->allText($item, $mainNamespace);
                }
            }
            $rows = [];
            foreach ($sheet->children($mainNamespace)->sheetData->children($mainNamespace)->row as $rowNode) {
                $cells = [];
                foreach ($rowNode->children($mainNamespace)->c as $cell) {
                    $cellMain = $cell->children($mainNamespace);
                    $reference = (string) $cell['r'];
                    preg_match('/^[A-Z]+/', $reference, $match);
                    $column = $this->columnIndex($match[0] ?? 'A');
                    $type = (string) $cell['t'];
                    $value = (string) ($cellMain->v ?? '');
                    if ($type === 's') $value = $shared[(int) $value] ?? '';
                    elseif ($type === 'inlineStr') $value = $this->allText($cellMain->is, $mainNamespace);
                    $cells[$column] = $value;
                }
                if ($cells) {
                    ksort($cells);
                    $rows[] = array_replace(array_fill(0, max(array_keys($cells)) + 1, ''), $cells);
                } else $rows[] = [];
                if (count($rows) > 2001) break;
            }
            return $rows;
        } finally {
            $zip->close();
        }
    }

    private function xml(string|false $content): SimpleXMLElement
    {
        if ($content === false) throw new RuntimeException('یکی از اجزای فایل XLSX ناقص است.');
        $xml = simplexml_load_string($content, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOBLANKS);
        if (!$xml) throw new RuntimeException('ساختار XML فایل XLSX معتبر نیست.');
        return $xml;
    }

    private function allText(SimpleXMLElement $node, string $namespace): string
    {
        if ($node->getName() === 't') return (string) $node;
        $parts = [];
        foreach ($node->children($namespace) as $child) {
            $parts[] = $this->allText($child, $namespace);
        }
        return implode('', $parts);
    }

    private function columnIndex(string $letters): int
    {
        $index = 0;
        foreach (str_split($letters) as $letter) $index = $index * 26 + ord($letter) - 64;
        return max(0, $index - 1);
    }

    private function normalizeZipPath(string $path): string
    {
        $parts = [];
        foreach (explode('/', $path) as $part) {
            if ($part === '' || $part === '.') continue;
            if ($part === '..') array_pop($parts); else $parts[] = $part;
        }
        return implode('/', $parts);
    }

    private function normalizeHeader(string $value): string
    {
        $value = trim(mb_strtolower($value));
        return str_replace([' ', '‌', '-', '_', '/', '(', ')'], '', $value);
    }

    private function normalizeDate(string $value): string
    {
        if (preg_match('/^\d+(?:\.0+)?$/', $value)) {
            $serial = (int) $value;
            if ($serial < 1 || $serial > 100000) throw new RuntimeException('شماره سریال تاریخ اکسل معتبر نیست.');
            return Carbon::create(1899, 12, 30)->addDays($serial)->toDateString();
        }
        try { return Carbon::parse($value)->toDateString(); }
        catch (\Throwable) { throw new RuntimeException('تاریخ نامعتبر است: ' . $value); }
    }
}
