<?php

namespace Paparee\Rakaca\Support;

use Closure;

/**
 * Aturan validasi jawaban per field (disimpan di JSON schema, bukan kolom DB).
 * Satu field hanya punya satu aturan; panjang teks boleh memakai min dan max sekaligus.
 */
final class FieldValidation
{
    public const TYPES = ['string', 'textarea', 'number'];

    public const TEXT_RULES = ['length', 'contains', 'not_contains', 'email', 'url', 'regex'];

    public const NUMBER_RULES = ['length', 'gt', 'gte', 'lt', 'lte', 'eq', 'neq', 'between'];

    public const RULES = ['length', 'contains', 'not_contains', 'email', 'url', 'regex', 'gt', 'gte', 'lt', 'lte', 'eq', 'neq', 'between'];

    /** Pemeriksaan yang memakai nilai input (bukan min/max). */
    private const VALUE_RULES = ['contains', 'not_contains', 'regex', 'gt', 'gte', 'lt', 'lte', 'eq', 'neq', 'between'];

    public static function blank(): array
    {
        return [
            'rule' => '',
            'min' => null,
            'max' => null,
            'value' => null,
            'value2' => null,
            'message' => '',
        ];
    }

    public static function allowedFor(string $type): array
    {
        return match ($type) {
            'string', 'textarea' => self::TEXT_RULES,
            'number' => self::NUMBER_RULES,
            default => [],
        };
    }

    /**
     * Bentuk kanonik untuk disimpan/divalidasi. max_length lama dipindahkan ke
     * aturan panjang agar data lama tetap berjalan tanpa migrasi.
     */
    public static function normalize(array $field): array
    {
        $type = (string) ($field['type'] ?? 'string');

        if (! in_array($type, self::TYPES, true)) {
            return self::blank();
        }

        $raw = is_array($field['validation'] ?? null) ? $field['validation'] : [];
        $validation = array_merge(self::blank(), array_intersect_key($raw, self::blank()));

        foreach (['min', 'max', 'value', 'value2'] as $key) {
            if ($validation[$key] === '') {
                $validation[$key] = null;
            }
        }

        $validation['rule'] = (string) $validation['rule'];
        $validation['message'] = trim((string) $validation['message']);
        $validation['value'] = $validation['value'] === null ? null : (string) $validation['value'];
        $validation['value2'] = $validation['value2'] === null ? null : (string) $validation['value2'];

        if ($validation['rule'] === '' && ($legacy = self::clampInt($field['max_length'] ?? null)) !== null) {
            $validation['rule'] = 'length';
            $validation['max'] = $legacy;
        }

        if ($validation['rule'] !== 'length') {
            $validation['min'] = null;
            $validation['max'] = null;
        }

        if (! in_array($validation['rule'], self::VALUE_RULES, true)) {
            $validation['value'] = null;
        }

        if ($validation['rule'] !== 'between') {
            $validation['value2'] = null;
        }

        if ($validation['rule'] === '') {
            $validation['message'] = '';
        }

        return $validation;
    }

    /** Batas karakter/digit efektif; null berarti tanpa batas. */
    public static function maxLength(array $field): ?int
    {
        if (! in_array((string) ($field['type'] ?? 'string'), self::TYPES, true)) {
            return null;
        }

        $rule = (string) ($field['validation']['rule'] ?? '');

        if ($rule === 'length') {
            return self::clampInt($field['validation']['max'] ?? null);
        }

        // Data lama hanya punya max_length tanpa objek validation.
        if ($rule === '') {
            return self::clampInt($field['max_length'] ?? null);
        }

        return null;
    }

