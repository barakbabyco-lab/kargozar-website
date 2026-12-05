<?php

namespace App\Services\Support;

use App\Models\SupportConversation;

class GuidedServiceFlowEngine
{
    /**
     * Run a deterministic, provider-independent service questionnaire.
     *
     * A null result means the message does not belong to a configured flow.
     */
    public function handle(string $message, ?int $conversationId): ?string
    {
        if ($conversationId === null) {
            return null;
        }

        $conversation = SupportConversation::query()->find($conversationId);
        if ($conversation === null) {
            return null;
        }

        $context = is_array($conversation->assistant_context) ? $conversation->assistant_context : [];
        $state = is_array($context['guided_flow'] ?? null) ? $context['guided_flow'] : null;
        $flows = $this->flows();

        if ($state !== null && ($state['status'] ?? null) === 'active') {
            // The controller may pass a multi-turn context string to the legacy
            // assistant. During a guided flow, only the customer's latest turn
            // is the answer to the current question.
            $latestCustomerMessage = $conversation->messages()
                ->where('sender_type', 'customer')
                ->latest('id')
                ->value('body');
            if (is_string($latestCustomerMessage) && $latestCustomerMessage !== '') {
                $message = $latestCustomerMessage;
            }

            $flow = $flows[$state['flow_key'] ?? ''] ?? null;
            if (! is_array($flow)) {
                unset($context['guided_flow']);
                $conversation->forceFill(['assistant_context' => $context])->save();
                return null;
            }

            return $this->acceptAnswer($conversation, $context, $state, $flow, $message);
        }

        $matched = $this->matchFlow($message, $flows);
        if ($matched === null) {
            return null;
        }

        if ($state !== null && ($state['status'] ?? null) === 'completed'
            && ($state['flow_key'] ?? null) === ($matched['key'] ?? null)
            && preg_match('/از اول|شروع مجدد|شروع دوباره|تکرار پرسش/u', $this->normalize($message)) !== 1) {
            return null;
        }

        $state = [
            'flow_key' => $matched['key'],
            'status' => 'active',
            'question_index' => 0,
            'answers' => $this->prefillAnswers($matched, $message),
            'started_at' => now()->toISOString(),
        ];
        $context['guided_flow'] = $state;
        $conversation->forceFill(['assistant_context' => $context])->save();

        $first = $this->nextQuestion($state, $matched);
        if ($first === null) {
            return $this->finish($conversation, $context, $state, $matched);
        }

        return trim(($matched['intro'] ?? 'برای بررسی درخواست شما چند سؤال کوتاه می‌پرسم.')."\n\n".$this->renderQuestion($first));
    }

    private function acceptAnswer(
        SupportConversation $conversation,
        array $context,
        array $state,
        array $flow,
        string $message
    ): string {
        $questions = $flow['questions'] ?? [];
        $index = (int) ($state['question_index'] ?? 0);
        $question = $questions[$index] ?? null;

        if (! is_array($question)) {
            return $this->finish($conversation, $context, $state, $flow);
        }

        $answer = $this->parseAnswer($question, $message);
        if ($answer === null) {
            return "پاسخ رو متوجه نشدم. لطفاً یکی از گزینه‌های همین سؤال رو انتخاب کنید یا اگر سؤال تشریحیه، کوتاه پاسخ بدید.\n\n".$this->renderQuestion($question);
        }

        $state['answers'][$question['key']] = $answer;
        $state['question_index'] = $index + 1;

        $next = $this->nextQuestion($state, $flow);
        if ($next === null) {
            return $this->finish($conversation, $context, $state, $flow);
        }

        $context['guided_flow'] = $state;
        $conversation->forceFill(['assistant_context' => $context])->save();

        return $this->renderQuestion($next);
    }

