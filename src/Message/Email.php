<?php

declare(strict_types=1);

namespace Newsman\Sdk\Message;

use Newsman\Sdk\Exception\InvalidArgumentException;

/**
 * A transactional email, built step by step and sent with TransactionalMailer.
 *
 *     $email = Email::create()
 *         ->from('shop@example.org', 'My Shop')
 *         ->to('john@example.org', 'John', ['order' => '1042'])
 *         ->subject('Your order {{order}}')
 *         ->html('<p>Thank you for order {{order}}.</p>')
 *         ->templateEngine('handlebars');
 *
 * The body is either given here (html(), text()) or taken from a template stored in NewsMAN
 * (template(), htmlTemplate(), textTemplate()).
 */
final class Email
{
    /** The most people in Cc that NewsMAN takes. */
    public const MAX_CC = 50;

    private string $fromEmail = '';

    private string $fromName = '';

    private string $subject = '';

    private ?string $html = null;

    private ?string $text = null;

    private ?string $templateId = null;

    private ?string $htmlTemplateId = null;

    private ?string $textTemplateId = null;

    private ?string $templateEngine = null;

    /** @var array<string, string> */
    private array $headers = [];

    /** @var array<int, array{email: string, name: string, params?: array<string, mixed>}> */
    private array $recipients = [];

    /** @var array<string, mixed> */
    private array $params = [];

    /** @var array<int, string> */
    private array $bcc = [];

    /** @var array<string, array{email: string, name: string}> */
    private array $cc = [];

    private string $replyToEmail = '';

    private string $replyToName = '';

    /** @var array<int, array{name: string, content_type: string, content: string}> */
    private array $attachments = [];

    /** @var array<int, array{name: string, cid: string, content_type: string, content: string}> */
    private array $images = [];

    public static function create(): self
    {
        return new self();
    }

    public function from(string $email, string $name = ''): self
    {
        $this->fromEmail = self::address($email);
        $this->fromName = self::line($name, 'The sender name');

        return $this;
    }

    /**
     * Adds a recipient. Each recipient gets their own copy of the message.
     *
     * @param array<string, mixed> $params Values for this recipient only, for the placeholders of the message
     */
    public function to(string $email, string $name = '', array $params = []): self
    {
        $recipient = ['email' => self::address($email), 'name' => self::line($name, 'The recipient name')];
        if ([] !== $params) {
            $recipient['params'] = $params;
        }
        $this->recipients[] = $recipient;

        return $this;
    }

    public function subject(string $subject): self
    {
        $this->subject = self::line($subject, 'The subject');

        return $this;
    }

    public function html(string $html): self
    {
        $this->html = $html;

        return $this;
    }

    public function text(string $text): self
    {
        $this->text = $text;

        return $this;
    }

    /**
     * Uses a template stored in the NewsMAN account for the body.
     */
    public function template(string $templateId): self
    {
        $this->templateId = $templateId;

        return $this;
    }

    public function htmlTemplate(string $templateId): self
    {
        $this->htmlTemplateId = $templateId;

        return $this;
    }

    public function textTemplate(string $templateId): self
    {
        $this->textTemplateId = $templateId;

        return $this;
    }

    /**
     * Names the engine that fills the placeholders of the message, for example "handlebars".
     */
    public function templateEngine(string $engine): self
    {
        $this->templateEngine = $engine;

        return $this;
    }

    /**
     * Sets the values shared by all recipients, for the placeholders of the message.
     *
     * @param array<string, mixed> $params
     */
    public function params(array $params): self
    {
        $this->params = $params;

        return $this;
    }

    public function header(string $name, string $value): self
    {
        if (1 !== preg_match('/^[A-Za-z0-9!#$%&\'*+.^_`|~-]+$/D', $name)) {
            throw new InvalidArgumentException('The header name is not valid.');
        }
        $this->headers[$name] = self::line($value, 'The header value');

        return $this;
    }