    public static function constraints(array $field): ?Closure
    {
        $type = (string) ($field['type'] ?? 'string');
        $validation = is_array($field['validation'] ?? null) ? $field['validation'] : [];
        $rule = (string) ($validation['rule'] ?? '');

        if ($rule === '' || ! in_array($rule, self::allowedFor($type), true)) {
            return null;
        }

        $label = (string) ($field['label'] ?? '');
        $message = trim((string) ($validation['message'] ?? ''));
        $config = $validation;
        $min = self::clampInt($validation['min'] ?? null);
        $max = self::clampInt($validation['max'] ?? null);

        return function (string $attribute, mixed $input, Closure $fail) use ($type, $rule, $label, $message, $config, $min, $max): void {
            if ($input === null || $input === '' || is_array($input)) {
                return;
            }

            $input = (string) $input;
            $compare = is_numeric($config['value'] ?? null) ? (float) $config['value'] : null;
            $compare2 = is_numeric($config['value2'] ?? null) ? (float) $config['value2'] : null;
            $needle = (string) ($config['value'] ?? '');

            $ok = match ($rule) {
                'length' => ($min === null || mb_strlen($input) >= $min)
                    && ($max === null || mb_strlen($input) <= $max),
                'contains' => str_contains($input, $needle),
                'not_contains' => ! str_contains($input, $needle),
                'email' => filter_var($input, FILTER_VALIDATE_EMAIL) !== false,
                'url' => filter_var($input, FILTER_VALIDATE_URL) !== false,
                'regex' => self::regexIsValid($needle) && @preg_match(self::regex($needle), $input) === 1,
                'gt' => $compare !== null && is_numeric($input) && (float) $input > $compare,
                'gte' => $compare !== null && is_numeric($input) && (float) $input >= $compare,
                'lt' => $compare !== null && is_numeric($input) && (float) $input < $compare,
                'lte' => $compare !== null && is_numeric($input) && (float) $input <= $compare,
                'eq' => $compare !== null && is_numeric($input) && (float) $input === $compare,
                'neq' => $compare !== null && is_numeric($input) && (float) $input !== $compare,
                'between' => $compare !== null && $compare2 !== null && is_numeric($input)
                    && (float) $input >= min($compare, $compare2)
                    && (float) $input <= max($compare, $compare2),
                default => true,
            };

            if (! $ok) {
                $fail($message !== '' ? $message : self::defaultMessage($type, $rule, $label, $config, $min, $max));
            }
        };
    }

    /** PCRE backtrack limit menahan pola jahat; panjang pola dibatasi 1000 karakter saat disimpan. */
    public static function regexIsValid(string $pattern): bool
    {
        if (trim($pattern) === '') {
            return false;
        }

        return @preg_match(self::regex($pattern), '') !== false;
    }

    private static function regex(string $pattern): string
    {
        return '~'.str_replace('~', '\\~', $pattern).'~u';
    }

    private static function clampInt(mixed $value): ?int
    {
        if (! is_numeric($value) || (int) $value < 1) {
            return null;
        }

        return min((int) $value, 10000);
    }

    private static function defaultMessage(string $type, string $rule, string $label, array $config, ?int $min, ?int $max): string
    {
        $label = $label !== '' ? $label : __('Isian');
        $unit = $type === 'number' ? __('digit') : __('karakter');
        $needle = (string) ($config['value'] ?? '');
        $needle2 = (string) ($config['value2'] ?? '');

        return match ($rule) {
            'length' => match (true) {
                $min !== null && $max !== null => __(':label harus terdiri dari :min sampai :max :unit.', ['label' => $label, 'min' => $min, 'max' => $max, 'unit' => $unit]),
                $min !== null => __(':label minimal :min :unit.', ['label' => $label, 'min' => $min, 'unit' => $unit]),
                default => __(':label maksimal :max :unit.', ['label' => $label, 'max' => $max, 'unit' => $unit]),
            },
            'contains' => __(':label harus memuat ":value".', ['label' => $label, 'value' => $needle]),
            'not_contains' => __(':label tidak boleh memuat ":value".', ['label' => $label, 'value' => $needle]),
            'email' => __(':label harus berupa alamat email yang valid.', ['label' => $label]),
            'url' => __(':label harus berupa URL yang valid.', ['label' => $label]),
            'regex' => __(':label formatnya tidak valid.', ['label' => $label]),
            'gt' => __(':label harus lebih dari :value.', ['label' => $label, 'value' => $needle]),
            'gte' => __(':label minimal :value.', ['label' => $label, 'value' => $needle]),
            'lt' => __(':label harus kurang dari :value.', ['label' => $label, 'value' => $needle]),
            'lte' => __(':label maksimal :value.', ['label' => $label, 'value' => $needle]),
            'eq' => __(':label harus sama dengan :value.', ['label' => $label, 'value' => $needle]),
            'neq' => __(':label tidak boleh sama dengan :value.', ['label' => $label, 'value' => $needle]),
            'between' => __(':label harus antara :value dan :value2.', ['label' => $label, 'value' => $needle, 'value2' => $needle2]),
            default => __(':label tidak valid.', ['label' => $label]),
        };
    }
}
