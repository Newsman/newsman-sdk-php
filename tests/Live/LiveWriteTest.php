<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Live;

use Newsman\Sdk\Helper\SubscriberImporter;
use Newsman\Sdk\Model;

/**
 * Writes to the test list (NEWSMAN_TEST_LIST_ID), test addresses only.
 */
final class LiveWriteTest extends LiveTestCase
{
    /** @var int */
    private $listId;

    /** @var string */
    private $email;

    protected function setUp(): void
    {
        parent::setUp();
        $this->listId = $this->testListId();
        $this->email = $this->testEmail();
    }

    public function testValuesThatLookLikeNumbersSurviveASaveAndAReadBack(): void
    {
        $id = $this->saveSubscriber();

        $subscriber = $this->live->subscriber()->getByEmail($this->listId, $this->email);

        $this->assertSame('12.50', $subscriber['firstname']);
        $this->assertSame('1e3', $subscriber['lastname']);
        $this->assertSame((string) $id, (string) $subscriber['subscriber_id']);
    }

    public function testUpdateKeepsValuesThatLookLikeOtherTypes(): void
    {
        $id = $this->saveSubscriber();

        $updated = $this->live->subscriber()->update($id, $this->email, 'true', '"quoted"');
        $subscriber = $this->live->subscriber()->get($id);

        $this->assertTrue($updated);
        $this->assertSame('true', $subscriber['firstname']);
        $this->assertSame('"quoted"', $subscriber['lastname']);
    }

    public function testAGetRequestCanCarryAJsonArray(): void
    {
        $this->saveSubscriber();

        $batch = $this->live->subscriber()->getSubscribersBatch($this->listId, [$this->email]);

        $this->assertIsArray($batch);
        $this->assertCount(1, $batch);
        $this->assertSame($this->email, $batch[0]['email']);
    }

    public function testTheSubscriberModelIsBuiltFromTheApiAnswer(): void
    {
        $id = $this->saveSubscriber();
        $this->assertTrue($this->live->subscriber()->update($id, $this->email, 'Sdk', 'Test'));

        $model = Model\Subscriber::fromArray($this->live->subscriber()->getByEmail($this->listId, $this->email));

        $this->assertSame($this->email, $model->getEmail());
        $this->assertTrue($model->isSubscribed());
        $this->assertSame((string) $id, $model->getId());
        $this->assertSame((string) $this->listId, $model->getListId());
        $this->assertSame('yes', $model->getProp('sdk_check'));
    }

    /**
     * @return array{0: string}
     */
    public function testAnImportOfTwoSubscribersFinishes(): array
    {
        $importer = new SubscriberImporter($this->live);
        $stamp = date('YmdHis');

        $importIds = $importer->import($this->listId, [
            ['email' => 'sdk-import-1@newsman.dev', 'firstname' => 'Sdk', 'lastname' => 'Import 1', 'sdk_run' => $stamp],
            ['email' => 'sdk-import-2@newsman.dev', 'firstname' => 'Sdk', 'sdk_run' => $stamp],
        ]);
        $statuses = $importer->waitUntilDone($importIds, 120, 4);

        $this->assertCount(1, $importIds);
        $this->assertTrue(SubscriberImporter::allFinished($statuses), 'The import did not finish: ' . json_encode($statuses));

        return [$stamp];
    }

    /**
     * @depends testAnImportOfTwoSubscribersFinishes
     *
     * @param array{0: string} $run
     */
    public function testImportedSubscribersCarryTheirValuesAndProperties(array $run): void
    {
        $imported = $this->live->subscriber()->getByEmail($this->listId, 'sdk-import-1@newsman.dev');

        $this->assertSame($run[0], $imported['props']['sdk_run'] ?? null);
        $this->assertSame('Import 1', $imported['lastname']);
    }

    private function saveSubscriber(): int
    {
        return $this->live->subscriber()->saveSubscribe($this->listId, $this->email, '12.50', '1e3', '203.0.113.10', ['sdk_check' => 'yes']);
    }

    /**
     * Writes to the SMTP account, not to the list: one test template, removed again. No message
     * is sent.
     */
    public function testAStoredTemplateIsSavedReadRenderedAndDeleted(): void
    {
        $account = ['account_id' => $this->smtpAccountId()];
        $templates = $this->live->transactional();
        $id = 'sdk_live_test_html';

        try {
            $this->assertTrue($templates->templateSave($this->listId, $id, 'html', '<p>Hello {{name}}</p>', $account));

            $all = $templates->templateAll($this->listId, $account);
            $this->assertSame(['content' => '<p>Hello {{name}}</p>', 'type' => 'html'], array_intersect_key($all[$id] ?? [], ['content' => 1, 'type' => 1]));
            $this->assertSame('<p>Hello {{name}}</p>', $templates->templateGet($this->listId, $id, $account)['content']);

            $rendered = $templates->templateRender($this->listId, $id, 'handlebars', ['name' => 'Ana & <b>'], $account);
            $this->assertSame('<p>Hello Ana &amp; &lt;b&gt;</p>', $rendered['content']);
        } finally {
            $this->assertTrue($templates->templateDelete($this->listId, $id, $account));
        }

        $this->assertArrayNotHasKey($id, (array) $templates->templateAll($this->listId, $account));
    }
}
