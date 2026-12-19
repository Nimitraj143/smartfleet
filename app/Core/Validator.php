<?php
namespace App\Core;

/** Server-side validation. Rules example: 'name' => 'required|max:100' */
final class Validator
{
    public static function check(array $data, array $rules): array
    {
        $errors = [];
        foreach ($rules as $field => $ruleString) {
            $value = $data[$field] ?? null;
            $value = is_string($value) ? trim($value) : $value;
            $empty = $value === null || $value === '';
            $label = ucfirst(str_replace('_', ' ', $field));

            foreach (explode('|', $ruleString) as $rule) {
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
                if ($name === 'required' && $empty) { $errors[$field] = "$label is required."; break; }
                if ($empty) continue; // other rules only apply when a value exists

                $err = match ($name) {
                    'email'   => filter_var($value, FILTER_VALIDATE_EMAIL) ? null : "$label must be a valid email.",
                    'int'     => filter_var($value, FILTER_VALIDATE_INT) !== false ? null : "$label must be a whole number.",
                    'numeric' => is_numeric($value) ? null : "$label must be a number.",
                    'max'     => mb_strlen((string)$value) <= (int)$arg ? null : "$label must be at most $arg characters.",
                    'min'     => mb_strlen((string)$value) >= (int)$arg ? null : "$label must be at least $arg characters.",
                    'between' => self::between($value, $arg) ? null : "$label must be between " . str_replace(',', ' and ', $arg) . '.',
                    default   => null,
                };
                if ($err) { $errors[$field] = $err; break; }
            }
        }
        return $errors;
    }

    private static function between(mixed $v, string $arg): bool
    {
        [$lo, $hi] = array_map('floatval', explode(',', $arg));
        return is_numeric($v) && $v >= $lo && $v <= $hi;
    }
}
