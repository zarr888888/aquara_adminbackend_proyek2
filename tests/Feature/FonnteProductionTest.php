<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\OtpService;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class FonnteProductionTest extends TestCase
{
    private const PHONE = '+6281234567890';

    public function createApplication()
    {
        $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
        $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.key' => 'local-fonnte-test-key',
            'database.default' => 'sqlite',
            'database.connections.sqlite.url' => null,
            'database.connections.sqlite.database' => ':memory:',
            'services.fonnte.enabled' => false,
            'services.fonnte.production_enabled' => true,
            'services.fonnte.token' => 'fake-device-token',
        ]);
        $this->app->instance('env', 'production');
        DB::statement('CREATE TABLE users (id INTEGER PRIMARY KEY, email TEXT, phone TEXT, phone_verified_at TEXT, otp TEXT, otp_expired_at TEXT)');
        (require database_path('migrations/2026_09_27_134324_create_otp_challenges_table.php'))->up();
        DB::table('users')->insert(['id' => 1, 'phone' => self::PHONE, 'phone_verified_at' => now()]);
        Http::preventStrayRequests();
    }

    public function test_production_dispatches_and_consumes_code_once(): void
    {
        $code = null;
        Http::fake(['https://api.fonnte.com/send' => function (Request $request) use (&$code) {
            $this->assertTrue($request->hasHeader('Authorization', 'fake-device-token'));
            $this->assertSame(ltrim(self::PHONE, '+'), $request['target']);
            $this->assertSame(1, preg_match('/OTP login: ([0-9]{6})\./', $request['message'], $match));
            $code = $match[1];

            return Http::response(['status' => true]);
        }]);

        $otp = app(OtpService::class);
        $user = User::findOrFail(1);
        $otp->issue($user, 'login', 'wa', self::PHONE, '192.0.2.1');
        Http::assertSentCount(1);
        $this->assertNotNull($code);
        $this->assertNotSame($code, DB::table('otp_challenges')->value('code_hash'));
        $this->assertSame('ok', $otp->consume($user, 'login', $code, fn () => 'ok', self::PHONE, 'wa'));
        $this->assertHttpStatus(401, fn () => $otp->consume($user, 'login', $code, fn () => 'replayed', self::PHONE, 'wa'));
        $this->assertHttpStatus(429, fn () => $otp->issue($user, 'login', 'wa', self::PHONE, '192.0.2.1'));
        Http::assertSentCount(1);
    }

    public function test_production_flag_and_token_are_required_before_dispatch(): void
    {
        Http::fake();
        $user = User::findOrFail(1);
        $send = fn () => app(OtpService::class)->issue($user, 'login', 'wa', self::PHONE, '192.0.2.1');
        config(['services.fonnte.production_enabled' => false, 'services.fonnte.enabled' => true]);
        $this->assertHttpStatus(503, $send);
        config(['services.fonnte.production_enabled' => true, 'services.fonnte.token' => '']);
        $this->assertHttpStatus(503, $send);
        Http::assertNothingSent();
        $this->assertSame(0, DB::table('otp_challenges')->count());
    }

    public function test_provider_rejection_leaves_challenge_unusable_without_retry(): void
    {
        Http::fake(['https://api.fonnte.com/send' => Http::response(['status' => false, 'reason' => 'insufficient quota'])]);
        $user = User::findOrFail(1);
        $this->assertHttpStatus(503, fn () => app(OtpService::class)->issue($user, 'reset', 'wa', self::PHONE, '192.0.2.1'));
        Http::assertSentCount(1);
        $this->assertNotNull(DB::table('otp_challenges')->value('consumed_at'));
    }

    private function assertHttpStatus(int $expected, callable $action): void
    {
        try {
            $action();
        } catch (HttpExceptionInterface $exception) {
            $this->assertSame($expected, $exception->getStatusCode());

            return;
        }

        $this->fail('Expected HTTP status '.$expected);
    }
}