<?php

declare(strict_types=1);

namespace App\Libraries\LLM\Engine\WebIQMetal\Camelid;

use Closure;
use InvalidArgumentException;

final class Generator
{
    public function __construct(
        private readonly LanguageModel $model,
        private readonly TokenCodec $tokenizer,
    ) {
    }

    public function generate(
        string $prompt,
        int $maxNewTokens,
        Sampler $sampler,
        ?Closure $onToken = null,
        bool $parseSpecial = false,
    ): GenerationResult {
        if ($maxNewTokens < 1) {
            throw new InvalidArgumentException('maxNewTokens must be positive.');
        }

        $promptTokens = $this->tokenizer->encode(
            $prompt,
            bos: true,
            parseSpecial: $parseSpecial,
        );
        $config = $this->model->config();
        if (count($promptTokens) >= $config->sequenceLength) {
            throw new InvalidArgumentException(
                'The encoded prompt does not fit in the model context window.',
            );
        }

        $token = $promptTokens[0];
        $position = 0;
        $generated = 0;
        $forwardPasses = 0;
        $text = '';
        $start = hrtime(true);
        $this->tokenizer->resetDecoder();

        while (
            $position < $config->sequenceLength
            && $generated < $maxNewTokens
        ) {
            $logits = $this->model->forward($token, $position);
            $forwardPasses++;
            $forcingPrompt = $position < count($promptTokens) - 1;
            $next = $forcingPrompt
                ? $promptTokens[$position + 1]
                : $sampler->sample($logits);
            $position++;

            if (!$forcingPrompt && $this->tokenizer->isStopToken($next)) {
                break;
            }

            if (!$forcingPrompt) {
                $piece = $this->tokenizer->printable(
                    $this->tokenizer->decode($token, $next),
                );
                $text .= $piece;
                $generated++;
                if ($onToken !== null) {
                    $onToken($piece, $next);
                }
            }

            $token = $next;
        }

        $seconds = (hrtime(true) - $start) / 1_000_000_000;
        return new GenerationResult(
            text: $text,
            promptTokens: count($promptTokens),
            generatedTokens: $generated,
            forwardPasses: $forwardPasses,
            seconds: $seconds,
        );
    }
}
