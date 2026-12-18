<?php

namespace App\Services\Payroll;

use InvalidArgumentException;

class PayrollFormulaEvaluator
{
    private array $tokens = [];
    private int $position = 0;
    private array $variables = [];

    public function evaluate(string $expression, array $declaredVariables, array $values): float
    {
        $allowed = array_fill_keys($declaredVariables, true);
        foreach ($values as $name => $value) {
            if (!isset($allowed[$name]) || !is_numeric($value) || !is_finite((float) $value)) {
                throw new InvalidArgumentException('ورودی فرمول نامعتبر است.');
            }
        }
        foreach ($declaredVariables as $name) {
            if (!array_key_exists($name, $values)) {
                throw new InvalidArgumentException('مقدار یکی از متغیرهای فرمول ارسال نشده است: '.$name);
            }
        }
        $this->variables = array_map(static fn ($v): float => (float) $v, $values);
        $this->tokens = $this->tokenize($expression);
        $this->position = 0;
        $result = $this->expression();
        if ($this->position !== count($this->tokens)) {
            throw new InvalidArgumentException('ساختار فرمول معتبر نیست.');
        }
        if (!is_finite($result) || abs($result) > 9_000_000_000_000_000) {
            throw new InvalidArgumentException('نتیجه فرمول خارج از محدوده مجاز است.');
        }
        return $result;
    }

    private function tokenize(string $expression): array
    {
        $pattern = '/\G\s*(?:(\d+(?:\.\d+)?)|([a-zA-Z_][a-zA-Z0-9_]*)|([+\-*\/,()%]))/A';
        $tokens = [];
        $offset = 0;
        $length = strlen($expression);
        while ($offset < $length) {
            if (preg_match('/\G\s*$/A', $expression, $m, 0, $offset)) break;
            if (!preg_match($pattern, $expression, $m, 0, $offset)) {
                throw new InvalidArgumentException('فرمول دارای نویسه یا عملگر پشتیبانی‌نشده است.');
            }
            $token = $m[1] !== '' ? $m[1] : ($m[2] !== '' ? $m[2] : $m[3]);
            $tokens[] = $token;
            $offset += strlen($m[0]);
        }
        if (!$tokens) throw new InvalidArgumentException('فرمول خالی است.');
        return $tokens;
    }

    private function expression(): float
    {
        $value = $this->term();
        while ($this->peek('+') || $this->peek('-')) {
            $operator = $this->next();
            $right = $this->term();
            $value = $operator === '+' ? $value + $right : $value - $right;
        }
        return $value;
    }

    private function term(): float
    {
        $value = $this->factor();
        while ($this->peek('*') || $this->peek('/')) {
            $operator = $this->next();
            $right = $this->factor();
            if ($operator === '/' && abs($right) < 1.0e-12) throw new InvalidArgumentException('تقسیم بر صفر در فرمول مجاز نیست.');
            $value = $operator === '*' ? $value * $right : $value / $right;
        }
        return $value;
    }

    private function factor(): float
    {
        if ($this->peek('+')) { $this->next(); return $this->factor(); }
        if ($this->peek('-')) { $this->next(); return -$this->factor(); }
        if ($this->peek('(')) {
            $this->next();
            $value = $this->expression();
            $this->expect(')');
            return $value;
        }
        $token = $this->next();
        if ($token === null) throw new InvalidArgumentException('عبارت ناقص است.');
        if (is_numeric($token)) return (float) $token;
        if (preg_match('/^[a-zA-Z_]/', $token)) {
            if ($this->peek('(')) return $this->functionCall($token);
            if (!array_key_exists($token, $this->variables)) throw new InvalidArgumentException('متغیر ناشناخته: '.$token);
            return $this->variables[$token];
        }
        throw new InvalidArgumentException('جزء فرمول معتبر نیست.');
    }

    private function functionCall(string $name): float
    {
        $allowed = ['abs' => 1, 'round' => 2, 'min' => 2, 'max' => 2];
        if (!array_key_exists($name, $allowed)) throw new InvalidArgumentException('تابع مجاز نیست: '.$name);
        $this->expect('(');
        $args = [$this->expression()];
        while ($this->peek(',')) { $this->next(); $args[] = $this->expression(); }
        $this->expect(')');
        if (count($args) !== $allowed[$name]) throw new InvalidArgumentException('تعداد ورودی تابع صحیح نیست.');
        return match ($name) {
            'abs' => abs($args[0]),
            'round' => round($args[0], (int) $args[1]),
            'min' => min($args),
            'max' => max($args),
        };
    }

    private function peek(string $token): bool { return ($this->tokens[$this->position] ?? null) === $token; }
    private function next(): ?string { return $this->tokens[$this->position++] ?? null; }
    private function expect(string $token): void
    {
        if (!$this->peek($token)) throw new InvalidArgumentException('ساختار فرمول ناقص یا نامعتبر است.');
        $this->next();
    }
}
