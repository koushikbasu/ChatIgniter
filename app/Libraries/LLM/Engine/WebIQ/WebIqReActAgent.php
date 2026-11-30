<?php

namespace App\Libraries\LLM\Engine\WebIQ;

use App\Libraries\LLM\Engine\WebIQ\Tools\WebIqBaseTool;

/**
 * WebIQ ReAct Agent
 *
 * Implements the ReAct (Reasoning + Acting) pattern for the WebIQ engine.
 * Adapted from datapizza-ai-php/datapizza/agents/react_agent.php.
 *
 * ReAct loop:
 *   1. User query → LLM thinks (Thought)
 *   2. LLM picks a tool (Action + Input)
 *   3. We run the tool → Observation
 *   4. Repeat until LLM produces "Final Answer:"
 *   5. Return final answer to WebIqProvider
 *
 * Max iterations: 5 (prevents infinite loops)
 * Temperature: 0.0 (precise reasoning, not creative generation)
 *
 * Falls back gracefully if no API key is configured.
 */
class WebIqReActAgent
{
    private const MAX_ITERATIONS = 5;

    /** @var array<string, WebIqBaseTool> */
    private array $tools = [];

    private string $llmUrl;
    private string $llmModel;
    private string $apiKey;
    private bool   $debug;

    /**
     * @param string              $llmUrl   OpenRouter / OpenAI compatible endpoint
     * @param string              $model    Model identifier
     * @param string              $apiKey   API key for the LLM
     * @param WebIqBaseTool[]     $tools    Tool instances to register
     * @param bool                $debug    Log reasoning steps (uses CodeIgniter log_message)
     */
    public function __construct(
        string $llmUrl   = 'https://openrouter.ai/api/v1/chat/completions',
        string $model    = 'openrouter/auto',
        string $apiKey   = '',
        array  $tools    = [],
        bool   $debug    = false
    ) {
        $this->llmUrl  = $llmUrl;
        $this->llmModel = $model;
        $this->apiKey  = $apiKey;
        $this->debug   = $debug;

        foreach ($tools as $tool) {
            $this->registerTool($tool);
        }
    }

    public function registerTool(WebIqBaseTool $tool): void
    {
        $this->tools[$tool->getName()] = $tool;
    }

    /**
     * Run the ReAct reasoning loop for a user query.
     *
     * @param string $query            The user's question
     * @param array  $conversationHistory  Previous [{role, content}] messages for context
     * @return string Final answer after reasoning
     */
    public function run(string $query, array $conversationHistory = []): string
    {
        $this->log("Starting ReAct agent for query: {$query}");

        $systemPrompt = $this->buildSystemPrompt();
        $messages     = array_merge(
            [['role' => 'system', 'content' => $systemPrompt]],
            $conversationHistory,
            [['role' => 'user', 'content' => $query]]
        );

        for ($iteration = 0; $iteration < self::MAX_ITERATIONS; $iteration++) {
            $this->log("Iteration " . ($iteration + 1) . "/" . self::MAX_ITERATIONS);

            $response = $this->callLLM($messages);
            if ($response === null) {
                return "I couldn't connect to the AI service. Please check your API key in Admin Settings.";
            }

            $this->log("LLM Response:\n{$response}");
            $messages[] = ['role' => 'assistant', 'content' => $response];

            // Check for Final Answer
            if ($this->hasFinalAnswer($response)) {
                $answer = $this->extractFinalAnswer($response);
                $this->log("Final Answer: {$answer}");
                return $answer;
            }

            // Parse Action / Input
            $actionData = $this->parseAction($response);
            if ($actionData === null) {
                $this->log("Could not parse action — asking LLM to correct format");
                $messages[] = [
                    'role'    => 'user',
                    'content' => 'Please follow the required format: Thought: ... / Action: tool_name / Input: {"key": "value"} — or give Final Answer: ...',
                ];
                continue;
            }

            // Execute tool
            $toolName    = $actionData['tool'];
            $toolParams  = $actionData['params'];
            $observation = $this->executeTool($toolName, $toolParams);
            $this->log("Tool: {$toolName}, Observation: {$observation}");

            $messages[] = ['role' => 'user', 'content' => "Observation: {$observation}"];
        }

        return "I couldn't arrive at a complete answer after " . self::MAX_ITERATIONS . " reasoning steps. Please try rephrasing your question.";
    }

