<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Unit;

use Newsman\Sdk\Operations;
use Newsman\Sdk\Tests\TestCase;

final class OperationRiskTest extends TestCase
{
    public function testEveryOperationHasAnEffect(): void
    {
        $this->assertSame(218, array_sum($this->counts()));
    }

    /**
     * @dataProvider effectCounts
     */
    public function testTheNumberOfOperationsWithAnEffect(string $effect, int $expected): void
    {
        $this->assertSame($expected, $this->counts()[$effect] ?? 0);
    }

    /**
     * @return array<string, array{0: string, 1: int}>
     */
    public static function effectCounts(): array
    {
        return [
            'read' => ['read', 96],
            'send' => ['send', 26],
            'delete' => ['delete', 33],
            'write' => ['write', 63],
        ];
    }

    /**
     * @dataProvider knownOperations
     */
    public function testTheEffectOfAKnownOperation(string $operation, string $effect): void
    {
        $this->assertSame($effect, Operations::risk($operation));
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function knownOperations(): array
    {
        return [
            ['list.all', 'read'],
            ['draft.getParseDraftHTMLHandlebars', 'read'],
            ['subscriber.saveSubscribe', 'write'],
            ['import.schedulejsonl', 'write'],
            ['subscriber.initSubscribe', 'send'],
            ['newsletter.confirm', 'send'],
            ['sms.sendone', 'send'],
            ['subscriber.saveUnsubscribe', 'delete'],
            ['segment.massUnsubscribe', 'delete'],
            ['webhook.setListWebhook', 'delete'],
            ['nope.nope', 'unknown'],
        ];
    }

    /**
     * @return array<string, int>
     */
    private function counts(): array
    {
        return array_count_values(array_map([Operations::class, 'risk'], Operations::ids()));
    }

    public function testEveryNoteBelongsToAKnownOperationAndIsText(): void
    {
        /** @var array<string, array<int, string>> $notes */
        $notes = require dirname(__DIR__, 2) . '/resources/operation-notes.php';

        self::assertNotEmpty($notes);
        foreach ($notes as $operation => $list) {
            self::assertTrue(Operations::has($operation), $operation . ' is not an operation');
            self::assertNotEmpty($list);
            self::assertSame($list, Operations::notes($operation));
            foreach ($list as $note) {
                self::assertIsString($note);
                self::assertNotSame('', trim($note));
            }
        }
        self::assertSame([], Operations::notes('list.all'));
        self::assertSame([], Operations::notes('no.such'));
    }
}
