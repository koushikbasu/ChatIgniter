<?php

namespace Tests\Libraries\LLM\Engine\WebIQ;

use App\Libraries\LLM\Engine\WebIQ\WebIqVectorStore;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @covers \App\Libraries\LLM\Engine\WebIQ\WebIqVectorStore
 */
class WebIqVectorStoreTest extends CIUnitTestCase
{
    private string $tmpPath;
    private WebIqVectorStore $store;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmpPath = sys_get_temp_dir() . '/webiq_test_' . uniqid() . '.json';
        $this->store   = new WebIqVectorStore($this->tmpPath);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        if (file_exists($this->tmpPath)) {
            unlink($this->tmpPath);
        }
    }

    public function testEmptyStoreCount(): void
    {
        $this->assertSame(0, $this->store->count());
    }

    public function testAddDocument(): void
    {
        $this->store->addDocument('doc1', 'Hello world', [1.0, 0.0, 0.0]);
        $this->assertSame(1, $this->store->count());
    }

    public function testGetDocument(): void
    {
        $this->store->addDocument('doc1', 'PHP is great', [0.5, 0.5, 0.0], ['source' => 'test']);
        $doc = $this->store->get('doc1');
        $this->assertNotNull($doc);
        $this->assertSame('PHP is great', $doc['text']);
        $this->assertSame('test', $doc['metadata']['source']);
    }

    public function testGetNonExistentDocumentReturnsNull(): void
    {
        $this->assertNull($this->store->get('nonexistent'));
    }

    public function testSearchReturnsMostSimilar(): void
    {
        $this->store->addDocument('doc1', 'AI is the future',  [1.0, 0.0, 0.0]);
        $this->store->addDocument('doc2', 'PHP is a language', [0.0, 1.0, 0.0]);
        $this->store->addDocument('doc3', 'Machine learning',  [0.9, 0.1, 0.0]);

        $results = $this->store->search([1.0, 0.0, 0.0], 2);

        $this->assertCount(2, $results);
        $this->assertSame('doc1', $results[0]['id']); // Most similar to query [1,0,0]
    }

    public function testSearchEmptyStoreReturnsEmpty(): void
    {
        $results = $this->store->search([1.0, 0.0, 0.0], 5);
        $this->assertSame([], $results);
    }

    public function testRemoveDocument(): void
    {
        $this->store->addDocument('doc1', 'Test', [1.0, 0.0]);
        $this->assertTrue($this->store->remove('doc1'));
        $this->assertSame(0, $this->store->count());
    }

    public function testRemoveNonExistentReturnsFalse(): void
    {
        $this->assertFalse($this->store->remove('ghost'));
    }

    public function testClearStore(): void
    {
        $this->store->addDocument('doc1', 'Test 1', [1.0, 0.0]);
        $this->store->addDocument('doc2', 'Test 2', [0.0, 1.0]);
        $this->store->clear();
        $this->assertSame(0, $this->store->count());
    }

    public function testPersistsToDisk(): void
    {
        $this->store->addDocument('persist1', 'Stored text', [0.5, 0.5, 0.0]);

        // Load fresh instance from same file
        $store2 = new WebIqVectorStore($this->tmpPath);
        $this->assertSame(1, $store2->count());
        $this->assertNotNull($store2->get('persist1'));
    }

    public function testCosineSimilarityIdenticalVectors(): void
    {
        $a = [1.0, 2.0, 3.0];
        $similarity = $this->store->cosineSimilarity($a, $a);
        $this->assertEqualsWithDelta(1.0, $similarity, 0.001);
    }

    public function testCosineSimilarityOrthogonalVectors(): void
    {
        $similarity = $this->store->cosineSimilarity([1.0, 0.0], [0.0, 1.0]);
        $this->assertEqualsWithDelta(0.0, $similarity, 0.001);
    }

    public function testCosineSimilarityOppositeVectors(): void
    {
        $similarity = $this->store->cosineSimilarity([1.0, 0.0], [-1.0, 0.0]);
        $this->assertEqualsWithDelta(-1.0, $similarity, 0.001);
    }

    public function testGetStats(): void
    {
        $this->store->addDocument('doc1', 'Test', [1.0, 0.0]);
        $stats = $this->store->getStats();
        $this->assertSame(1, $stats['document_count']);
        $this->assertArrayHasKey('file_size_kb', $stats);
    }

    public function testBatchAddDocuments(): void
    {
        $docs = [
            ['id' => 'd1', 'text' => 'First',  'embedding' => [1.0, 0.0]],
            ['id' => 'd2', 'text' => 'Second', 'embedding' => [0.0, 1.0]],
            ['id' => 'd3', 'text' => 'Third',  'embedding' => [0.5, 0.5]],
        ];
        $this->store->addDocuments($docs);
        $this->assertSame(3, $this->store->count());
    }
}
