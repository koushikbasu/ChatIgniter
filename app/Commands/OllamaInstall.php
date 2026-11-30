<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class OllamaInstall extends BaseCommand
{
    protected $group       = 'Setup';
    protected $name        = 'ollama:install';
    protected $description = 'Detects, installs, and configures Ollama for local LLM execution.';

    public function run(array $params)
    {
        CLI::write('🔥 ChatIgniter Ollama Setup', 'cyan');
        CLI::write('Checking for Ollama dependency...', 'yellow');

        $ollamaExists = $this->isOllamaInstalled();

        if ($ollamaExists) {
            CLI::write('✅ Ollama is already installed on your system.', 'green');
        } else {
            CLI::write('⚠️ Ollama not detected. Attempting installation...', 'yellow');
            if (!$this->installOllama()) {
                return;
            }
        }

        CLI::write('Syncing environment configuration...', 'yellow');
        $this->updateEnvFile();

        CLI::write("\n🎉 Ollama Integration Complete!", 'green');
        CLI::write("If Ollama is not running, start it using: ", 'white');
        CLI::write("  ollama serve", 'cyan');
        CLI::write("Make sure to pull your desired model (e.g. llama3.2:1b):", 'white');
        CLI::write("  ollama pull llama3.2:1b\n", 'cyan');
    }

    private function isOllamaInstalled(): bool
    {
        if (PHP_OS_FAMILY === 'Windows') {
            exec('where ollama 2>nul', $output, $returnVar);
            return $returnVar === 0;
        }

        exec('command -v ollama 2>/dev/null', $output, $returnVar);
        return $returnVar === 0;
    }

    private function installOllama(): bool
    {
        if (PHP_OS_FAMILY === 'Linux' || PHP_OS_FAMILY === 'Darwin') {
            CLI::write('Executing official shell script (macOS/Linux)...', 'cyan');
            passthru('curl -fsSL https://ollama.com/install.sh | sh', $returnVar);
            
            if ($returnVar !== 0) {
                CLI::error('Failed to install Ollama automatically. Please visit https://ollama.com/download to install manually.');
                return false;
            }
            return true;
        }

        if (PHP_OS_FAMILY === 'Windows') {
            CLI::write('Executing PowerShell automated installer (Windows)...', 'cyan');
            $cmd = 'powershell -Command "Invoke-WebRequest -Uri \'https://ollama.com/download/OllamaSetup.exe\' -OutFile \'OllamaSetup.exe\'; Start-Process \'OllamaSetup.exe\' -ArgumentList \'/silent\' -Wait; Remove-Item \'OllamaSetup.exe\'"';
            passthru($cmd, $returnVar);

            if ($returnVar !== 0) {
                CLI::error('Failed to install Ollama automatically via PowerShell. Please download manually from https://ollama.com/download');
                return false;
            }
            return true;
        }

        CLI::error('Unsupported operating system for automated install.');
        return false;
    }

    private function updateEnvFile()
    {
        $envPath = ROOTPATH . 'env';
        if (!file_exists($envPath)) {
            CLI::error('Could not find env file at ' . $envPath);
            return;
        }

        $envContent = file_get_contents($envPath);
        
        $updates = [
            '/^LLM_PROVIDER\s*=\s*.+$/m' => 'LLM_PROVIDER = ollama',
            '/^#?\s*OLLAMA_BASE_URL\s*=\s*.+$/m' => 'OLLAMA_BASE_URL = http://127.0.0.1:11434',
            '/^#?\s*OLLAMA_MODEL\s*=\s*.+$/m' => 'OLLAMA_MODEL = llama3.2:1b',
        ];

        foreach ($updates as $pattern => $replacement) {
            if (preg_match($pattern, $envContent)) {
                $envContent = preg_replace($pattern, $replacement, $envContent);
            } else {
                $envContent .= "\n" . $replacement;
            }
        }

        file_put_contents($envPath, $envContent);
        CLI::write('✅ Updated .env file with Ollama configuration.', 'green');
    }
}
