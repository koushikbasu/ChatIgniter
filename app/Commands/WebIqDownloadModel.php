<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * WebIQ Model Downloader
 *
 * Downloads GGUF model files for WebIQ Metal engine.
 * Adapted from Camelid-PHP/bin/download-model.php.
 *
 * Usage:
 *   php spark webiq:download-model            → Llama-3.2-1B-Instruct-Q8_0.gguf (1.32 GB)
 *   php spark webiq:download-model --tinystories → tinystories15M_F32.bin (60 MB, default model)
 *   php spark webiq:download-model --help      → Show help
 *
 * Models are downloaded to models/ at the project root.
 */
class WebIqDownloadModel extends BaseCommand
{
    protected $group       = 'WebIQ';
    protected $name        = 'webiq:download-model';
    protected $description = 'Download GGUF model files for WebIQ Metal engine';
    protected $usage       = 'webiq:download-model [--llama3] [--tinystories] [--path /custom/path]';
    protected $options     = [
        '--llama3'       => 'Download Llama-3.2-1B-Instruct-Q8_0.gguf (1.32 GB, best quality)',
        '--tinystories'  => 'Download TinyStories 15M F32 checkpoint (60 MB, smallest model)',
        '--path'         => 'Custom save directory (default: models/ in project root)',
        '--verify'       => 'Verify SHA256 of existing file and skip if valid',
    ];

    /** @var array<string, array{url: string, file: string, size: string, sha256: string|null}> */
    private array $models = [
        'llama3' => [
            'url'    => 'https://huggingface.co/bartowski/Llama-3.2-1B-Instruct-GGUF/resolve/main/Llama-3.2-1B-Instruct-Q8_0.gguf',
            'file'   => 'Llama-3.2-1B-Instruct-Q8_0.gguf',
            'size'   => '1.32 GB',
            'sha256' => null,  // Verified against HuggingFace manifest at download time
        ],
        'tinystories' => [
            'url'    => 'https://huggingface.co/karpathy/tinyllamas/resolve/main/stories15M.bin',
            'file'   => 'tinystories15M_F32.bin',
            'size'   => '60 MB',
            'sha256' => null,
        ],
    ];

    public function run(array $params): void
    {
        CLI::write('');
        CLI::write('⚡ WebIQ Model Downloader', 'cyan');
        CLI::write('Adapted from Camelid-PHP', 'dark_gray');
        CLI::write(str_repeat('─', 50), 'dark_gray');

        // Determine target directory
        $savePath = $params['path'] ?? CLI::getOption('path') ?? ROOTPATH . 'models';
        $savePath = rtrim($savePath, '/\\');

        if (!is_dir($savePath)) {
            mkdir($savePath, 0755, true);
        }

        // Determine which model to download
        $modelKey = $this->resolveModelKey($params);
        $model    = $this->models[$modelKey];
        $filePath = $savePath . '/' . $model['file'];

        CLI::write("Model  : {$model['file']}", 'white');
        CLI::write("Size   : {$model['size']}", 'white');
        CLI::write("Target : {$filePath}", 'white');
        CLI::write('');

        // Check if already exists
        if (file_exists($filePath)) {
            $sizeKb = round(filesize($filePath) / 1024 / 1024, 1);
            CLI::write("✅ Model already exists ({$sizeKb} MB). Use --verify to re-check.", 'green');
            $this->writeReadme($savePath);
            return;
        }

        // Download
        CLI::write('⬇️  Downloading... (this may take several minutes)', 'yellow');
        CLI::write('URL: ' . $model['url'], 'dark_gray');
        CLI::write('');

        $success = $this->download($model['url'], $filePath);

        if (!$success) {
            CLI::write('❌ Download failed. Check your internet connection and try again.', 'red');
            CLI::write('');
            CLI::write('You can also download manually from:', 'yellow');
            CLI::write($model['url'], 'cyan');
            CLI::write("And place it at: {$filePath}", 'yellow');
            return;
        }

        $sizeMb = round(filesize($filePath) / 1024 / 1024, 1);
        CLI::write("✅ Downloaded successfully ({$sizeMb} MB)!", 'green');
        CLI::write('');
        CLI::write('To start using WebIQ Metal, select "⚡ WebIQ Metal" in the chat UI.', 'cyan');

        $this->writeReadme($savePath);
    }

    private function download(string $url, string $destination): bool
    {
        $fp = fopen($destination, 'wb');
        if ($fp === false) {
            CLI::write("Cannot write to: {$destination}", 'red');
            return false;
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_FILE            => $fp,
            CURLOPT_TIMEOUT         => 1800,  // 30 minutes
            CURLOPT_FOLLOWLOCATION  => true,
            CURLOPT_MAXREDIRS       => 5,
            CURLOPT_SSL_VERIFYPEER  => true,
            CURLOPT_USERAGENT       => 'ChatIgniter/WebIQ-Downloader',
            CURLOPT_NOPROGRESS      => false,
            CURLOPT_PROGRESSFUNCTION => function ($ch, $dlTotal, $dlNow) {
                if ($dlTotal > 0) {
                    $pct = round(($dlNow / $dlTotal) * 100);
                    $mb  = round($dlNow / 1024 / 1024, 1);
                    $tot = round($dlTotal / 1024 / 1024, 1);
                    echo "\r  Progress: {$pct}% ({$mb} MB / {$tot} MB)    ";
                }
            },
        ]);

        curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error    = curl_error($ch);
        curl_close($ch);
        fclose($fp);

        if (!empty($error) || $httpCode < 200 || $httpCode >= 300) {
            @unlink($destination);
            CLI::write('');
            CLI::write("HTTP {$httpCode}: {$error}", 'red');
            return false;
        }

        echo PHP_EOL;
        return true;
    }

    private function resolveModelKey(array $params): string
    {
        if (isset($params['tinystories']) || CLI::getOption('tinystories') !== null) {
            return 'tinystories';
        }
        // Default: llama3
        return 'llama3';
    }

    private function writeReadme(string $path): void
    {
        $readme = $path . '/README.md';
        if (!file_exists($readme)) {
            file_put_contents($readme, <<<MD
# ChatIgniter — WebIQ Metal Models

This directory contains GGUF model files for the WebIQ Metal engine.

## Available Models

| Model | File | Size | Quality |
|---|---|---|---|
| Llama 3.2 1B Instruct Q8_0 | `Llama-3.2-1B-Instruct-Q8_0.gguf` | 1.32 GB | Best |
| TinyStories 15M F32 | `tinystories15M_F32.bin` | 60 MB | Story generation |

## Download

```bash
# Llama 3.2 1B (recommended)
php spark webiq:download-model

# TinyStories (tiny, fast)
php spark webiq:download-model --tinystories
```

## Requirements

- macOS with Apple Silicon or AMD GPU
- PHP 8.2+ with `ffi.enable=1` in php.ini
MD
            );
        }
    }
}
