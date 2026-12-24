<?php

namespace Tests\Feature;

use App\Barcode;
use App\Contact;
use App\InvoiceScheme;
use App\LoginLog;
use App\Product;
use App\Transaction;
use App\User;
use App\Utils\TwoFactor;
use App\Variation;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FA\Google2FA;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    const AJAX = ['X-Requested-With' => 'XMLHttpRequest'];

    // ---- one shop cannot reach another

    public function test_a_shop_sees_only_its_own_records()
    {
        $shop = $this->shopAdmin();
        $sale = Transaction::where('business_id', $shop->business_id)->where('type', 'sell')->firstOrFail();
        $product = Product::where('business_id', $shop->business_id)->firstOrFail();
        $variation = Variation::where('product_id', $product->id)->firstOrFail();
        $contact = Contact::where('business_id', $shop->business_id)->firstOrFail();

        auth()->setUser($this->otherShopAdmin());
        $this->assertNull(Transaction::find($sale->id));
        $this->assertNull(Product::find($product->id));
        $this->assertNull(Variation::find($variation->id));
        $this->assertNull(Contact::find($contact->id));

        auth()->setUser($shop);
        $this->assertNotNull(Transaction::find($sale->id));
        $this->assertNotNull(Variation::find($variation->id));

        auth()->setUser($this->owner());
        $this->assertNotNull(Transaction::find($sale->id));
    }

    public function test_another_shop_cannot_change_records_by_id()
    {
        $shop = $this->shopAdmin();
        $scheme = InvoiceScheme::where('business_id', $shop->business_id)->firstOrFail();
        $role = Role::where('name', 'Cashier#'.$shop->business_id)->firstOrFail();
        $sale = Transaction::where('business_id', $shop->business_id)->where('type', 'sell')->firstOrFail();
        $payment = $sale->payment_lines()->first();
        $label = Barcode::whereNull('business_id')->first();
        $other = $this->otherShopAdmin();
        $as = fn () => $this->actingAs($other)->withHeaders(self::AJAX);

        $as()->put('/invoice-schemes/'.$scheme->id, ['name' => 'Stolen', 'scheme_type' => 'blank', 'prefix' => 'X', 'start_number' => 1, 'total_digits' => 4, 'number_type' => 'sequential']);
        $as()->delete('/invoice-schemes/'.$scheme->id);
        $as()->put('/roles/'.$role->id, ['name' => 'Stolen', 'permissions' => []]);
        $as()->delete('/pos/'.$sale->id);
        if ($payment) {
            $as()->delete('/payments/'.$payment->id);
            $this->assertDatabaseHas('transaction_payments', ['id' => $payment->id]);
        }
        if ($label) {
            $as()->put('/barcodes/'.$label->id, ['name' => 'Stolen']);
            $this->assertDatabaseHas('barcodes', ['id' => $label->id, 'name' => $label->name]);
        }
        $this->assertDatabaseHas('invoice_schemes', ['id' => $scheme->id, 'name' => $scheme->name]);
        $this->assertDatabaseHas('roles', ['id' => $role->id, 'name' => $role->name]);
        $this->assertDatabaseHas('transactions', ['id' => $sale->id]);
        $this->assertContains($as()->get('/sells/'.$sale->id)->getStatusCode(), [403, 404]);
    }

    public function test_public_invoice_link_opens_for_anyone()
    {
        $sale = Transaction::where('business_id', $this->shopAdmin()->business_id)->where('type', 'sell')->where('status', 'final')->firstOrFail();
        $sale->invoice_token = 'test-token-'.$sale->id;
        $sale->save();
        $this->get('/invoice/'.$sale->invoice_token)->assertOk();
        $this->actingAs($this->otherShopAdmin())->get('/invoice/'.$sale->invoice_token)->assertOk();
    }

    // ---- login

    private function withPassword(User $user, $password = 'Right-pass-123')
    {
        $user->password = Hash::make($password);
        $user->save();

        return $user;
    }

    public function test_login_is_logged_and_locks_after_five_tries()
    {
        $user = $this->withPassword($this->shopAdmin());
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['username' => $user->username, 'password' => 'wrong'])->assertRedirect();
        }
        $this->post('/login', ['username' => $user->username, 'password' => 'Right-pass-123']);
        $this->assertGuest();
        $this->assertSame(5, LoginLog::where('username', $user->username)->where('result', 'wrong_password')->count());
        $this->assertSame(1, LoginLog::where('username', $user->username)->where('result', 'locked')->count());
    }

    public function test_plain_login_and_logout()
    {
        $user = $this->withPassword($this->shopAdmin());
        $this->post('/login', ['username' => $user->username, 'password' => 'Right-pass-123'])->assertRedirect();
        $this->assertAuthenticatedAs($user);
        $this->get('/home')->assertOk();
        $this->assertDatabaseHas('login_logs', ['user_id' => $user->id, 'result' => 'ok']);
        $this->get('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_two_step_login()
    {
        $user = $this->withPassword($this->shopAdmin());
        $secret = TwoFactor::newSecret();
        $codes = TwoFactor::turnOn($user, $secret);

        $this->post('/login', ['username' => $user->username, 'password' => 'Right-pass-123'])->assertRedirect('/login/code');
        $this->assertGuest();
        $this->get('/home')->assertRedirect('/login');
        $this->get('/login/code')->assertOk();
        $this->post('/login/code', ['code' => '000000x'])->assertSessionHasErrors('code');
        $this->assertGuest();

        $code = (new Google2FA)->getCurrentOtp($secret);
        $this->post('/login/code', ['code' => $code])->assertRedirect();
        $this->assertAuthenticatedAs($user);
        $this->assertFalse(TwoFactor::accepts($user, $code), 'a code works once');

        $this->assertTrue(TwoFactor::accepts($user, $codes[0]));
        $this->assertFalse(TwoFactor::accepts($user, $codes[0]), 'a recovery code works once');
        $this->assertStringNotContainsString($secret, (string) $user->fresh()->two_factor_secret);
        $this->assertArrayNotHasKey('two_factor_secret', $user->fresh()->toArray());
    }

    public function test_two_step_codes_cannot_be_guessed_without_limit()
    {
        $user = $this->withPassword($this->shopAdmin());
        $secret = TwoFactor::newSecret();
        TwoFactor::turnOn($user, $secret);
        for ($i = 0; $i < 6; $i++) {
            $this->post('/login', ['username' => $user->username, 'password' => 'Right-pass-123']);
            $this->post('/login/code', ['code' => 'nope']);
        }
        $this->post('/login/code', ['code' => (new Google2FA)->getCurrentOtp($secret)]);
        $this->assertGuest();
    }

    public function test_console_needs_two_step_login()
    {
        $owner = $this->owner();
        TwoFactor::turnOff($owner);
        $this->actingAs($owner)->get('/superadmin')->assertRedirect('/user/security');
        $page = $this->actingAs($owner)->get('/user/security')->assertOk();
        $page->assertSee('<svg', false);
        $secret = session('two_factor_new');
        $this->post('/user/security/on', ['code' => '000'])->assertRedirect('/user/security');
        $this->assertFalse(TwoFactor::isOn($owner->fresh()));
        $this->post('/user/security/on', ['code' => (new Google2FA)->getCurrentOtp($secret)])->assertRedirect('/user/security');
        $this->assertTrue(TwoFactor::isOn($owner->fresh()));
        $this->actingAs($owner->fresh())->get('/superadmin')->assertOk();
    }

    // ---- what people type

    public function test_scripts_are_taken_out_of_text()
    {
        $bad = ['<script>alert(1)</script>Hi', '<img src=x onerror=alert(1)>', '<svg/onload=alert(1)>', '" onmouseover=alert(1) x="', "' autofocus onfocus = alert(1) '", 'javascript:alert(1)', " java\nscript:x<a href='javascript:alert(1)'>a</a>", '<iframe src="https://x.test"></iframe>', '<x@y.z onclick=alert(1)>', '<p style="x" onclick="alert(1)">ok</p>'];
        foreach ($bad as $text) {
            $this->assertDoesNotMatchRegularExpression('/<script|<iframe|<svg|\bon[a-z]+\s*=|^\s*javascript:|href="javascript/i', \App\Utils\SafeText::clean($text), $text);
        }
        foreach (["Rahim & Sons 'Dhaka' <rahim@example.com>", '5 < 6, a > b', 'পাউরুটি "বড়" ১০%', 'Common = 5 on Monday', '{"a":"b"}'] as $text) {
            $this->assertSame($text, \App\Utils\SafeText::clean($text));
        }
        $this->assertSame('<p><b>Dear {contact_name}</b> <a href="{invoice_url}">open</a></p>', \App\Utils\SafeText::clean('<p><b>Dear {contact_name}</b> <a href="{invoice_url}">open</a></p>'));
    }

    public function test_a_shop_cannot_store_a_script()
    {
        $this->actingAs($this->shopAdmin())->withHeaders(self::AJAX)->post('/contacts', ['type' => 'customer', 'first_name' => 'Karim<script>alert(1)</script>', 'mobile' => '01711111111', 'address_line_1' => '<img src=x onerror=alert(1)>Road 5'])->assertJson(['success' => true]);
        $contact = Contact::latest('id')->first();
        $this->assertSame('Karim', trim($contact->name));
        $this->assertStringNotContainsString('onerror', $contact->address_line_1);
        // the way an Excel import stores it
        $contact->update(['city' => 'Dhaka<script>alert(1)</script>']);
        $this->assertSame('Dhaka', $contact->fresh()->city);
    }

    public function test_report_filters_cannot_carry_sql()
    {
        $sql = '0 OR SLEEP(3)';
        $user = $this->shopAdmin();
        foreach (['reports/lot-report?location_id=', 'reports/purchase-payment-report?supplier_id=', 'reports/sell-payment-report?customer_id=', 'reports/product-sell-grouped-report?location_id=', 'reports/product-sell-grouped-by?location_id=', 'reports/stock-report?location_id=', 'reports/profit-loss?start_date='] as $url) {
            \DB::flushQueryLog();
            \DB::enableQueryLog();
            $this->actingAs($user)->withHeaders(self::AJAX)->get('/'.$url.urlencode($sql));
            foreach (\DB::getQueryLog() as $query) {
                $this->assertStringNotContainsString('SLEEP', $query['query'], $url);
            }
            $this->assertNotEmpty(\DB::getQueryLog());
        }
    }

    // ---- uploads

    public function test_backups_are_not_kept_in_a_public_folder()
    {
        foreach (config('backup.backup.destination.disks') as $disk) {
            $this->assertStringNotContainsString(str_replace('\\', '/', public_path()), str_replace('\\', '/', (string) config("filesystems.disks.$disk.root")));
        }
    }

    public function test_code_cannot_be_uploaded()
    {
        $user = $this->shopAdmin();
        $before = count(glob(public_path('uploads/media/*')));
        foreach (['shell.php' => '<?php echo 1;', 'photo.php.jpg' => 'x', 'photo.jpg' => '<?php echo 1;', 'a.svg' => '<svg xmlns="http://www.w3.org/2000/svg"><script>1</script></svg>', 'a.html' => '<html></html>', '.htaccess' => 'x', 'noextension' => 'x'] as $name => $content) {
            $file = \Illuminate\Http\UploadedFile::fake()->createWithContent($name, $content);
            // the fake guesses the type from the name; a real upload is judged by its content
            $real = new \Illuminate\Http\UploadedFile($file->getRealPath(), $name, null, null, true);
            $this->assertFalse(\App\Http\Middleware\SafeUploads::isSafe($real), $name);
            $this->actingAs($user)->post('/user/update', ['first_name' => 'Hacked', 'profile_photo' => $real])->assertRedirect();
            $this->assertNotSame('Hacked', $user->fresh()->first_name, $name);
        }
        $this->assertCount($before, glob(public_path('uploads/media/*')));
        $this->assertTrue(\App\Http\Middleware\SafeUploads::isSafe(\Illuminate\Http\UploadedFile::fake()->image('ছবি ১.png')));
    }

    // ---- passwords, sessions, headers

    public function test_weak_passwords_are_refused_everywhere()
    {
        $user = $this->withPassword($this->shopAdmin());
        foreach (['short1', 'onlyletters', '1234567890'] as $weak) {
            $this->actingAs($user)->post('/user/update-password', ['current_password' => 'Right-pass-123', 'new_password' => $weak]);
            $this->assertTrue(Hash::check('Right-pass-123', $user->fresh()->password), $weak);
        }
        $this->actingAs($user)->post('/user/update-password', ['current_password' => 'Right-pass-123', 'new_password' => 'Better-pass-456']);
        $this->assertTrue(Hash::check('Better-pass-456', $user->fresh()->password));
        $this->get('/home')->assertOk();

        $this->flushSession(); // another person, another browser
        $target = $this->shopAdmin();
        $this->actingAs($this->consoleOwner())->withHeaders(self::AJAX)->post('/superadmin/update-password', ['user_id' => $target->id, 'password' => 'abc123'])->assertJson(['success' => 0]);
    }

    public function test_console_can_still_sign_in_as_a_shop_user()
    {
        $owner = $this->consoleOwner();
        $shop = $this->shopAdmin();
        $this->actingAs($owner)->get('/superadmin')->assertOk();
        $this->get('/sign-in-as-user/'.$shop->id.'?save_current=true')->assertRedirect('/home');
        $this->assertAuthenticatedAs($shop);
        $this->get('/home')->assertOk();
        $this->get('/user/security')->assertForbidden();
        $this->get('/sign-in-as-user/'.$owner->id)->assertRedirect('/home');
        $this->assertAuthenticatedAs($owner);
        $this->get('/superadmin')->assertOk();
    }

    public function test_new_password_ends_other_sessions()
    {
        $user = $this->withPassword($this->shopAdmin());
        $this->post('/login', ['username' => $user->username, 'password' => 'Right-pass-123']);
        $this->get('/home')->assertOk();
        $this->withPassword(User::find($user->id), 'Changed-pass-789'); // from another device
        $this->app['auth']->forgetGuards();
        $this->get('/home')->assertRedirect('/login');
    }

    public function test_security_headers()
    {
        $page = $this->get('/login');
        $page->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString("frame-ancestors 'self'", $page->headers->get('Content-Security-Policy'));
        $this->assertFalse($page->headers->has('Strict-Transport-Security'));
        $this->assertTrue($this->get('https://localhost/login')->headers->has('Strict-Transport-Security'));
    }

    public function test_api_tokens_are_short_lived()
    {
        $this->assertLessThanOrEqual(1, \Laravel\Passport\Passport::tokensExpireIn()->h);
        $this->assertSame(0, \Laravel\Passport\Passport::tokensExpireIn()->days ?: 0);
        $this->getJson('/api/user')->assertUnauthorized();
    }

    public function test_api_tokens_need_a_scope_and_can_be_revoked()
    {
        $user = $this->shopAdmin();
        app(\Laravel\Passport\ClientRepository::class)->createPersonalAccessClient(null, 'Test', 'http://localhost');
        $token = $user->createToken('no scope')->accessToken;
        $this->getJson('/api/user', ['Authorization' => 'Bearer '.$token])->assertForbidden();
        $this->app['auth']->forgetGuards();

        $token = $user->createToken('app', ['profile'])->accessToken;
        $this->getJson('/api/user', ['Authorization' => 'Bearer '.$token])->assertOk()->assertJson(['id' => $user->id])->assertJsonMissing(['two_factor_secret']);
        $this->app['auth']->forgetGuards();

        $this->actingAs($user, 'web')->post('/user/security/revoke-tokens')->assertRedirect('/user/security');
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->getJson('/api/user', ['Authorization' => 'Bearer '.$token])->assertUnauthorized();
    }
}
