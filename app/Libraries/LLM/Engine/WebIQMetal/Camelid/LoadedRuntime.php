<?php

declare(strict_types=1);

namespace App\Libraries\LLM\Engine\WebIQMetal\Camelid;

final readonly class LoadedRuntime
{
    public function __construct(
        public LanguageModel $model,
        public TokenCodec $tokenizer,
        public string $name,
        public string $format,
        public int $weightBytes,
        public bool $chat,
        public string $chatFormat = 'none',
    ) {
    }
}
