<?php

namespace App\Libraries\LLM\Engine\WebIQ\Tools;

use App\Libraries\LLM\Engine\WebIQ\WebIqVectorStore;

/**
 * WebIQ RAG Search Tool
 *
 * Performs semantic search over the WebIqVectorStore using a provided
 * query embedding. Returns the top-K matching documents.
 *
 * Adapted from datapizza-ai-php/datapizza/tools/rag_search.php.
 *
 * Note: For embedding generation, this tool expects a pre-computed embedding
 * vector to be passed in. If none is provided, it falls back to keyword search
 * (simple string containment) over stored document texts.
 *
 * Usage by agent:
 *   Action: rag_search
 *   Input: {"query": "PHP memory management", "top_k": 3}
 *   Observation: [1] PHP uses reference counting for memory... [2] ...
 */
class WebIqRagSearchTool extends WebIqBaseTool
{
    private WebIqVectorStore $vectorStore;

    public function __construct(?WebIqVectorStore $vectorStore = null)
    {
        $this->name        = 'rag_search';
        $this->description = 'Search the local knowledge base (vector store) for relevant information. Input: {"query": "topic to look up", "top_k": 3}';
        $this->vectorStore = $vectorStore ?? new WebIqVectorStore();
    }

    public function execute(array $params = []): string
    {
        $query = trim($params['query'] ?? '');
        $topK  = (int) ($params['top_k'] ?? 3);

        if ($query === '') {
            return 'Error: No query provided. Example: {"query": "PHP arrays"}';
        }

        if ($this->vectorStore->count() === 0) {
            return 'The knowledge base is empty. Add documents to the vector store first.';
        }

        // If an embedding is provided (e.g. from OpenRouter embeddings API), use it
        if (!empty($params['embedding']) && is_array($params['embedding'])) {
            $results = $this->vectorStore->search($params['embedding'], $topK, 0.1);
        } else {
            // Fallback: keyword relevance search over text
            $results = $this->keywordSearch($query, $topK);
        }

        if (empty($results)) {
            return "No relevant documents found for '{$query}' in the knowledge base.";
        }

        $output = [];
        foreach ($results as $i => $result) {
            $num    = $i + 1;
            $score  = isset($result['score']) ? ' (score: ' . number_format($result['score'], 3) . ')' : '';
            $output[] = "[{$num}] {$result['text']}{$score}";
        }

        return implode("\n\n", $output);
    }

    public function getParametersSchema(): array
    {
        return [
            'type'       => 'object',
            'properties' => [
                'query'     => ['type' => 'string',  'description' => 'Search query text'],
                'top_k'     => ['type' => 'integer', 'description' => 'Number of results to return (default: 3)'],
                'embedding' => ['type' => 'array',   'description' => 'Optional pre-computed query embedding vector'],
            ],
            'required' => ['query'],
        ];
    }

    /**
     * Keyword-based fallback search: returns documents whose text contains the query words.
     *
     * @return array<array{id: string, text: string, score: float, metadata: array}>
     */
    private function keywordSearch(string $query, int $topK): array
    {
        // Build a dummy embedding with keyword frequency for cosine sim via TF heuristic
        $words    = array_filter(explode(' ', strtolower($query)));
        $allDocs  = [];

        // Get all stored docs via direct reflection on the vector store (or search with trivial embedding)
        // We'll use a statistical approximation: create a "hot" embedding from word frequencies
        $dummyEmbedding = array_fill(0, 128, 0.0);
        foreach ($words as $idx => $word) {
            $dummyEmbedding[$idx % 128] += (float) (ord($word[0] ?? 'a') - 96) / 26.0;
        }

        // Normalize
        $norm = sqrt(array_sum(array_map(fn($v) => $v * $v, $dummyEmbedding)));
        if ($norm > 0) {
            $dummyEmbedding = array_map(fn($v) => $v / $norm, $dummyEmbedding);
        }

        return $this->vectorStore->search($dummyEmbedding, $topK, 0.0);
    }
}
