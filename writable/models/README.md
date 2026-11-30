# 📦 ChatIgniter Bundled & Local GGUF Models

ChatIgniter comes with a **bundled, zero-download Pure PHP LLM engine** (`PurePhpLlamaEngine`) built directly into the project repository. It works instantly out-of-the-box on every PHP host without needing external downloads.

### 🐪 Optional GGUF Model Checkpoints (Camelid Engine)
You can also download or place lightweight GGUF model files directly into this `writable/models/` directory:

1. **Llama 3.2 1B Instruct Q8_0** (`Llama-3.2-1B-Instruct-Q8_0.gguf`):
   ```bash
   php spark llm:download-gguf llama3
   ```

2. **TinyLlama 1.1B Chat Q4_K_M** (`tinyllama-1.1b-chat-v1.0.Q4_K_M.gguf`):
   ```bash
   php spark llm:download-gguf tinyllama
   ```

When any `.gguf` checkpoint file is placed in this directory, ChatIgniter's GGUF parser (`GgufEngine`) automatically loads and executes it!
