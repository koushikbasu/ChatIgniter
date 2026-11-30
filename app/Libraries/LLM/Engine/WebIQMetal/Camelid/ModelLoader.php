<?php

declare(strict_types=1);

namespace App\Libraries\LLM\Engine\WebIQMetal\Camelid;

final class ModelLoader
{
    public static function load(
        MetalBackend $metal,
        string $modelPath,
        string $tokenizerPath,
        ?int $contextLimit = null,
        ?callable $onLoadProgress = null,
    ): LoadedRuntime {
        if (str_ends_with(strtolower($modelPath), '.gguf')) {
            $gguf = new GgufFile($modelPath);
            $model = new GgufLlamaModel(
                $metal,
                $gguf,
                $contextLimit,
                $onLoadProgress,
            );
            $tokenizerModel = $gguf->metadataString(
                'tokenizer.ggml.model',
                'llama',
            );
            $isLlama3 = $tokenizerModel === 'gpt2';
            return new LoadedRuntime(
                model: $model,
                tokenizer: $isLlama3
                    ? new GgufBpeTokenizer($gguf)
                    : new Tokenizer(
                        $tokenizerPath,
                        $model->config->vocabularySize,
                    ),
                name: str_contains(
                    strtolower($model->modelName),
                    'tinyllama-1.1b-chat-v1.0',
                )
                    ? 'TinyLlama 1.1B Chat v1.0'
                    : $model->modelName,
                format: 'GGUF Q8_0',
                weightBytes: $model->weightBytes,
                chat: true,
                chatFormat: $isLlama3 ? 'llama3' : 'tinyllama',
            );
        }

        $checkpoint = new Checkpoint($modelPath);
        $model = new LlamaModel($metal, $checkpoint);
        return new LoadedRuntime(
            model: $model,
            tokenizer: new Tokenizer(
                $tokenizerPath,
                $model->config->vocabularySize,
            ),
            name: 'TinyStories 15M',
            format: 'llama2.c F32',
            weightBytes: $checkpoint->layout->expectedByteLength,
            chat: false,
        );
    }
}
