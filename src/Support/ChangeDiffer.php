<?php

namespace Xplodman\FilamentApproval\Support;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Normalizes and compares "original vs proposed" attribute payloads.
 *
 * This is the single source of truth for "did this attribute actually
 * change", used both to decide whether an edit needs an approval request
 * (Concerns\InterceptsEditForApproval) and to render the diff view
 * (resources/views/approval-requests/diff.blade.php). Keeping one
 * implementation avoids the two disagreeing about what "changed" means.
 */
class ChangeDiffer
{
    /** Fields that are noise in a diff and never worth flagging as "changed". */
    public const HIDDEN_KEYS = ['id', 'created_at', 'updated_at'];

    /** @param  array<string, string>  $casts  Attribute => cast type, as returned by Model::getCasts() */
    public function __construct(protected array $casts = []) {}

    public static function forModel(Model $model): self
    {
        return new self($model->getCasts());
    }

    public function castFor(string $key): ?string
    {
        return $this->casts[$key] ?? null;
    }

    /**
     * @return array<string, array{from: mixed, to: mixed}> Only the keys that actually differ.
     */
    public function diff(array $original, array $proposed): array
    {
        $keys = array_diff(
            array_unique([...array_keys($original), ...array_keys($proposed)]),
            static::HIDDEN_KEYS
        );

        $changes = [];

        foreach ($keys as $key) {
            $from = $original[$key] ?? null;
            $to = $proposed[$key] ?? null;

            if (! $this->isEqual($from, $to, $key)) {
                $changes[$key] = ['from' => $from, 'to' => $to];
            }
        }

        return $changes;
    }

    public function hasChanges(array $original, array $proposed): bool
    {
        return $this->diff($original, $proposed) !== [];
    }

    public function isEqual(mixed $a, mixed $b, ?string $key = null): bool
    {
        $castType = $key !== null ? ($this->casts[$key] ?? null) : null;

        if (is_array($a) && is_array($b)) {
            if ($a === [] && $b === []) {
                return true;
            }

            $listA = $this->asListOfScalars($a);
            $listB = $this->asListOfScalars($b);

            return implode("\n", $listA) === implode("\n", $listB);
        }

        return $this->normalize($a, $castType) === $this->normalize($b, $castType);
    }

    public function normalize(mixed $value, ?string $castType = null): mixed
    {
        if ($value === null) {
            return null;
        }

        $dateTime = $this->normalizeDateTime($value, $castType);
        if ($dateTime !== $value) {
            return $dateTime;
        }

        $bool = $this->booleanish($value);
        if ($bool !== null) {
            return $bool;
        }

        if (is_numeric($value)) {
            return (string) (0 + $value);
        }

        return $value;
    }

    public function isArrayField(string $key, mixed $value, ?string $castType = null): bool
    {
        if ($castType === 'array') {
            return true;
        }

        if (is_array($value)) {
            return true;
        }

        if (is_string($value) && is_array(json_decode($value, true))) {
            return true;
        }

        return (bool) preg_match('/_ids$|_list$|_array$|^tags|^categories|^options/', $key);
    }

    public function coerceArray(mixed $value): array
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);

            return is_array($decoded) ? $decoded : [$value];
        }

        if (is_array($value)) {
            return $value;
        }

        return $value === null ? [] : [$value];
    }

    public function formatScalar(mixed $value): string
    {
        if ($value === null) {
            return '—';
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        return (string) $value;
    }

    public function formatValue(mixed $value, ?string $castType = null): string
    {
        if (is_array($value)) {
            if ($value === []) {
                return '—';
            }

            return json_encode(
                $this->isAssoc($value) ? $value : array_values($value),
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
            );
        }

        if (in_array($castType, ['datetime', 'date'], true)) {
            $normalized = $this->normalizeDateTime($value, $castType);
            if ($normalized !== $value) {
                try {
                    return Carbon::parse($value)->utc()->format('Y-m-d H:i:s') . ' UTC';
                } catch (\Exception) {
                    return $normalized . ' UTC';
                }
            }
        }

        return $this->formatScalar($value);
    }

    public function isAssoc(array $value): bool
    {
        return $value !== [] && array_keys($value) !== range(0, count($value) - 1);
    }

    /** @return array<int, string> */
    protected function asListOfScalars(array $value): array
    {
        if ($value === []) {
            return [];
        }

        $list = $this->isAssoc($value) ? array_values($value) : $value;

        $scalars = array_map(function ($v) {
            $v = is_scalar($v) || $v === null ? $v : json_encode($v);

            return (string) (is_bool($v) ? ($v ? 'true' : 'false') : ($v ?? ''));
        }, $list);

        sort($scalars);

        return array_values(array_unique($scalars));
    }

    protected function booleanish(mixed $value): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value) && in_array($value, [0, 1], true)) {
            return (bool) $value;
        }

        if (is_string($value)) {
            $normalized = strtolower(trim($value));

            if (in_array($normalized, ['1', 'true', 'yes', 'on'], true)) {
                return true;
            }

            if (in_array($normalized, ['0', 'false', 'no', 'off', ''], true)) {
                return false;
            }
        }

        return null;
    }

    protected function normalizeDateTime(mixed $value, ?string $castType = null): mixed
    {
        if ($value === null) {
            return null;
        }

        $looksLikeDateTime = in_array($castType, ['datetime', 'date'], true)
            || (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}/', $value));

        if (! $looksLikeDateTime) {
            return $value;
        }

        try {
            if (is_string($value)) {
                return Carbon::parse($value)->utc()->format('Y-m-d H:i:s');
            }

            if ($value instanceof \DateTimeInterface) {
                return Carbon::instance($value)->utc()->format('Y-m-d H:i:s');
            }
        } catch (\Exception) {
            return (string) $value;
        }

        return $value;
    }
}
