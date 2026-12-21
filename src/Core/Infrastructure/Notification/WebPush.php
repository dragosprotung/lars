<?php

declare(strict_types=1);

namespace Lares\Core\Infrastructure\Notification;

use Lares\Core\Model\Device\Subscription;
use Lares\Core\Notification\Notice;
use Lares\Core\Notification\Outcome;
use Lares\Core\Notification\Sender;
use Minishlink\WebPush\MessageSentReport;
use Minishlink\WebPush\Subscription as BrowserSubscription;
use Minishlink\WebPush\WebPush as Library;
use Override;
use Psl\Json;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpClient\Psr18Client;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Throwable;

/**
 * Web Push: the message is encrypted for the one browser it goes to and signed with Lares's own key pair,
 * then posted to the address the browser's maker gave it. The push service sees who sends, and nothing of what.
 */
final readonly class WebPush implements Sender
{
    // How long a push service keeps a notice for a device that is off or out of reach: a reminder is still worth a day later.
    private const int KEPT_FOR_SECONDS = 86_400;

    private const int PATIENCE_SECONDS = 10;

    /**
     * @param string $contact Whom the push service may turn to about what Lares sends: a `mailto:` or a web address.
     */
    public function __construct(
        private HttpClientInterface $http,
        private LoggerInterface $logger,
        #[Autowire('%core.push.public_key%')]
        private string $publicKey,
        #[\SensitiveParameter]
        #[Autowire('%core.push.private_key%')]
        private string $privateKey,
        #[Autowire('%core.push.contact%')]
        private string $contact,
    ) {}

    #[Override]
    public function key(): ?string
    {
        return $this->publicKey === '' || $this->privateKey === '' || $this->contact === '' ? null : $this->publicKey;
    }

    #[Override]
    public function send(Subscription $to, Notice $notice): Outcome
    {
        if ($this->key() === null) {
            return Outcome::NotSetUp;
        }

        try {
            $client = new Psr18Client($this->http->withOptions(['timeout' => self::PATIENCE_SECONDS]));
            $library = new Library(
                ['VAPID' => [
                    'subject' => $this->contact,
                    'publicKey' => $this->publicKey,
                    'privateKey' => $this->privateKey,
                ]],
                ['TTL' => self::KEPT_FOR_SECONDS],
                $client,
                $client,
                $client,
            );

            $report = $library->sendOneNotification(
                new BrowserSubscription($to->endpoint, $to->key, $to->auth, 'aes128gcm'),
                Json\encode([
                    'title' => $notice->title,
                    'text' => $notice->text,
                    'address' => $notice->address,
                    'tag' => $notice->tag,
                ]),
            );
        } catch (Throwable $failure) {
            $this->logger->warning('A notice could not be sent: {reason}', ['reason' => $failure->getMessage()]);

            return Outcome::Failed;
        }

        return $this->outcome($report);
    }

    private function outcome(MessageSentReport $report): Outcome
    {
        if ($report->isSuccess()) {
            return Outcome::Sent;
        }

        if ($report->isSubscriptionExpired()) {
            return Outcome::Gone;
        }

        $this->logger->warning('A push service refused a notice: {reason}', ['reason' => $report->getReason()]);

        return Outcome::Failed;
    }
}
