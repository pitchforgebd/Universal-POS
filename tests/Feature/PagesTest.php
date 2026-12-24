<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Opens every page that needs no id in its address and fails on any server error.
 */
class PagesTest extends TestCase
{
    /** Calls outside services, or changes files or settings. */
    const SKIP = '#^(_|logout|regenerate|backup/create|broadcasting|oauth|api/|log-viewer|myfatoorah|pesapal|package-duration-update|reset-mapping|courier/redx|subscription/|accounting/(reset-data|create-default-accounts)|.*/?install|taxonomies(/create|-ajax-index-page)?$|modules/data/check-staff-pin|labels/print-pdf)#';

    /** Named when a page ends PHP with exit(), which would otherwise look like a passing run. */
    private static $current;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        register_shutdown_function(function () {
            if (self::$current) {
                fwrite(STDERR, "\nSTOPPED BY exit() IN: ".self::$current."\n");
                exit(1);
            }
        });
    }

    private function sweep($user, $filter)
    {
        $bad = [];
        $seen = 0;
        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();
            if (! in_array('GET', $route->methods()) || str_contains($uri, '{') || preg_match(self::SKIP, $uri) || ! $filter($uri)) {
                continue;
            }
            foreach ([[], ['X-Requested-With' => 'XMLHttpRequest']] as $headers) {
                $this->flushSession();
                self::$current = $uri;
                $level = ob_get_level();
                $response = $this->actingAs($user->fresh())->withHeaders($headers)->get('/'.$uri);
                $this->flushHeaders();
                while (ob_get_level() > $level) {
                    ob_end_clean();
                }
                $seen++;
                if ($response->getStatusCode() >= 500) {
                    $e = $response->exception;
                    $bad[] = $uri.($headers ? ' (ajax)' : '').': '.($e ? substr($e->getMessage(), 0, 160).' @'.basename($e->getFile()).':'.$e->getLine() : $response->getStatusCode());
                }
            }
        }
        self::$current = null;
        $this->assertGreaterThan(20, $seen);
        $known = require __DIR__.'/known-page-errors.php';
        $new = array_filter($bad, fn ($line) => ! in_array(explode(':', $line)[0], $known));
        if (getenv('SHOW_ALL')) {
            fwrite(STDERR, "\n$seen requests\n".implode("\n", $bad)."\n");
        }
        $this->assertSame([], array_values($new));
    }

    public function test_shop_pages_a_to_h()
    {
        $this->sweep($this->shopAdmin(), fn ($u) => strcasecmp($u, 'i') < 0 && ! str_starts_with($u, 'contact/'));
    }

    public function test_shop_pages_i_to_r()
    {
        $this->sweep($this->shopAdmin(), fn ($u) => strcasecmp($u, 'i') >= 0 && strcasecmp($u, 's') < 0);
    }

    public function test_shop_pages_s_to_z()
    {
        $this->sweep($this->shopAdmin(), fn ($u) => strcasecmp($u, 's') >= 0 && ! str_starts_with($u, 'superadmin'));
    }

    public function test_console_pages()
    {
        $this->sweep($this->consoleOwner(), fn ($u) => str_starts_with($u, 'superadmin') || in_array($u, ['manage-modules', 'backup', 'user/profile']));
    }

    public function test_console_is_closed_to_shops()
    {
        foreach (['superadmin', 'superadmin/business', 'superadmin/fees', 'manage-modules', 'backup'] as $uri) {
            $this->assertContains($this->actingAs($this->shopAdmin())->get('/'.$uri)->getStatusCode(), [302, 403, 404], $uri);
        }
    }

    public function test_guest_is_sent_to_login()
    {
        foreach (['home', 'pos/create', 'sells', 'superadmin', 'reports/profit-loss'] as $uri) {
            $this->get('/'.$uri)->assertRedirect('/login');
        }
        $this->get('/login')->assertOk();
    }
}
