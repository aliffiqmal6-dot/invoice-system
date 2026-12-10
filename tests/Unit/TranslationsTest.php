<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Every fixed label used in the React screens must have a Malay translation,
 * so no screen shows stray English to Malay users.
 */
class TranslationsTest extends TestCase
{
    public function test_every_ui_label_has_a_malay_translation(): void
    {
        $root = dirname(__DIR__, 2);
        $ms = json_decode(file_get_contents("{$root}/lang/ms.json"), true, flags: JSON_THROW_ON_ERROR);

        $missing = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator("{$root}/resources/js"));
        foreach ($files as $file) {
            if (! preg_match('/\.tsx?$/', $file->getFilename())) {
                continue;
            }
            preg_match_all("/\\bt\\(\\s*'((?:[^'\\\\]|\\\\.)+)'/", file_get_contents($file->getPathname()), $matches);
            foreach ($matches[1] as $key) {
                $key = stripslashes($key);
                if (! array_key_exists($key, $ms)) {
                    $missing[] = $key;
                }
            }
        }

        $this->assertSame([], array_values(array_unique($missing)), 'Missing in lang/ms.json');
    }

    public function test_role_and_field_keys_exist_in_both_languages(): void
    {
        $root = dirname(__DIR__, 2);
        foreach (['ms', 'en'] as $locale) {
            $dict = json_decode(file_get_contents("{$root}/lang/{$locale}.json"), true, flags: JSON_THROW_ON_ERROR);
            foreach (['admin', 'accounts', 'staff'] as $role) {
                $this->assertArrayHasKey("role.{$role}", $dict, $locale);
                $this->assertArrayHasKey("role.{$role}.description", $dict, $locale);
            }
            foreach (['ssm_registration_no', 'address_line1', 'phone', 'email', 'bank_name', 'bank_account_no'] as $field) {
                $this->assertArrayHasKey("field.{$field}", $dict, $locale);
            }
            $dynamic = [
                'status' => ['draft', 'issued', 'accepted', 'rejected', 'expired', 'voided', 'overdue'],
                'category' => ['photobooth', 'booth_360', 'ai_booth', 'addon', 'other'],
                'channel' => ['download', 'print', 'share', 'whatsapp_link', 'copy_link', 'email', 'client_view'],
                'delivery' => ['queued', 'sent', 'failed', 'delivered', 'opened'],
            ];
            foreach ($dynamic as $group => $keys) {
                foreach ($keys as $key) {
                    $this->assertArrayHasKey("{$group}.{$key}", $dict, $locale);
                }
            }
        }
    }
}