    /**
     * Sets the address that replies go to (the Reply-To header).
     */
    public function replyTo(string $email, string $name = ''): self
    {
        $this->replyToEmail = self::address($email);
        $this->replyToName = self::line($name, 'The reply-to name');

        return $this;
    }

    /**
     * Adds a person in Cc. At most 50.
     *
     * NewsMAN sends a copy to each recipient added with to(), and every copy shows the people in
     * Cc in its Cc header and goes to them too: with one recipient the person in Cc gets one
     * copy, with two recipients two copies. toAndCc() avoids the second case.
     */
    public function cc(string $email, string $name = ''): self
    {
        $email = self::address($email);
        if (!isset($this->cc[strtolower($email)]) && count($this->cc) >= self::MAX_CC) {
            throw new InvalidArgumentException(sprintf('An email may have at most %d people in Cc.', self::MAX_CC));
        }
        $this->cc[strtolower($email)] = ['email' => $email, 'name' => self::line($name, 'The Cc name')];

        return $this;
    }

    /**
     * Adds the recipients and the people in Cc of a message written for an ordinary mail
     * server, the way NewsMAN can deliver it: with one recipient the people in Cc are a real Cc;
     * with several recipients (or none) they are recipients too, each with a copy of their own,
     * so that nobody gets the message twice.
     *
     * @param array<int, array{0: string, 1?: string}> $to The recipients, each [address, name]
     * @param array<int, array{0: string, 1?: string}> $cc The people in Cc, each [address, name]
     */
    public function toAndCc(array $to, array $cc = []): self
    {
        foreach ($to as $person) {
            $this->to($person[0], $person[1] ?? '');
        }
        foreach ($cc as $person) {
            1 === count($to) ? $this->cc($person[0], $person[1] ?? '') : $this->to($person[0], $person[1] ?? '');
        }

        return $this;
    }

    /**
     * Adds addresses that get a hidden copy of every message.
     */
    public function bcc(string ...$emails): self
    {
        foreach ($emails as $email) {
            $this->bcc[] = self::address($email);
        }

        return $this;
    }

    /**
     * Attaches a file given by its content.
     *
     * @param string $name    The file name the recipient sees
     * @param string $content The raw bytes of the file
     */
    public function attach(string $name, string $content, string $contentType = 'application/octet-stream'): self
    {
        $this->attachments[] = self::file($name, $content, $contentType);

        return $this;
    }

    /**
     * Attaches a file from disk.
     */
    public function attachFile(string $path, ?string $name = null, string $contentType = 'application/octet-stream'): self
    {
        $content = is_file($path) && is_readable($path) ? file_get_contents($path) : false;
        if (false === $content) {
            throw new InvalidArgumentException(sprintf('The file %s cannot be read.', $path));
        }

        return $this->attach($name ?? basename($path), $content, $contentType);
    }

    /**
     * Adds an image to show inside the HTML body, which refers to it as "cid:" and the id:
     *
     *     $email->embedImage('logo', $bytes, 'image/png')->html('<img src="cid:logo">');
     *
     * @param string      $contentId The id the HTML refers to: letters, digits, dot, dash, underscore
     * @param string      $content   The raw bytes of the image
     * @param string|null $name      The file name of the image; the id when not given
     */
    public function embedImage(string $contentId, string $content, string $contentType, ?string $name = null): self
    {
        if (1 !== preg_match('/^[A-Za-z0-9._-]+$/D', $contentId)) {
            throw new InvalidArgumentException('The content id of an image may hold letters, digits, dots, dashes and underscores only.');
        }
        $file = self::file($name ?? $contentId, $content, $contentType);
        $this->images[] = ['name' => $file['name'], 'cid' => $contentId, 'content_type' => $file['content_type'], 'content' => $file['content']];

        return $this;
    }

    /**
     * True when the body comes from a template stored in NewsMAN.
     */
    public function usesStoredTemplate(): bool
    {
        return null !== $this->templateId || null !== $this->htmlTemplateId || null !== $this->textTemplateId;
    }

