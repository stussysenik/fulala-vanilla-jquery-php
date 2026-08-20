<?php
/**
 * Validation — Input validation with discriminated results
 * Matt Pocock pattern: { ok: true, value: T } | { ok: false, errors: string[] }
 */

namespace Fulala\Core;

class Validation
{
    /**
     * @param array<string,mixed> $data
     * @param array<string,string> $rules  field => rule_string
     * @return array{ok: true, data: array}|array{ok: false, errors: array<string,string[]>}
     */
    public static function validate(array $data, array $rules): array
    {
        $errors = [];
        $clean = [];

        foreach ($rules as $field => $ruleString) {
            $fieldRules = explode('|', $ruleString);
            $value = $data[$field] ?? null;
            $fieldErrors = [];

            foreach ($fieldRules as $rule) {
                $params = [];
                if (str_contains($rule, ':')) {
                    [$rule, $paramStr] = explode(':', $rule, 2);
                    $params = explode(',', $paramStr);
                }

                $error = self::checkRule($field, $value, $rule, $params);
                if ($error) $fieldErrors[] = $error;
            }

            if (!empty($fieldErrors)) {
                $errors[$field] = $fieldErrors;
            } else {
                $clean[$field] = self::sanitize($value, $fieldRules);
            }
        }

        if (!empty($errors)) {
            return ['ok' => false, 'errors' => $errors];
        }

        return ['ok' => true, 'data' => $clean];
    }

    private static function checkRule(string $field, mixed $value, string $rule, array $params): ?string
    {
        switch ($rule) {
            case 'required':
                if ($value === null || $value === '') return "{$field} is required";
                break;
            case 'email':
                if ($value && !filter_var($value, FILTER_VALIDATE_EMAIL)) return "{$field} must be a valid email";
                break;
            case 'min':
                $min = (int)($params[0] ?? 0);
                if (is_string($value) && strlen($value) < $min) return "{$field} must be at least {$min} characters";
                break;
            case 'max':
                $max = (int)($params[0] ?? PHP_INT_MAX);
                if (is_string($value) && strlen($value) > $max) return "{$field} must be at most {$max} characters";
                break;
            case 'int':
                if ($value !== null && $value !== '' && !is_numeric($value)) return "{$field} must be a number";
                break;
            case 'url':
                if ($value && !filter_var($value, FILTER_VALIDATE_URL)) return "{$field} must be a valid URL";
                break;
            case 'slug':
                if ($value && !preg_match('/^[a-z0-9-]+$/', $value)) return "{$field} must be a lowercase slug";
                break;
        }
        return null;
    }

    private static function sanitize(mixed $value, array $rules): mixed
    {
        if (!is_string($value)) return $value;
        
        $value = trim($value);
        
        if (in_array('html', $rules)) {
            // Allow specific HTML tags
            return strip_tags($value, '<p><br><strong><em><ul><ol><li><h2><h3><h4><a><code><pre><blockquote>');
        }
        
        return htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}
