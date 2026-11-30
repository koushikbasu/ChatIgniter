<?php

namespace App\Libraries\LLM\Engine\WebIQ\Tools;

/**
 * WebIQ Base Tool
 *
 * Abstract foundation for all WebIQ agent tools.
 * Adapted from datapizza-ai-php/datapizza/tools/base_tool.php.
 *
 * Tools extend AI capabilities by allowing the ReAct agent to interact with
 * external systems: calculators, clocks, search engines, vector stores.
 *
 * Each tool must implement:
 *  - execute(array $params): string  — runs the tool, returns result string for the agent
 *  - getParametersSchema(): array    — JSON Schema describing accepted parameters
 */
abstract class WebIqBaseTool
{
    protected string $name;
    protected string $description;

    abstract public function execute(array $params = []): string;

    abstract public function getParametersSchema(): array;

    public function getName(): string
    {
        return $this->name;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    /**
     * Returns a human-readable description string for inclusion in the LLM system prompt.
     */
    public function toPromptString(): string
    {
        return "- **{$this->name}**: {$this->description}";
    }
}