    private function nextQuestion(array &$state, array $flow): ?array
    {
        $questions = $flow['questions'] ?? [];
        while (isset($questions[$state['question_index']])) {
            $question = $questions[$state['question_index']];
            if (array_key_exists($question['key'] ?? '', $state['answers'] ?? [])) {
                $state['question_index']++;
                continue;
            }
            $condition = $question['when'] ?? null;
            if (is_array($condition)) {
                $actual = $state['answers'][$condition['answer_key'] ?? ''] ?? null;
                $allowed = $condition['values'] ?? [];
                if (! in_array($actual, $allowed, true)) {
                    $state['question_index']++;
                    continue;
                }
            }

            return $question;
        }

        return null;
    }

    private function finish(
        SupportConversation $conversation,
        array $context,
        array $state,
        array $flow
    ): string {
        $state['status'] = 'completed';
        $state['completed_at'] = now()->toISOString();
        $context['guided_flow'] = $state;
        $conversation->forceFill(['assistant_context' => $context])->save();

        $lines = [
            "جمع‌بندی اولیه درخواست شما: ".$flow['title'],
            '',
        ];

        foreach (($flow['questions'] ?? []) as $question) {
            $key = $question['key'] ?? '';
            if (! array_key_exists($key, $state['answers'] ?? [])) {
                continue;
            }

            $value = $state['answers'][$key];
            $label = $value;
            foreach (($question['options'] ?? []) as $option) {
                if (($option['value'] ?? null) === $value) {
                    $label = $option['label'] ?? $value;
                    break;
                }
            }
            $lines[] = '✓ '.($question['summary_label'] ?? $question['question']).' '.$label;
        }

        $lines[] = '';
        $lines[] = $flow['summary_note'] ?? 'اطلاعات اولیه ثبت شد و باید با ضوابط و اطلاعات معتبر همان خدمت تطبیق داده شود.';
        $lines[] = '';
        $lines[] = 'اگر خدمت دیگری مدنظرتونه، اسمش رو بنویسید.';

        return implode("\n", $lines);
    }


    /**
     * Preserve facts the customer already supplied in the opening message.
     * This is intentionally conservative: uncertain facts remain questions.
     */
    private function prefillAnswers(array $flow, string $message): array
    {
        $text = $this->normalize($message);
        $answers = [];

        if (($flow['key'] ?? null) === 'guild-business-license') {
            if (preg_match('/مغازه ندارم|محل کسب ندارم|محل فعالیت ندارم|هنوز محل(ی)? مشخص نکردم/u', $text) === 1) {
                $answers['premises_status'] = 'not_selected';
            } elseif (preg_match('/اجاره(ای|‌ای)?|مستاجر/u', $text) === 1) {
                $answers['premises_status'] = 'rented';
            } elseif (preg_match('/ملکی|ملک خودم|مالک(م)? هستم/u', $text) === 1) {
                $answers['premises_status'] = 'owned';
            } elseif (str_contains($text, 'سرقفلی')) {
                $answers['premises_status'] = 'business_right';
            }

            $activities = [
                'خرازی' => ['retail', 'خرازی'],
                'پوشاک' => ['retail', 'فروش پوشاک'],
                'لباس فروشی' => ['retail', 'فروش پوشاک'],
                'بوتیک' => ['retail', 'بوتیک پوشاک'],
                'سوپرمارکت' => ['retail', 'سوپرمارکت'],
                'نجاری' => ['technical', 'نجاری'],
                'تعمیر موبایل' => ['technical', 'تعمیر موبایل'],
                'آرایشگاه' => ['food_health', 'آرایشگاه'],
                'رستوران' => ['food_health', 'رستوران'],
                'تولیدی' => ['production', 'تولیدی'],
            ];
            foreach ($activities as $needle => [$group, $detail]) {
                if (str_contains($text, $needle)) {
                    $answers['activity_group'] = $group;
                    $answers['activity_detail'] = $detail;
                    break;
                }
            }

            if (preg_match('/(?:شهر|در)\s*(تهران|کرج|مشهد|اصفهان|شیراز|تبریز|قم|اهواز|رشت|اراک)/u', $text, $matches) === 1) {
                $answers['city'] = $matches[1];
            }
            if (preg_match('/شخص حقیقی|به نام خودم|به نام من/u', $text) === 1) {
                $answers['applicant_type'] = 'natural_person';
            } elseif (preg_match('/شخص حقوقی|به نام شرکت|شرکت(م)?/u', $text) === 1) {
                $answers['applicant_type'] = 'legal_person';
            }
            if (preg_match('/احکام تجارت.{0,20}(دارم|گرفتم)/u', $text) === 1) {
                $answers['trade_rules_certificate'] = 'yes';
            } elseif (preg_match('/احکام تجارت.{0,20}(ندارم|نگرفتم)/u', $text) === 1) {
                $answers['trade_rules_certificate'] = 'no';
            }
            if (preg_match('/فنی.?حرفه.?ای.{0,20}(دارم|گرفتم)/u', $text) === 1) {
                $answers['vocational_certificate'] = 'yes';
            } elseif (preg_match('/فنی.?حرفه.?ای.{0,20}(ندارم|نگرفتم)/u', $text) === 1) {
                $answers['vocational_certificate'] = 'no';
            }
        }

        return $answers;
    }

