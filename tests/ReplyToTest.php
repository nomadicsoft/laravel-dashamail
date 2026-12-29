<?php

namespace NomadicSoft\LaravelDashaMail\Tests;

use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use NomadicSoft\LaravelDashaMail\DashaMailTransport;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Mime\Email;

class ReplyToTest extends TestCase
{
    public function test_reply_to_is_encoded_in_headers_with_and_without_attachments(): void
    {
        $previous = Http::getFacadeRoot();
        Http::swap(new Factory());
        try {
            Http::fake(['*' => Http::response(['response' => ['msg' => ['type' => 'success']]])]);
            $transport = new DashaMailTransport('test');
            $email = (new Email())->from('info@example.com')->to('support@example.com')
                ->subject('Bug report')->text('Test')->replyTo('reporter@example.com');
            $transport->send($email);
            $transport->send($email->attach('context', 'support-only.txt', 'text/plain'));

            Http::assertSentCount(2);
            Http::assertSent(fn (Request $r) => $r->isJson()
                && $r['headers'] === '{"Reply-To":"reporter@example.com"}');
            Http::assertSent(fn (Request $r) => $r->isMultipart()
                && str_contains($r->body(), 'name="headers"')
                && str_contains($r->body(), '{"Reply-To":"reporter@example.com"}'));
        } finally {
            Http::swap($previous);
        }
    }
}
