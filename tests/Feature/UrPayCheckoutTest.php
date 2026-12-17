<?php

namespace Tests\Feature;

use App\Services\Payment\PaymentAttemptService;
use App\Services\Payment\Strategies\UrPayPaymentStrategy;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request as GatewayRequest;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;
use Tests\TestCase;

class UrPayCheckoutTest extends TestCase
{
    public static function checkoutPaths(): array
    {
        return [
            'direct API' => ['api/orders', 20, 30, ['payment_url' => 'https://gateway.test/pay']],
            'hosted' => ['pg/payment/hosted.htm', 25, 35, [['status' => '1', 'result' => '123:https://gateway.test/pay']]],
        ];
    }

    #[DataProvider('checkoutPaths')]
    public function test_checkout_applies_connection_timeout_once(string $path, int $connect, int $total, array $response): void
    {
        config([
            'urpay.base_url' => 'https://gateway.test',
            'urpay.create_order_path' => $path,
            'urpay.verify_order_path' => '',
            'urpay.checkout_url_template' => '',
            'urpay.checkout_connect_timeout' => $connect,
            'urpay.tranportal_id' => 'test',
            'urpay.tranportal_password' => 'test',
            'urpay.token' => str_repeat('x', 32),
        ]);
        Log::spy();
        Http::fake(function ($request, $options) use ($path, $connect, $total, $response) {
            $this->assertSame("https://gateway.test/{$path}", $request->url());
            $this->assertSame($connect, $options['connect_timeout']);
            $this->assertSame($total, $options['timeout']);

            return Http::response($response);
        });

        $checkout = (new ReflectionMethod(UrPayPaymentStrategy::class, 'createCheckoutRequest'))->invoke(
            new UrPayPaymentStrategy(), Request::create('/pay', 'POST'), 50.0, ['cart_ids' => [1]],
            ['success' => 'https://shop.test/ok', 'failure' => 'https://shop.test/error']
        );

        $this->assertSame('redirect', $checkout['type']);
        Http::assertSentCount(1);
    }

    public function test_connection_check_rejects_an_insecure_url_without_printing_secrets(): void
    {
        config(['urpay.checkout_url_template' => '', 'urpay.base_url' => 'http://gateway.test/?key=secret']);

        $this->artisan('urpay:check-connection')
            ->doesntExpectOutputToContain('secret')
            ->assertExitCode(2);
    }

    public function test_timeout_is_logged_once_without_exposing_the_request_to_the_dashboard(): void
    {
        config([
            'urpay.base_url' => 'https://gateway.test',
            'urpay.create_order_path' => 'orders',
            'urpay.verify_order_path' => '',
            'urpay.checkout_url_template' => '',
            'urpay.checkout_connect_timeout' => 20,
        ]);
        Log::spy();
        URL::shouldReceive('temporarySignedRoute')->andReturn('https://shop.test/return');
        $strategy = Mockery::mock(UrPayPaymentStrategy::class)->makePartial()->shouldAllowMockingProtectedMethods();
        $data = ['attempt_id' => 42, 'user_id' => 1, 'payment_method' => 'urpay'];
        $strategy->shouldReceive('preparePaymentFlow')->andReturn([
            'data' => $data, 'subResult' => [], 'remainingAmount' => 50,
        ]);
        $strategy->shouldReceive('createPaymentAttempt')->andReturn([null, $data]);
        $attempts = $this->mock(PaymentAttemptService::class);
        $attempts->shouldReceive('markPending')->once();
        $attempts->shouldReceive('markFailed')->once()->with(42, Mockery::on(
            fn ($message) => str_contains($message, 'تعذر الاتصال') && ! str_contains($message, 'secret')
        ), []);

        $calls = 0;
        Http::fake(function () use (&$calls) {
            $calls++;
            $url = 'https://gateway.test/orders?key=secret';
            $cause = new ConnectException('timeout', new GatewayRequest('POST', $url), null, [
                'errno' => 28, 'url' => $url, 'connect_time' => 0.1, 'total_time' => 20.001,
            ]);
            throw new ConnectionException("cURL error 28 for {$url}", 0, $cause);
        });

        $response = $strategy->pay(Request::create('/pay', 'POST', [], [], [], ['HTTP_ACCEPT' => 'application/json']), 'cart');

        $this->assertSame(1, $calls);
        $this->assertStringNotContainsString('secret', $response->getContent());
        Log::shouldHaveReceived('warning')->once()->with('URPAY checkout connection failed.', [
            'attempt_id' => 42, 'mode' => 'api', 'host' => 'gateway.test', 'connect_timeout' => 20,
            'curl' => ['errno' => 28, 'connect_time' => 0.1, 'total_time' => 20.001],
        ]);
    }
}