    private function renderQuestion(array $question): string
    {
        $output = (string) ($question['question'] ?? 'لطفاً پاسخ خود را وارد کنید.');
        $options = $question['options'] ?? [];
        if (($question['type'] ?? 'text') === 'choice' && is_array($options)) {
            foreach (array_values($options) as $index => $option) {
                $output .= "\n".($index + 1).') '.($option['label'] ?? '');
            }
            $output .= "\n\nشماره گزینه رو بفرستید یا عنوانش رو انتخاب کنید.";
        } else {
            $output .= "\n\nپاسخ کوتاه خودتون رو بنویسید.";
        }

        return $output;
    }

    private function parseAnswer(array $question, string $message): ?string
    {
        $value = trim($this->normalize($message));
        if ($value === '') {
            return null;
        }

        $options = $question['options'] ?? [];
        if (($question['type'] ?? 'text') === 'choice' && is_array($options)) {
            $choiceText = preg_replace('/^(گزینه|شماره|مورد)\s*/u', '', $value) ?? $value;
            $digits = $this->toEnglishDigits($choiceText);
            $wordNumbers = ['اول' => 1, 'اولی' => 1, 'یک' => 1, 'یکی' => 1, 'دوم' => 2, 'دومی' => 2, 'دو' => 2, 'سوم' => 3, 'سومی' => 3, 'سه' => 3, 'چهارم' => 4, 'چهارمی' => 4, 'چهار' => 4, 'پنجم' => 5, 'پنجمی' => 5, 'پنج' => 5, 'ششم' => 6, 'ششمی' => 6, 'شش' => 6];
            if (isset($wordNumbers[$choiceText])) {
                $digits = (string) $wordNumbers[$choiceText];
            }
            if (preg_match('/^\d+$/', $digits) === 1) {
                $option = array_values($options)[((int) $digits) - 1] ?? null;
                return is_array($option) ? (string) ($option['value'] ?? '') : null;
            }

            foreach ($options as $option) {
                if (! is_array($option)) {
                    continue;
                }
                $label = $this->normalize((string) ($option['label'] ?? ''));
                $optionValue = $this->normalize((string) ($option['value'] ?? ''));
                $aliases = array_map(fn ($alias) => $this->normalize((string) $alias), $option['aliases'] ?? []);
                if ($value === $label || $value === $optionValue || in_array($value, $aliases, true)) {
                    return (string) ($option['value'] ?? '');
                }
            }

            $naturalAnswer = $this->inferNaturalChoice($question, $value);
            if ($naturalAnswer !== null) {
                return $naturalAnswer;
            }

            return null;
        }

        return mb_substr(trim($message), 0, 500, 'UTF-8');
    }

