<?php

namespace NomadicSoft\LaravelDashaMail;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\MessageConverter;

class DashaMailTransport extends AbstractTransport
{
    protected const API_URL = 'https://api.dashamail.com/';

    public function __construct(protected string $apiKey)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $email = MessageConverter::toEmail($message->getOriginalMessage());

        $from = $email->getFrom()[0];

        $payload = [
            'method'     => 'transactional.send',
            'api_key'    => $this->apiKey,
            'to'         => $this->formatAddresses($email->getTo()),
            'from_email' => $from->getAddress(),
            'subject'    => $email->getSubject(),
        ];

        if ($from->getName()) {
            $payload['from_name'] = $from->getName();
        }

        if ($email->getHtmlBody()) {
            $payload['message'] = $email->getHtmlBody();
        }

        if ($email->getTextBody()) {
            $payload['plain_text'] = $email->getTextBody();
        }

        if (!isset($payload['message']) && !isset($payload['plain_text'])) {
            throw new TransportException('DashaMail transport requires at least one of HTML or plain-text body.');
        }

        $replyTo = $email->getReplyTo();
        if (!empty($replyTo)) {
            $payload['headers'] = json_encode(['Reply-To' => $replyTo[0]->getAddress()], JSON_THROW_ON_ERROR);
        }

        $cc = $email->getCc();
        if (!empty($cc)) {
            $payload['cc'] = $this->formatAddresses($cc);
        }

        $bcc = $email->getBcc();
        if (!empty($bcc)) {
            $payload['bcc'] = $this->formatAddresses($bcc);
        }

        $attachments = $email->getAttachments();

        if (!empty($attachments)) {
            $request = Http::asMultipart();
            foreach (array_values($attachments) as $index => $part) {
                $request = $request->attach(
                    "attachments[{$index}]",
                    $part->getBody(),
                    $part->getPreparedHeaders()->getHeaderParameter('Content-Disposition', 'filename') ?? "attachment_{$index}"
                );
            }
            $response = $request->post(self::API_URL, $payload);
        } else {
            $response = Http::post(self::API_URL, $payload);
        }

        if (!$response->successful()) {
            throw new TransportException(
                "DashaMail HTTP error: {$response->status()} — {$response->body()}"
            );
        }

        $result = $response->json();

        $msg = $result['response']['msg'] ?? null;

        if (!$msg) {
            throw new TransportException('DashaMail returned an unexpected response: ' . $response->body());
        }

        if (($msg['type'] ?? '') === 'error') {
            throw new TransportException(
                "DashaMail API error [{$msg['err_code']}]: {$msg['text']}"
            );
        }

        if (isset($result['response']['data']['transaction_id'])) {
            $message->setMessageId($result['response']['data']['transaction_id']);
        }
    }

    public function __toString(): string
    {
        return 'dashamail';
    }

    /**
     * @param \Symfony\Component\Mime\Address[] $addresses
     */
    protected function formatAddresses(array $addresses): string
    {
        return implode(',', array_map(fn($addr) => $addr->getAddress(), $addresses));
    }
}