    // ──────────────────────────────────────────────────────────────────────────
    // System prompt
    // ──────────────────────────────────────────────────────────────────────────

    private function buildSystemPrompt(): string
    {
        $toolsList = '';
        foreach ($this->tools as $tool) {
            $toolsList .= $tool->toPromptString() . "\n";
        }

        if (empty($toolsList)) {
            $toolsList = '(No tools registered)';
        }

        return <<<PROMPT
You are ChatIgniter's WebIQ AI assistant. You reason step-by-step and use tools when needed.

Available tools:
{$toolsList}

To answer, follow EXACTLY this format:

Thought: [your reasoning about what to do next]
Action: [tool_name from the list above]
Input: {"key": "value"}

After seeing the Observation, you can do another Thought/Action/Input OR provide:
Final Answer: [your complete response to the user]

Rules:
1. Always start with Thought
2. Use only one tool per step
3. Wait for Observation before continuing
4. When you have enough information, write Final Answer

Example:
User: How many days until New Year 2027?

Thought: I need today's date and then calculate the diff to 2027-01-01.
Action: datetime
Input: {"action": "now"}

Observation: Wednesday, 05 August 2026, 15:00:00 UTC

Thought: Now I can calculate the difference.
Action: datetime
Input: {"action": "diff", "date1": "2026-08-05", "date2": "2027-01-01"}

Observation: 149 days

Final Answer: There are 149 days until New Year 2027!
PROMPT;
    }

    // ──────────────────────────────────────────────────────────────────────────
    // LLM Call
    // ──────────────────────────────────────────────────────────────────────────

    private function callLLM(array $messages): ?string
    {
        if (empty($this->apiKey)) {
            return null;
        }

        $payload = [
            'model'       => $this->llmModel,
            'messages'    => $messages,
            'temperature' => 0.0,   // Precise reasoning — not creative
            'max_tokens'  => 512,
        ];

        $headers  = [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->apiKey,
        ];

        $result = WebIqClient::request($this->llmUrl, $payload, $headers, 45);

        if ($result['success'] && !empty($result['data']['choices'][0]['message']['content'])) {
            return trim($result['data']['choices'][0]['message']['content']);
        }

        log_message('warning', '[WebIqReActAgent] LLM call failed: ' . ($result['error'] ?? 'unknown'));
        return null;
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Response parsing
    // ──────────────────────────────────────────────────────────────────────────

    private function hasFinalAnswer(string $response): bool
    {
        return (bool) preg_match('/Final\s+Answer\s*:/i', $response);
    }

    private function extractFinalAnswer(string $response): string
    {
        if (preg_match('/Final\s+Answer\s*:\s*(.+)/is', $response, $matches)) {
            return trim($matches[1]);
        }
        return trim($response);
    }

    private function parseAction(string $response): ?array
    {
        if (!preg_match('/Action\s*:\s*(\w+)/i', $response, $actionMatch)) {
            return null;
        }

        $toolName = strtolower(trim($actionMatch[1]));

        // Extract JSON input block
        if (preg_match('/Input\s*:\s*(\{.*?\})/s', $response, $inputMatch)) {
            $params = json_decode(trim($inputMatch[1]), true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $this->log('JSON parse error in Action Input: ' . json_last_error_msg());
                return null;
            }
        } else {
            $params = [];
        }

        return ['tool' => $toolName, 'params' => $params ?? []];
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Tool execution
    // ──────────────────────────────────────────────────────────────────────────

    private function executeTool(string $toolName, array $params): string
    {
        if (!isset($this->tools[$toolName])) {
            $available = implode(', ', array_keys($this->tools));
            return "Error: Unknown tool '{$toolName}'. Available tools: {$available}";
        }

        try {
            return $this->tools[$toolName]->execute($params);
        } catch (\Throwable $e) {
            log_message('error', "[WebIqReActAgent] Tool '{$toolName}' error: " . $e->getMessage());
            return "Tool error: " . $e->getMessage();
        }
    }

    private function log(string $message): void
    {
        if ($this->debug) {
            log_message('debug', '[WebIqReActAgent] ' . $message);
        }
    }
}
