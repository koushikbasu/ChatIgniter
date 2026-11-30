<?php

namespace App\Libraries\LLM;

interface LLMInterface
{
    /**
     * Generate response from LLM provider
     *
     * @param string $prompt
     * @param array $options
     * @return string
     */
    public function generateResponse(string $prompt, array $options = []): string;
}
