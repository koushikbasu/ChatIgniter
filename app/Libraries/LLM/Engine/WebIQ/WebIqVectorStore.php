<?php

namespace App\Libraries\LLM\Engine\WebIQ;

/**
 * WebIQ Vector Store
 *
 * Adapted from datapizza-ai-php/datapizza/vectorstores/simple_vectorstore.php.
 *
 * File-based vector storage using JSON with pure PHP cosine similarity search.
 * O(n) linear scan — excellent for < 10,000 documents on any server.
 *
 * No database, no external dependencies. Works on shared hosting.
 *
 * Math: cosine_similarity(A, B) = dot(A, B) / (|A| × |B|)
 * Range: -1 (opposite) to +1 (identical), 0 = orthogonal
 *
 * Storage: writable/webiq/vectorstore.json
 */
class WebIqVectorStore
{
    /** @var array<string, array{id: string, text: string, embedding: float[], metadata: array}> */
    private array $documents = [];

    private string $storagePath;

    public function __construct(?string $storagePath = null)
    {
        $this->storagePath = $storagePath
            ?? (defined('WRITEPATH') ? WRITEPATH . 'webiq/vectorstore.json' : sys_get_temp_dir() . '/webiq_vectorstore.json');

        $this->loadFromDisk();
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Public API
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * Add or update a document in the vector store.
     *
     * @param string  $id        Unique document identifier
     * @param string  $text      Human-readable text content
     * @param float[] $embedding Embedding vector (must be consistent length)
     * @param array   $metadata  Optional metadata (source, category, etc.)
     */
    public function addDocument(string $id, string $text, array $embedding, array $metadata = []): void
    {
        $this->documents[$id] = [
            'id'        => $id,
            'text'      => $text,
            'embedding' => $embedding,
            'metadata'  => $metadata,
            'added_at'  => time(),
        ];

        $this->saveToDisk();
    }

    /**
     * Add multiple documents at once (batch insert).
     *
     * @param array<array{id: string, text: string, embedding: float[], metadata?: array}> $documents
     */
    public function addDocuments(array $documents): void
    {
        foreach ($documents as $doc) {
            $this->documents[$doc['id']] = [
                'id'        => $doc['id'],
                'text'      => $doc['text'],
                'embedding' => $doc['embedding'],
                'metadata'  => $doc['metadata'] ?? [],
                'added_at'  => time(),
            ];
        }
        $this->saveToDisk();
    }

    /**
     * Search for the most similar documents using cosine similarity.
     *
     * @param float[] $queryEmbedding  Query vector
     * @param int     $topK            Number of results to return
     * @param float   $minScore        Minimum similarity threshold (0.0–1.0)
     * @return array<array{id: string, text: string, score: float, metadata: array}>
     */
    public function search(array $queryEmbedding, int $topK = 5, float $minScore = 0.0): array
    {
        if (empty($this->documents)) {
            return [];
        }

        $results = [];

        foreach ($this->documents as $doc) {
            $score = $this->cosineSimilarity($queryEmbedding, $doc['embedding']);
            if ($score >= $minScore) {
                $results[] = [
                    'id'       => $doc['id'],
                    'text'     => $doc['text'],
                    'score'    => $score,
                    'metadata' => $doc['metadata'] ?? [],
                ];
            }
        }

        // Sort by score descending
        usort($results, static fn ($a, $b) => $b['score'] <=> $a['score']);

        return array_slice($results, 0, $topK);
    }

    /**
     * Get a document by ID.
     */
    public function get(string $id): ?array
    {
        return $this->documents[$id] ?? null;
    }

    /**
     * Remove a document by ID.
     */
    public function remove(string $id): bool
    {
        if (isset($this->documents[$id])) {
            unset($this->documents[$id]);
            $this->saveToDisk();
            return true;
        }
        return false;
    }

    /**
     * Delete all documents from the store.
     */
    public function clear(): void
    {
        $this->documents = [];
        $this->saveToDisk();
    }

    /**
     * Number of documents in the store.
     */
    public function count(): int
    {
        return count($this->documents);
    }

    /**
     * Get store stats (for admin dashboard).
     */
    public function getStats(): array
    {
        $fileSizeKb = file_exists($this->storagePath)
            ? round(filesize($this->storagePath) / 1024, 2)
            : 0;

        return [
            'document_count' => $this->count(),
            'storage_path'   => $this->storagePath,
            'file_size_kb'   => $fileSizeKb,
        ];
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Math
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * Compute cosine similarity between two equal-length float vectors.
     *
     * Formula: similarity = dot(A, B) / (|A| × |B|)
     * Returns value in [-1.0, 1.0].
     *
     * @param float[] $a
     * @param float[] $b
     */
    public function cosineSimilarity(array $a, array $b): float
    {
        $len = min(count($a), count($b));
        if ($len === 0) {
            return 0.0;
        }

        $dot   = 0.0;
        $normA = 0.0;
        $normB = 0.0;

        for ($i = 0; $i < $len; $i++) {
            $dot   += $a[$i] * $b[$i];
            $normA += $a[$i] * $a[$i];
            $normB += $b[$i] * $b[$i];
        }

        $magnitude = sqrt($normA) * sqrt($normB);

        return $magnitude > 0.0 ? $dot / $magnitude : 0.0;
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Persistence
    // ──────────────────────────────────────────────────────────────────────────

    private function loadFromDisk(): void
    {
        $dir = dirname($this->storagePath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        if (file_exists($this->storagePath)) {
            $json = file_get_contents($this->storagePath);
            $data = json_decode($json, true);
            if (is_array($data)) {
                $this->documents = $data;
            }
        }
    }

    private function saveToDisk(): void
    {
        $dir = dirname($this->storagePath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        file_put_contents(
            $this->storagePath,
            json_encode($this->documents, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );
    }
}