    /**
     * Map common conversational Persian answers to known choices.
     * Return null when the wording is ambiguous; never force a guess.
     */
    private function inferNaturalChoice(array $question, string $value): ?string
    {
        $key = (string) ($question['key'] ?? '');
        $patterns = [
            'activity_group' => [
                'retail' => '/فروشگاه|مغازه|خرده ?فروشی|پوشاک|لباس فروشی|لباس|بوتیک|خرازی|سوپرمارکت|فروشندگی/u',
                'technical' => '/خدمات فنی|تعمیر|تعمیرگاه|برقکاری|برق کشی|تاسیسات|لوله کشی|مکانیک|نجاری/u',
                'food_health' => '/غذایی|خوراکی|مواد غذایی|رستوران|کافه|فست ?فود|آرایشگاه|پیرایش|زیبایی|آرایشی|بهداشتی/u',
                'production' => '/تولیدی|تولید|کارگاه|کارخانه/u',
                'professional' => '/خدمات تخصصی|حرفه ای|مشاوره|مهندسی|پزشکی|حقوقی/u',
                'other' => '/سایر|متفرقه|هیچکدام/u',
            ],
            'applicant_type' => [
                'legal_person' => '/به نام شرکت|شرکت|موسسه|شخص حقوقی/u',
                'natural_person' => '/به نام خودم|خودم|شخص حقیقی|شخصی/u',
                'unknown' => '/هنوز مشخص نیست|نمی دانم|معلوم نیست/u',
            ],
            'premises_status' => [
                'rented' => '/اجاره|مستاجر|استیجاری/u',
                'owned' => '/ملکی|ملک خودم|مالک هستم|سند به نام خودم/u',
                'business_right' => '/سرقفلی|حق کسب/u',
                'not_selected' => '/مغازه ندارم|محل ندارم|هنوز محل|محل مشخص نکردم/u',
            ],
            'premises_document' => [
                'lease_tracking' => '/اجاره نامه با کد رهگیری|دارای کد رهگیری|کد رهگیری دارد/u',
                'lease_without_tracking' => '/اجاره نامه بدون کد|بدون کد رهگیری/u',
                'deed' => '/سند مالکیت|سند دارم/u',
                'other_document' => '/مدرک دیگر|مدرک دیگه|سایر مدارک/u',
                'missing_or_unknown' => '/مدرک ندارم|مدرکی ندارم|مطمئن نیستم|اطلاع ندارم/u',
            ],
            'mark_type' => [
                'combined' => '/نام و لوگو|هردو|هر دو|با هم/u',
                'word_mark' => '/نام برند|اسم برند|عنوان برند|فقط نام/u',
                'logo' => '/لوگو|نشان تصویری|فقط تصویر/u',
            ],
            'registration_status' => [
                'renewal' => '/تمدید|قبلا ثبت شده/u',
                'change' => '/تغییر مالکیت|تغییر مشخصات|انتقال مالکیت/u',
                'in_progress' => '/در حال انجام|پرونده.*جریان|اقدام کردم/u',
                'new' => '/اولین بار|تازه می خواهم|جدید ثبت/u',
            ],
            'business_type' => [
                'retail' => '/فروشگاه|مغازه|خرده فروشی/u',
                'wholesale' => '/عمده فروشی|پخش/u',
                'services' => '/خدماتی|ارائه خدمات/u',
                'production' => '/تولیدی|کارگاه|تولید/u',
                'ecommerce' => '/اینترنتی|آنلاین|فروش آنلاین|فروشگاه اینترنتی/u',
                'other' => '/ترکیبی|سایر/u',
            ],
            'staff_count' => [
                'one' => '/فقط خودم|تنها|یک نفر/u',
                '2_5' => '/دو تا پنج|۲ تا ۵|2 تا 5|پنج نفر/u',
                '6_20' => '/شش تا بیست|۶ تا ۲۰|6 تا 20/u',
                'over_20' => '/بیشتر از بیست|بالای بیست|بیش از ۲۰/u',
            ],
            'inventory' => [
                'yes' => '/انبار دارم|موجودی کالا دارم|بله/u',
                'no' => '/انبار ندارم|موجودی ندارم|خیر|نه/u',
                'later' => '/بعدا|در آینده|فعلا نه/u',
            ],
            'payroll' => [
                'yes' => '/حقوق و دستمزد دارم|پرسنل دارم|بله/u',
                'no' => '/پرسنل ندارم|کارمند ندارم|خیر|نه/u',
                'later' => '/در آینده|بعدا|فعلا نه/u',
            ],
            'invoice_type' => [
                'official_tax' => '/فاکتور رسمی|مالیاتی/u',
                'ordinary' => '/فاکتور معمولی|فاکتور عادی/u',
                'both' => '/هر دو|هردو/u',
                'unknown' => '/نمی دانم|مشخص نیست/u',
            ],
            'branches' => [
                'one' => '/یک محل|یک شعبه/u',
                '2_5' => '/دو تا پنج|۲ تا ۵|2 تا 5/u',
                'over_5' => '/بیشتر از پنج|بیش از ۵/u',
                'none' => '/محل ثابت ندارم|بدون محل/u',
            ],
            'platform' => [
                'desktop' => '/کامپیوتر|ویندوز|دسکتاپ/u',
                'mobile' => '/موبایل|گوشی/u',
                'web' => '/تحت وب|مرورگر|از هرجا/u',
                'multi' => '/ترکیبی|همه موارد|چند دستگاه/u',
            ],
            'current_system' => [
                'manual_spreadsheet' => '/دفتر|اکسل|دستی/u',
                'existing_software' => '/نرم افزار|نرم افزار حسابداری/u',
                'none' => '/هیچ سیستم|سیستم ندارم|ندارم/u',
            ],
        ];

        if (in_array($key, ['trade_rules_certificate', 'vocational_certificate', 'academic_degree'], true)) {
            if (preg_match('/نمی دانم|اطلاع ندارم|مطمئن نیستم/u', $value) === 1) {
                return 'unknown';
            }
            if (preg_match('/ندارم|خیر|نه|نیست/u', $value) === 1) {
                return 'no';
            }
            if (preg_match('/دارم|بله|گرفتم|موجوده/u', $value) === 1) {
                return 'yes';
            }
        }

        $matches = [];
        foreach ($patterns[$key] ?? [] as $answer => $pattern) {
            if (preg_match($pattern, $value) === 1) {
                $matches[] = $answer;
            }
        }

        $matches = array_values(array_unique($matches));
        return count($matches) === 1 ? $matches[0] : null;
    }