    /**
     * The "message" parameter of transactional.messageSend / messageSendTemplate.
     *
     * @return array<string, mixed>
     *
     * @throws InvalidArgumentException When the sender, the subject or the body is missing
     */
    public function toMessage(): array
    {
        if ('' === $this->fromEmail) {
            throw new InvalidArgumentException('The email has no sender: call from().');
        }
        if ('' === $this->subject) {
            throw new InvalidArgumentException('The email has no subject: call subject().');
        }

        $message = [
            'from_name' => $this->fromName,
            'from_email' => $this->fromEmail,
            'subject' => $this->subject,
        ];

        if ($this->usesStoredTemplate()) {
            if (null !== $this->html || null !== $this->text) {
                throw new InvalidArgumentException('The email has both a stored template and a body: keep one.');
            }
            foreach (['template_id' => $this->templateId, 'html_template_id' => $this->htmlTemplateId, 'text_template_id' => $this->textTemplateId] as $key => $value) {
                if (null !== $value) {
                    $message[$key] = $value;
                }
            }
        } else {
            if (null === $this->html && null === $this->text) {
                throw new InvalidArgumentException('The email has no body: call html(), text() or template().');
            }
            if (null !== $this->html) {
                $message['html'] = $this->html;
            }
            if (null !== $this->text) {
                $message['text'] = $this->text;
            }
        }

        if (null !== $this->templateEngine) {
            $message['template_engine'] = $this->templateEngine;
        }
        if ([] !== $this->cc) {
            $message['cc'] = array_values($this->cc);
        }
        if ([] !== $this->bcc) {
            $message['bcc'] = array_values(array_unique($this->bcc));
        }
        if ('' !== $this->replyToEmail) {
            $message['replyto_email'] = $this->replyToEmail;
            if ('' !== $this->replyToName) {
                $message['replyto_name'] = $this->replyToName;
            }
        }
        if ([] !== $this->headers) {
            // NewsMAN takes the headers as a list of name and value, not as a map.
            $message['headers'] = [];
            foreach ($this->headers as $name => $value) {
                if ('' !== $this->replyToEmail && 'reply-to' === strtolower($name)) {
                    // replyTo() replaces a Reply-To header given by hand.
                    continue;
                }
                $message['headers'][] = ['name' => $name, 'value' => $value];
            }
            if ([] === $message['headers']) {
                unset($message['headers']);
            }
        }
        if ([] !== $this->images) {
            $message['images'] = $this->images;
        }
        if ([] !== $this->attachments) {
            $message['attachments'] = $this->attachments;
        }

        return $message;
    }

    /**
     * The "recipients" parameter.
     *
     * @return array<int, array{email: string, name: string, params?: array<string, mixed>}>
     *
     * @throws InvalidArgumentException When there is no recipient
     */
    public function toRecipients(): array
    {
        if ([] === $this->recipients) {
            throw new InvalidArgumentException('The email has no recipient: call to().');
        }

        return $this->recipients;
    }

    /**
     * The "params" parameter: the values shared by all recipients, or null when there are none.
     *
     * @return array<string, mixed>|null
     */
    public function toParams(): ?array
    {
        return [] === $this->params ? null : $this->params;
    }

    private static function address(string $email): string
    {
        $email = trim($email);
        if (1 !== preg_match('/^[^\s@<>,;"]+@[^\s@<>,;"]+\.[^\s@<>,;"]+$/Du', $email)) {
            throw new InvalidArgumentException('The email address is not valid.');
        }

        return $email;
    }

    private static function line(string $value, string $what): string
    {
        if (1 === preg_match('/[\r\n\x00]/', $value)) {
            throw new InvalidArgumentException($what . ' must be a single line.');
        }

        return $value;
    }

    /**
     * @return array{name: string, content_type: string, content: string}
     */
    private static function file(string $name, string $content, string $contentType): array
    {
        if ('' === trim($name)) {
            throw new InvalidArgumentException('The file needs a name.');
        }

        return [
            'name' => self::line($name, 'The file name'),
            'content_type' => self::line($contentType, 'The content type'),
            'content' => base64_encode($content),
        ];
    }
}
