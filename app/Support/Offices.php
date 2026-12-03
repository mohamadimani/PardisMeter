<?php

namespace App\Support;

/**
 * The head office and any representative offices, for the footer and the
 * contact page: one entry per office, each with its own address and phone.
 *
 * Branches live in the `branches` setting (a list edited as a repeater under
 * Settings → اطلاعات تماس). Before that list existed there was one branch in
 * the branch_label / branch_address / branch_phone settings, written by
 * AddMashhadBranchSeeder; it is read from there until the list is first saved.
 */
class Offices
{
    /**
     * @return list<array{label: string, address: ?string, phones: list<string>, head: bool}>
     */
    public static function all(?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        $branches = self::branches($locale);

        $head = [
            'label' => $branches ? __('site.contact.head_office') : __('site.contact.address'),
            'address' => SiteSettings::get('contact_address'),
            'phones' => self::phones(SiteSettings::get('contact_phone')),
            'head' => true,
        ];

        $offices = filled($head['address']) || $head['phones'] ? [$head] : [];

        return [...$offices, ...$branches];
    }

    /**
     * @return list<array{label: string, address: ?string, phones: list<string>, head: bool}>
     */
    public static function branches(?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        $raw = SiteSettings::all();

        $items = array_key_exists('branches', $raw) && is_array($raw['branches'])
            ? $raw['branches']
            : self::legacy();

        $out = [];

        foreach ($items as $item) {
            $address = self::pick($item, 'address', $locale);
            $phones = self::phones($item['phone'] ?? null);

            if (blank($address) && ! $phones) {
                continue;
            }

            $out[] = [
                'label' => self::pick($item, 'label', $locale) ?: __('site.contact.branch_default'),
                'address' => $address,
                'phones' => $phones,
                'head' => false,
            ];
        }

        return $out;
    }

    /** The single branch stored before the list existed, in the list's shape. */
    public static function legacy(): array
    {
        $raw = SiteSettings::all();
        $label = is_array($raw['branch_label'] ?? null) ? $raw['branch_label'] : [];
        $address = is_array($raw['branch_address'] ?? null) ? $raw['branch_address'] : [];

        if (! array_filter($address) && blank($raw['branch_phone'] ?? null)) {
            return [];
        }

        return [[
            'label_fa' => $label['fa'] ?? null,
            'label_en' => $label['en'] ?? null,
            'address_fa' => $address['fa'] ?? null,
            'address_en' => $address['en'] ?? null,
            'phone' => $raw['branch_phone'] ?? null,
        ]];
    }

    /** Persian, or English for every other language, or Persian as a last resort. */
    protected static function pick(array $item, string $field, string $locale): ?string
    {
        $value = $locale === 'fa'
            ? ($item["{$field}_fa"] ?? null)
            : (($item["{$field}_en"] ?? null) ?: ($item["{$field}_fa"] ?? null));

        return filled($value) ? trim($value) : null;
    }

    /** @return list<string> */
    protected static function phones(?string $value): array
    {
        return filled($value) ? (Phone::numbers($value) ?: [trim($value)]) : [];
    }
}
