<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Unit;

use Newsman\Sdk\Exception as E;
use Newsman\Sdk\Message\Email;
use Newsman\Sdk\Tests\TestCase;

final class EmailTest extends TestCase
{
    /**
     * @return array<string, array{0: callable}>
     */
    public static function headerInjections(): array
    {
        return [
            'line break in the subject' => [static function (): void {
                Email::create()->subject("a\r\nBcc: x@y.ro");
            }],
            'line break in the sender name' => [static function (): void {
                Email::create()->from('s@x.ro', "N\nX");
            }],
            'line break in a header name' => [static function (): void {
                Email::create()->header("X-A\n", 'v');
            }],
            'recipient that is not an address' => [static function (): void {
                Email::create()->to('not an email');
            }],
            'two addresses split by a line break' => [static function (): void {
                Email::create()->to("a@x.ro\nb@y.ro");
            }],
        ];
    }

    /**
     * @dataProvider headerInjections
     */
    public function testHeaderInjectionIsRefused(callable $build): void
    {
        $error = $this->thrownBy($build);

        self::assertInstanceOf(E\InvalidArgumentException::class, $error);
    }

    /**
     * The shapes below are the ones the real API accepts; it refuses the others by name
     * ("attachments entries must have name, content and content_type", "images entries must
     * have name, cid, content and content_type", "headers must be type list").
     */
    public function testAttachmentsImagesHeadersAndHiddenCopiesHaveTheShapeTheApiAccepts(): void
    {
        $message = Email::create()
            ->from('shop@x.ro')
            ->to('john@x.ro')
            ->subject('S')
            ->html('<img src="cid:logo">')
            ->header('X-Tag', 'orders')
            ->bcc('archive@x.ro', 'boss@x.ro')
            ->bcc('archive@x.ro')
            ->attach('a.txt', 'hello', 'text/plain')
            ->embedImage('logo', 'PNG', 'image/png')
            ->embedImage('photo.1', 'JPG', 'image/jpeg', 'holiday.jpg')
            ->toMessage();

        self::assertSame([['name' => 'X-Tag', 'value' => 'orders']], $message['headers']);
        self::assertSame(['archive@x.ro', 'boss@x.ro'], $message['bcc']);
        self::assertSame([['name' => 'a.txt', 'content_type' => 'text/plain', 'content' => 'aGVsbG8=']], $message['attachments']);
        self::assertSame([
            ['name' => 'logo', 'cid' => 'logo', 'content_type' => 'image/png', 'content' => 'UE5H'],
            ['name' => 'holiday.jpg', 'cid' => 'photo.1', 'content_type' => 'image/jpeg', 'content' => 'SlBH'],
        ], $message['images']);
    }

    public function testAnEmailWithoutExtrasCarriesNoneOfTheirKeys(): void
    {
        $message = Email::create()->from('shop@x.ro')->to('john@x.ro')->subject('S')->text('T')->toMessage();

        self::assertSame(['from_name', 'from_email', 'subject', 'text'], array_keys($message));
    }

    public function testAnImageIdThatCouldNotBeReferredToIsRefused(): void
    {
        foreach (['', 'my logo', 'a<b', "x\ny"] as $contentId) {
            self::assertInstanceOf(E\InvalidArgumentException::class, $this->thrownBy(static function () use ($contentId): void {
                Email::create()->embedImage($contentId, 'PNG', 'image/png');
            }), 'content id ' . json_encode($contentId));
        }
    }

    public function testAHiddenCopyAddressThatIsNotAnAddressIsRefused(): void
    {
        self::assertInstanceOf(E\InvalidArgumentException::class, $this->thrownBy(static function (): void {
            Email::create()->bcc('archive@x.ro', 'not an address');
        }));
    }
}
