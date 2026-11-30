<?php

declare(strict_types=1);

namespace App\Libraries\LLM\Engine\WebIQMetal\Camelid;

interface LanguageModel
{
    public function config(): ModelConfig;

    /** @return list<float> */
    public function forward(int $token, int $position): array;
}
