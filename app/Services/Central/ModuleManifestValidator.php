<?php

namespace App\Services\Central;

use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ModuleManifestValidator
{
    public function normalize(?array $manifest): ?array
    {
        if ($manifest === null) {
            return null;
        }

        if (array_is_list($manifest)) {
            throw ValidationException::withMessages([
                'manifest_json' => 'Manifest wajib berupa JSON object.',
            ]);
        }

        $normalized = Arr::only($manifest, [
            'contract_version',
            'version',
            'features',
            'permissions',
            'transaction_sections',
            'navigation',
        ]);

        $normalized['contract_version'] = $this->stringValue(
            $manifest['contract_version'] ?? '1.0',
            'contract_version',
            20,
        );

        if (array_key_exists('version', $manifest)) {
            $normalized['version'] = $this->stringValue($manifest['version'], 'version', 40);
        }

        if (array_key_exists('features', $manifest)) {
            $normalized['features'] = $this->normalizeKeyedItems($manifest['features'], 'features');
        }

        if (array_key_exists('permissions', $manifest)) {
            $normalized['permissions'] = $this->normalizeKeyedItems($manifest['permissions'], 'permissions');
        }

        if (array_key_exists('transaction_sections', $manifest)) {
            $normalized['transaction_sections'] = $this->normalizeTransactionSections($manifest['transaction_sections']);
        }

        if (array_key_exists('navigation', $manifest)) {
            $normalized['navigation'] = $this->normalizeNavigation($manifest['navigation']);
        }

        return $normalized;
    }

    private function normalizeKeyedItems(mixed $items, string $field): array
    {
        if (! is_array($items) || ! array_is_list($items)) {
            throw ValidationException::withMessages([
                'manifest_json' => "Manifest {$field} wajib berupa array.",
            ]);
        }

        return collect($items)
            ->map(fn (mixed $item): array => $this->normalizeKeyedItem($item, $field))
            ->keyBy('key')
            ->values()
            ->all();
    }

    private function normalizeKeyedItem(mixed $item, string $field): array
    {
        if (is_string($item)) {
            $key = $this->normalizeKey($item, $field);

            return [
                'key' => $key,
                'label' => Str::headline($item),
                'description' => ucfirst(str_replace('_', ' ', $key)).' tersedia untuk tenant.',
                'default_enabled' => false,
            ];
        }

        if (! is_array($item) || array_is_list($item)) {
            throw ValidationException::withMessages([
                'manifest_json' => "Setiap item {$field} wajib string atau object.",
            ]);
        }

        $key = $this->normalizeKey((string) ($item['key'] ?? ''), "{$field}.key");

        return [
            'key' => $key,
            'label' => $this->stringValue($item['label'] ?? Str::headline($key), "{$field}.label", 80),
            'description' => $this->optionalStringValue($item['description'] ?? '', "{$field}.description", 240),
            'default_enabled' => (bool) ($item['default'] ?? $item['default_enabled'] ?? false),
        ];
    }

    private function normalizeTransactionSections(mixed $sections): array
    {
        if (! is_array($sections) || ! array_is_list($sections)) {
            throw ValidationException::withMessages([
                'manifest_json' => 'Manifest transaction_sections wajib berupa array.',
            ]);
        }

        return collect($sections)
            ->map(function (mixed $section): array {
                if (! is_array($section) || array_is_list($section)) {
                    throw ValidationException::withMessages([
                        'manifest_json' => 'Setiap transaction section wajib berupa object.',
                    ]);
                }

                return [
                    'key' => $this->normalizeKey((string) ($section['key'] ?? ''), 'transaction_sections.key'),
                    'title' => $this->stringValue($section['title'] ?? $section['label'] ?? '', 'transaction_sections.title', 100),
                    'description' => $this->optionalStringValue($section['description'] ?? '', 'transaction_sections.description', 240),
                ];
            })
            ->keyBy('key')
            ->values()
            ->all();
    }

    private function normalizeNavigation(mixed $items): array
    {
        if (! is_array($items) || ! array_is_list($items)) {
            throw ValidationException::withMessages([
                'manifest_json' => 'Manifest navigation wajib berupa array.',
            ]);
        }

        return collect($items)
            ->map(function (mixed $item): array {
                if (! is_array($item) || array_is_list($item)) {
                    throw ValidationException::withMessages([
                        'manifest_json' => 'Setiap navigation item wajib berupa object.',
                    ]);
                }

                return [
                    'label' => $this->stringValue($item['label'] ?? '', 'navigation.label', 80),
                    'icon' => $this->iconValue($item['icon'] ?? 'bi-circle'),
                    'route' => isset($item['route']) ? $this->stringValue($item['route'], 'navigation.route', 120) : null,
                ];
            })
            ->all();
    }

    private function normalizeKey(string $key, string $field): string
    {
        $key = Str::slug(trim($key), '_');

        if ($key === '' || strlen($key) > 80) {
            throw ValidationException::withMessages([
                'manifest_json' => "Manifest {$field} wajib berisi key stabil maksimal 80 karakter.",
            ]);
        }

        return $key;
    }

    private function stringValue(mixed $value, string $field, int $max): string
    {
        if (! is_string($value) && ! is_numeric($value)) {
            throw ValidationException::withMessages([
                'manifest_json' => "Manifest {$field} wajib berupa string.",
            ]);
        }

        $value = trim((string) $value);

        if ($value === '' || mb_strlen($value) > $max) {
            throw ValidationException::withMessages([
                'manifest_json' => "Manifest {$field} wajib diisi maksimal {$max} karakter.",
            ]);
        }

        return $value;
    }

    private function optionalStringValue(mixed $value, string $field, int $max): string
    {
        if ($value === null) {
            return '';
        }

        if (! is_string($value) && ! is_numeric($value)) {
            throw ValidationException::withMessages([
                'manifest_json' => "Manifest {$field} wajib berupa string.",
            ]);
        }

        $value = trim((string) $value);

        if (mb_strlen($value) > $max) {
            throw ValidationException::withMessages([
                'manifest_json' => "Manifest {$field} maksimal {$max} karakter.",
            ]);
        }

        return $value;
    }

    private function iconValue(mixed $value): string
    {
        $icon = $this->stringValue($value, 'navigation.icon', 60);

        if (! preg_match('/^bi-[a-z0-9-]+$/', $icon)) {
            throw ValidationException::withMessages([
                'manifest_json' => 'Manifest navigation.icon hanya boleh memakai class Bootstrap Icon.',
            ]);
        }

        return $icon;
    }
}
