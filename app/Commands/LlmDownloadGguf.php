<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class LlmDownloadGguf extends BaseCommand
{
    protected $group       = 'LLM';
    protected $name        = 'llm:download-gguf';
    protected $description = 'Download and pre-cache Native GGUF models locally for ChatIgniter.';
    protected $usage       = 'llm:download-gguf [model_preset]';
    protected $arguments   = [
        'model_preset' => 'Optional model preset: llama3 (default), tinyllama, or custom URL',
    ];

    public function run(array $params)
    {
        $preset = strtolower($params[0] ?? 'llama3');

        $models = [
            'llama3'    => [
                'name' => 'Llama 3.2 1B Instruct Q8_0',
                'url'  => 'https://huggingface.co/bartowski/Llama-3.2-1B-Instruct-GGUF/resolve/main/Llama-3.2-1B-Instruct-Q8_0.gguf',
                'file' => 'Llama-3.2-1B-Instruct-Q8_0.gguf',
            ],
            'tinyllama' => [
                'name' => 'TinyLlama 1.1B Chat Q4_K_M',
                'url'  => 'https://huggingface.co/TheBloke/TinyLlama-1.1B-Chat-v1.0-GGUF/resolve/main/tinyllama-1.1b-chat-v1.0.Q4_K_M.gguf',
                'file' => 'tinyllama-1.1b-chat-v1.0.Q4_K_M.gguf',
            ],
        ];

        $target = $models[$preset] ?? $models['llama3'];
        $saveDir = WRITEPATH . 'models/';
        if (!is_dir($saveDir)) {
            mkdir($saveDir, 0775, true);
        }

        $destFile = $saveDir . $target['file'];

        CLI::write("==========================================", "yellow");
        CLI::write("  ChatIgniter GGUF Model Downloader      ", "green");
        CLI::write("==========================================", "yellow");
        CLI::newLine();

        CLI::write("Model Preset: ", "white");
        CLI::write("{$target['name']}", "cyan");
        CLI::write("Destination: ", "white");
        CLI::write("{$destFile}", "cyan");
        CLI::newLine();

        if (file_exists($destFile)) {
            CLI::write("SUCCESS: Model file [{$target['file']}] is already present in writable/models/!", "green");
            return;
        }

        CLI::write("Downloading GGUF weights from HuggingFace... (This may take a few minutes depending on network speed)", "yellow");

        try {
            $fp = fopen($destFile, 'w+');
            $ch = curl_init($target['url']);
            curl_setopt($ch, CURLOPT_TIMEOUT, 600);
            curl_setopt($ch, CURLOPT_FILE, $fp);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            fclose($fp);

            if ($httpCode === 200) {
                CLI::newLine();
                CLI::write("SUCCESS: GGUF Model successfully saved to [{$destFile}]!", "green");
            } else {
                @unlink($destFile);
                CLI::error("FAILED to download GGUF model. HTTP Status: {$httpCode}");
            }
        } catch (\Exception $e) {
            CLI::error("FAILED to download GGUF model: " . $e->getMessage());
        }
    }
}