    private function matchFlow(string $message, array $flows): ?array
    {
        $text = $this->normalize($message);
        foreach ($flows as $flow) {
            foreach (($flow['aliases'] ?? []) as $alias) {
                $needle = $this->normalize((string) $alias);
                if ($needle !== '' && str_contains($text, $needle)) {
                    return $flow;
                }
            }
        }

        return null;
    }

    private function flows(): array
    {
        $path = resource_path('knowledge/guided_service_flows.json');
        if (! is_file($path)) {
            return [];
        }

        $document = json_decode((string) file_get_contents($path), true);
        if (! is_array($document) || ! is_array($document['flows'] ?? null)) {
            return [];
        }

        $flows = [];
        foreach ($document['flows'] as $flow) {
            if (is_array($flow) && is_string($flow['key'] ?? null)) {
                $flows[$flow['key']] = $flow;
            }
        }

        return $flows;
    }

    private function normalize(string $value): string
    {
        $value = mb_strtolower($value, 'UTF-8');
        $value = strtr($value, ['ي' => 'ی', 'ك' => 'ک', '‌' => ' ', 'ۀ' => 'ه', 'ة' => 'ه']);
        $value = preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $value) ?? $value;
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;

        return trim($value);
    }

    private function toEnglishDigits(string $value): string
    {
        return strtr($value, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
    }
}
