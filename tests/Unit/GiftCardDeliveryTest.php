<?php

namespace Tests\Unit;

use App\Models\GiftCard;
use App\Models\Invoice;
use App\Services\OdooBookingSyncService;
use App\Services\TaqnyatSmsService;
use App\Services\WhatsApp\JavnaWhatsAppService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;
use Tests\TestCase;

class GiftCardDeliveryTest extends TestCase
{
    public static function deliveryMethods(): array
    {
        return [
            ['center_pickup', false],
            ['traditional', false],
            ['استلام من المركز', false],
            [null, false],
            ['unknown', false],
            ['electronic_card', true],
            ['email', true],
            ['بطاقة الكترونية', true],
        ];
    }

    #[DataProvider('deliveryMethods')]
    public function test_odoo_pdf_delivery_respects_delivery_method(?string $method, bool $shouldSend): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('gift_cards', function (Blueprint $table) {
            $table->id();
            $table->string('delivery_method')->nullable();
            $table->string('recipient_phone');
            $table->string('ref');
            $table->string('pdf_url')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Http::preventStrayRequests();
        Log::spy();
        $gift = GiftCard::create([
            'delivery_method' => $method,
            'recipient_phone' => '966500000001',
            'ref' => 'TEST-GIFT',
        ]);
        $invoice = new Invoice(['gift_ids' => [$gift->id]]);
        $invoice->id = 1;
        $invoice->setRelation('user', null);

        $sms = Mockery::mock(TaqnyatSmsService::class);
        $whatsApp = Mockery::mock(JavnaWhatsAppService::class);
        $this->app->instance(TaqnyatSmsService::class, $sms);
        $this->app->instance(JavnaWhatsAppService::class, $whatsApp);

        if ($shouldSend) {
            $sms->shouldReceive('sendGift')->once()->with(
                '966500000001', Mockery::type('array'), 'recipient'
            )->andReturn(true);
            $whatsApp->shouldReceive('resolveGiftCardPdfTemplateName')->once()->andReturn('gift_pdf');
            $whatsApp->shouldReceive('sendTemplateWithDocument')->once()->with(
                '966500000001', 'https://example.test/gift.pdf', 'GiftCard_TEST-GIFT.pdf',
                Mockery::type('array'), 'gift_pdf', null, false
            )->andReturn(true);
        } else {
            $sms->shouldNotReceive('sendGift');
            $whatsApp->shouldNotReceive('sendTemplateWithDocument');
            $whatsApp->shouldNotReceive('sendDocument');
        }

        $handler = new ReflectionMethod(OdooBookingSyncService::class, 'handleOdooPaymentResponse');
        $handler->setAccessible(true);
        $handler->invoke(new OdooBookingSyncService(), $invoice, [
            'gift_cards_created' => [[
                'code' => 'TEST-GIFT',
                'pdf_url' => 'https://example.test/gift.pdf',
            ]],
        ]);

        $this->assertSame('https://example.test/gift.pdf', $gift->fresh()->pdf_url);
        Log::shouldNotHaveReceived('error');
    }
}
