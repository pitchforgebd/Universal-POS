<?php

namespace App\Utils;

use App\Scopes\ShopScope;
use Illuminate\Support\Facades\Event;

/**
 * Takes scripts out of text people type or import. Hundreds of screens and receipts print stored
 * text as HTML, so it has to be harmless before it is stored. Plain text is left as it is.
 */
class SafeText
{
    private static $purifier;

    /** Second net, for records that do not come from a form, such as Excel imports. */
    public static function register()
    {
        Event::listen('eloquent.saving: *', function ($event, $data) {
            $model = $data[0];
            if (ShopScope::shop() === null || ! in_array(get_class($model), ShopScope::OWNED, true)) {
                return;
            }
            foreach ($model->getDirty() as $key => $value) {
                // lists stored as JSON: cleaning the encoded text would break it
                if (! is_string($value) || in_array(substr($value, 0, 1), ['{', '['], true)) {
                    continue;
                }
                $clean = self::clean($value);
                if ($clean !== $value) {
                    $model->setAttribute($key, $clean);
                }
            }
        });
    }

    public static function clean(string $text): string
    {
        // "Rahim <rahim@example.com>" is not HTML
        $probe = preg_replace('/<[^\s<>\/]+@[^\s<>\/]+>/', '', $text) ?? $text;
        if (preg_match('/<[a-z!\/?]/i', $probe)) {
            $text = self::purifier()->purify($text);
            // {invoice_url} and the like in message templates
            $text = preg_replace('/%7B(\w+)%7D/i', '{$1}', $text);
        } elseif (preg_match('/["\'`]/', $text)) {
            // text that would end an attribute and start an event handler of its own
            $text = preg_replace('/(["\'`\s\/])on[a-z]{3,}\s*=/i', '$1', $text) ?? '';
        }

        return preg_match('/^[\s\x00-\x1f]*(javascript|vbscript|data:text\/html)[\s\x00-\x1f]*[:;,]/i', $text) ? '' : $text;
    }

    private static function purifier()
    {
        if (! self::$purifier) {
            $cache = storage_path('framework/cache/purifier');
            if (! is_dir($cache)) {
                @mkdir($cache, 0775, true);
            }
            $config = \HTMLPurifier_Config::createDefault();
            $config->set('Cache.SerializerPath', is_writable($cache) ? $cache : null);
            if (! is_writable($cache)) {
                $config->set('Cache.DefinitionImpl', null);
            }
            $config->set('Attr.AllowedFrameTargets', ['_blank']);
            // pictures pasted into the text editor
            $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true, 'tel' => true, 'data' => true]);
            self::$purifier = new \HTMLPurifier($config);
        }

        return self::$purifier;
    }
}
