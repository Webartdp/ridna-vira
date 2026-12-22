<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Tests\TestCase;

class ContactFormTest extends TestCase
{
    use RefreshDatabase;

    private const DATA = [
        'name' => 'Автор звернення',
        'email' => 'sender@example.test',
        'topic' => 'other',
        'message' => 'Перевірка надсилання звернення з сайту.',
        'consent' => '1',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        config([
            'mail.default' => 'local_smtp',
            'mail.contact_mailer' => null,
            'services.telegram.bot_token' => null,
        ]);
        Mail::mailer('local_smtp')->setSymfonyTransport(new ArrayTransport);
    }

    public function test_local_exim_requires_verified_tls_for_the_mail_host_over_loopback(): void
    {
        $transport = Mail::createSymfonyTransport(config('mail.mailers.local_smtp'));
        $this->assertInstanceOf(EsmtpTransport::class, $transport);
        $this->assertTrue($transport->isTlsRequired());
        $this->assertSame('', $transport->getUsername());
        $stream = $transport->getStream();
        $this->assertSame('127.0.0.1', $stream->getHost());
        $this->assertSame(25, $stream->getPort());
        $ssl = $stream->getStreamOptions()['ssl'];
        $this->assertSame('mail.ridnavira.com.ua', $ssl['peer_name']);
        $this->assertTrue($ssl['SNI_enabled']);
        $this->assertTrue($ssl['verify_peer']);
        $this->assertTrue($ssl['verify_peer_name']);
    }

    public function test_production_contacts_bypass_account_smtp_without_changing_other_mail(): void
    {
        config(['mail.default' => 'smtp']);
        Mail::mailer('smtp')->setSymfonyTransport(new ArrayTransport);
        $this->withoutMiddleware();
        $this->app['env'] = 'production';

        try {
            $this->postJson(route('contact.submit'), self::DATA)->assertOk()->assertJsonPath('sent', true);
            $this->assertCount(1, Mail::mailer('local_smtp')->getSymfonyTransport()->messages());
            $this->assertSame('smtp', config('mail.default'));
            $this->assertCount(0, Mail::mailer('smtp')->getSymfonyTransport()->messages());
        } finally {
            $this->app['env'] = 'testing';
        }
    }

    public function test_browser_gets_json_field_errors_without_redirects_or_mail(): void
    {
        $this->from(route('contact'))->post(route('contact.submit'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'topic', 'message', 'consent']);

        $this->postJson(route('contact.submit'), [...self::DATA, 'message' => 'Тест'])
            ->assertUnprocessable()->assertJsonValidationErrors('message');

        $this->assertCount(0, Mail::mailer('local_smtp')->getSymfonyTransport()->messages());
    }

    public function test_production_log_driver_is_not_mistaken_for_delivery(): void
    {
        config(['mail.default' => 'log']);
        $this->withoutMiddleware();
        $this->app['env'] = 'production';

        try {
            $this->postJson(route('contact.submit'), self::DATA)->assertOk()->assertJsonPath('sent', true);
            $this->assertCount(1, Mail::mailer('local_smtp')->getSymfonyTransport()->messages());
        } finally {
            $this->app['env'] = 'testing';
        }
    }

    public function test_a_non_production_log_driver_never_relays_the_message(): void
    {
        config(['mail.default' => 'log']);

        $this->postJson(route('contact.submit'), self::DATA)
            ->assertStatus(503)->assertJsonPath('sent', false);
        $this->assertCount(0, Mail::mailer('local_smtp')->getSymfonyTransport()->messages());
    }

    public function test_smtp_failure_uses_local_mailer_once(): void
    {
        config(['mail.default' => 'smtp']);
        $this->rejectMailOn('smtp');

        $this->postJson(route('contact.submit'), self::DATA)->assertOk()->assertJsonPath('sent', true);

        $this->assertCount(1, Mail::mailer('local_smtp')->getSymfonyTransport()->messages());
    }

    public function test_both_mailers_failing_returns_an_error_without_telegram(): void
    {
        config([
            'mail.default' => 'smtp',
            'services.telegram.bot_token' => '123456:abc_DE-f',
            'services.telegram.chat_id' => '424242',
        ]);
        $this->rejectMailOn('smtp');
        $this->rejectMailOn('local_smtp');

        $this->postJson(route('contact.submit'), self::DATA)
            ->assertStatus(503)->assertJsonPath('sent', false);
        $this->assertDatabaseCount('telegram_alerts', 0);
    }

    public function test_local_failure_is_not_retried_on_the_same_transport(): void
    {
        $this->rejectMailOn('local_smtp');

        $this->postJson(route('contact.submit'), self::DATA)
            ->assertStatus(503)->assertJsonPath('sent', false)->assertDontSee('SMTP failure');
    }

    public function test_cancelled_mail_is_not_reported_as_sent(): void
    {
        Event::listen(MessageSending::class, fn () => false);

        $this->postJson(route('contact.submit'), self::DATA)
            ->assertStatus(503)->assertJsonPath('sent', false);
        $this->assertCount(0, Mail::mailer('local_smtp')->getSymfonyTransport()->messages());
    }

    private function rejectMailOn(string $mailer): void
    {
        $transport = $this->createMock(TransportInterface::class);
        $transport->expects($this->once())->method('send')->willThrowException(new TransportException('SMTP failure'));
        Mail::mailer($mailer)->setSymfonyTransport($transport);
    }
}
