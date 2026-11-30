# ChatIgniter

**A self-hosted PHP AI chat application built with CodeIgniter 4.**

[![CI](https://github.com/koushikbasu/ChatIgniter/actions/workflows/ci.yml/badge.svg)](https://github.com/koushikbasu/ChatIgniter/actions/workflows/ci.yml)
[![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-777bb4?logo=php&logoColor=white)](https://www.php.net/)
[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](LICENSE)

ChatIgniter provides a Bootstrap chat interface, accounts, conversation history,
Markdown export, and an admin dashboard. Connect OpenRouter or Hugging Face for
hosted inference, use Ollama on your own server, or experiment with browser-based
models through Transformers.js.

**Release status: preview.** The application includes experimental and demo
providers. Read the [provider matrix](#providers-and-what-they-actually-do) and
[limitations](#limitations) before deploying. Free software does not mean that
third-party inference services, model downloads, or hosting are free.

## Features

- Dark chat interface with Markdown, syntax highlighting, and math rendering.
- Sanitized assistant Markdown and escaped user messages.
- Conversation history, separate new chats, and Markdown transcript export.
- Guest query allowance, registration, login, and guest-history transfer.
- `user`, `admin`, and `superadmin` roles; server-enforced initial password change.
- Session-based CSRF checks and password hashing using PHP's `PASSWORD_DEFAULT`.
- SQLite by default, with CodeIgniter migrations and database-backed settings.
- Provider adapters for OpenRouter, Hugging Face, and Ollama with conversation context.
- Optional browser-side inference and an experimental Apple Metal integration.

## Providers and what they actually do

| Provider ID | Execution | Setup | Status and limitations |
| --- | --- | --- | --- |
| `openrouter` | Hosted API | `OPENROUTER_API_KEY`, an accessible `OPENROUTER_MODEL` | OpenAI-compatible chat completions. Availability, charges, and limits depend on your account and model. |
| `huggingface` | Hosted API | `HUGGINGFACE_API_KEY`, an accessible `HUGGINGFACE_MODEL` | Hugging Face inference router. Check model/provider access; not every Hub model is served. |
| `ollama` | Server-side local HTTP API | Install Ollama, pull a model, set `OLLAMA_BASE_URL` and `OLLAMA_MODEL` | Calls `/api/chat`. The daemon must be reachable **from the PHP server**, not just the visitor's computer. |
| `local_js` | Visitor's browser | Select a supported Transformers.js model and download it | Experimental Transformers.js 2.x / WASM path. Large downloads and browser RAM/storage are required. No general WebGPU compatibility guarantee. |
| `webiq` | OpenRouter, or offline demo | Optional OpenRouter credentials | Default quickstart provider. Without a key, explicitly labeled canned/demo responses are returned; this is **not trained-model inference**. The ReAct agent is opt-in. |
| `webiq_metal` | Apple Metal through PHP FFI | Compatible macOS GPU, FFI, and model weights | Experimental. Falls back to WebIQ when unavailable. Hardware/model-specific inference must be validated separately. |
| `native_php` | PHP demo/parser | Optional GGUF file | **Demo only.** The current GGUF path reads metadata/tokenizes but does not execute a trained model's forward pass. Do not select it expecting Llama-quality generation. |

Cloud-provider errors are reported as errors, not saved as successful AI answers.
Adapter tests use controlled HTTP responses; they are not proof that a particular
paid service or downloaded model works on your machine.

## Requirements

- PHP **8.2+**, Composer 2, and the `intl`, `mbstring`, `sqlite3`, and `curl` extensions.
- A writable `writable/` directory, including its `database/` and `session/` subdirectories.
- HTTPS and a web server such as Apache or Nginx for deployment.
- Optional: Node.js **22+** for browser tests only; Node is not an application runtime requirement.
- Optional: Ollama or PHP FFI/Apple Metal for the respective provider.

The default database is SQLite. Other database drivers are not covered by the
automated release checks; do not assume production MySQL compatibility.

## Quickstart

```bash
git clone https://github.com/koushikbasu/ChatIgniter.git
cd ChatIgniter
composer install
cp env .env
php spark migrate
php spark serve
```

Open <http://localhost:8080>. The template uses the `webiq` **offline demo** so you
can explore the UI without API credentials or downloading a model.

For real hosted inference, edit `.env` before sending a prompt:

```ini
LLM_PROVIDER = openrouter
OPENROUTER_API_KEY = your-own-key
OPENROUTER_MODEL = openrouter/auto
```

Restart the development server after changing process-level environment variables.
An existing admin setting takes precedence over `.env`. A provider saved in your
browser's selector may also override the displayed default.

This repository can be installed from a Git clone or GitHub source archive.
`composer create-project chatigniter/chatigniter` is **not** a supported installation
method unless the package is separately published to Packagist.

### Create the first administrator

Set these values in your **local, untracked** `.env`:

```ini
SUPERADMIN_EMAIL = admin@example.com
SUPERADMIN_PASSWORD = "choose-a-long-unique-random-password"
```

Then run:

```bash
php spark db:seed SuperAdminSeeder
```

Log in with those credentials. You must replace the initial password before using
chat or administration endpoints. Re-running the seeder does not reset or promote
an existing account. Remove `SUPERADMIN_PASSWORD` from the environment after
successful provisioning. There is no built-in public/default administrator password.

### Use Ollama

Install Ollama using the instructions at <https://ollama.com/download>, then:

```bash
ollama pull llama3.2:1b
ollama serve
```

If the desktop application already runs the daemon, do not start a second one.
Configure:

```ini
LLM_PROVIDER = ollama
OLLAMA_BASE_URL = http://127.0.0.1:11434
OLLAMA_MODEL = llama3.2:1b
```

Do not expose an unauthenticated Ollama daemon to the public internet.
The optional `php spark ollama:install` helper executes an external installer and
changes local configuration; manual installation is recommended.

### Browser inference and experimental models

Choose **Transformers.js** in the provider selector and explicitly install a model.
The browser downloads artifacts from Hugging Face and caches them locally. Some
models require hundreds of megabytes; not all ONNX models work with Transformers.js
2.x. Browser-generated turns are sent to the PHP server for storage, so this is not
a strictly browser-private chat.

The experimental download commands are:

```bash
# GGUF demo/parser assets, stored in writable/models/
php spark llm:download-gguf llama3

# Apple Metal integration assets, stored in models/
php spark webiq:download-model --llama3
```

Downloading a file is not proof of correct inference or model compatibility.
Model/tokenizer licenses are separate from this application's MIT license. Review
their model cards before downloading, redistributing, or serving them.

## Configuration

See [env](env) and [ChatIgniter configuration](app/Config/ChatIgniter.php).
For application provider settings, the precedence is **database > environment >
code default**. Admin settings are stored in the database, not written to `.env`.

| Environment variable | Purpose |
| --- | --- |
| `LLM_PROVIDER` | Default provider; template default is `webiq`. |
| `GUEST_QUERY_LIMIT` | Lifetime recorded guest turns per IP; default `1`, `0` disables guest turns. Not a time-based rate limiter. |
| `OPENROUTER_API_KEY`, `OPENROUTER_MODEL` | OpenRouter and WebIQ API access. |
| `HUGGINGFACE_API_KEY`, `HUGGINGFACE_MODEL` | Hugging Face router access. |
| `OLLAMA_BASE_URL`, `OLLAMA_MODEL` | Server-reachable Ollama endpoint and installed model. |
| `WEBGPU_MODEL` | Initial browser model ID; default `Xenova/Qwen1.5-0.5B-Chat`. The variable name is historical. |
| `NATIVE_PHP_MODEL` | GGUF demo filename in `writable/models/`. |
| `WEBIQ_AGENT_ENABLED` | Opt into the experimental ReAct agent (`true`); default off. |
| `WEBIQ_MAX_TOKENS`, `WEBIQ_TEMPERATURE` | WebIQ generation options; defaults `512` and `0.7`. |
| `WEBIQ_METAL_MODEL_PATH` | Local path for experimental Metal inference. |
| `SUPERADMIN_EMAIL`, `SUPERADMIN_PASSWORD` | Initial administrator provisioning only. |

The SQLite file is `writable/database/chatigniter.sqlite`. Chats, user records,
usage counters, and admin settings live there. Back up the database securely.
Provider API keys stored through the admin panel are **not encrypted at rest**.

## Production deployment

1. Use a fresh release checkout and run `composer install --no-dev --prefer-dist --optimize-autoloader`.
2. Set `CI_ENVIRONMENT = production` and `app.baseURL` to your public HTTPS URL in `.env`.
3. Configure HTTPS, `app.forceGlobalSecureRequests = true`, and `cookie.secure = true`.
   Configure trusted proxies explicitly if TLS terminates at a reverse proxy.
4. Point the web server document root at **`public/`**, never the repository root.
   Apache needs rewrite support; Nginx needs a front-controller rule for `index.php`.
5. Grant the PHP process write access only where necessary under `writable/`.
   Do not use world-writable permissions.
6. Run migrations, provision the administrator, and configure a real provider.
7. Add reverse-proxy rate limiting, request-size limits, monitoring, and backups.
   Put a public demo behind appropriate abuse controls and a budget cap.
8. Run the tests and your own credentialed-provider/model checks before tagging a release.

Never deploy with `php spark serve`; it is a development server. Never publish
`.env`, SQLite databases, session files, logs, API keys, or downloaded model weights.
Administrators can view recent prompts; disclose your retention and privacy policy
to users.

## Development and testing

```bash
composer install
composer validate --strict --no-check-publish
composer audit
composer test
```

PHPUnit uses the isolated SQLite test connection. Tests cover authentication,
ownership, persistence, provider contracts/failures, and selected tools. They do
not require cloud credentials. To run real browser journeys:

```bash
npm ci
npx playwright install chromium
composer test:all
```

The browser suite provisions a temporary SQLite database and sessions, runs
migrations/seeding, starts a loopback-only server, and removes its temporary data.
It exercises registration/login, guest gating, history/export, conversation
isolation, Markdown rendering, and admin access. It does **not** download model
weights or call paid inference APIs. See [tests/README.md](tests/README.md).

CI checks PHP 8.2, 8.3, 8.4, and 8.5, dependency auditing, PHP syntax, and Chromium
browser flows. A badge is not a substitute for inspecting the workflow results
for the exact release commit.

## Limitations

- This is a preview, not a fully hardened multi-tenant SaaS product. Email verification,
  password recovery, MFA, and account deletion/retention workflows are not implemented.
- Guest quotas are IP-based and not an atomic, distributed abuse-prevention mechanism.
  Authenticated users have no built-in provider-cost quota.
- The UI loads libraries from public CDNs. Browser models and optional web searches
  also require external network access; the application is not air-gapped.
- Web search is best-effort; do not treat scraped snippets as authoritative citations.
- The `chat/stream` POST endpoint emits chunks **after** generation. It is not genuine
  upstream token streaming, and the main UI uses non-streaming requests.
- Browser inference and Metal inference need separate testing on supported devices.
  Automated browser tests validate the application, not model output quality.
- SQLite is the validated storage path. Large deployments need additional load,
  concurrency, database, and operational testing.

## Contributing and support

Read [CONTRIBUTING.md](CONTRIBUTING.md), open a reproducible
[issue](https://github.com/koushikbasu/ChatIgniter/issues), or submit a pull request.
For sensitive reports, follow [SECURITY.md](SECURITY.md). Do not include API keys,
real chat transcripts, or database files in issues.

### GitHub release and discoverability checklist

Repository maintainers should configure these on GitHub:

- Make `koushikbasu/ChatIgniter` public and use **ChatIgniter** as its name.
- Set the About description to: **Self-hosted PHP AI chat app built with CodeIgniter 4, with OpenRouter, Hugging Face, Ollama, and browser inference experiments.**
- Suggested topics: `php`, `codeigniter4`, `ai-chat`, `chatbot`, `self-hosted`,
  `openrouter`, `huggingface`, `ollama`, `transformers-js`, `sqlite`, `llm`.
- Enable Issues, Actions, and private vulnerability reporting.
- Wait for green CI on the intended commit, review known limitations, and publish
  a tagged **prerelease** with honest release notes and any device/provider test results.
- Add a real screenshot/demo and homepage when available; do not publish private data.

The project name, natural-language description, and relevant topics help GitHub
search discovery. Search indexing and ranking are controlled by GitHub; neither
README keywords nor badges guarantee search placement.

## Project references and acknowledgments

Thanks to the maintainers and contributors of the projects that ChatIgniter
builds on or draws from:

### Adapted code and inspiration

- [Camelid PHP](https://github.com/timtoole02/Camelid-PHP) — source for the
  adapted WebIQ Metal implementation and model downloader; also an inspiration
  for the experimental GGUF parser. See the [included license notice](app/Libraries/LLM/Engine/WebIQMetal/Camelid/LICENSE).
- [Datapizza-AI PHP](https://github.com/paolomulas/datapizza-ai-php) by Paolo
  Mulas — source of adapted WebIQ agent, memory, vector-store, and tool patterns.
  Its project is itself inspired by [Datapizza AI](https://github.com/datapizza-labs/datapizza-ai).
- [llama2.c](https://github.com/karpathy/llama2.c) — architectural inspiration
  for the experimental pure-PHP engine; ChatIgniter's demo is not equivalent to
  llama2.c inference.

### Application and browser libraries

- [PHP](https://www.php.net/), [CodeIgniter 4](https://codeigniter.com/),
  [Composer](https://getcomposer.org/), and [SQLite](https://www.sqlite.org/) —
  application runtime, framework, dependency management, and default database.
- [Bootstrap](https://getbootstrap.com/) and [Font Awesome](https://fontawesome.com/)
  — interface components and icons.
- [Plus Jakarta Sans](https://fonts.google.com/specimen/Plus+Jakarta+Sans) —
  interface typeface, served through Google Fonts.
- [Marked](https://marked.js.org/) and [DOMPurify](https://github.com/cure53/DOMPurify) —
  Markdown parsing and HTML sanitization.
- [highlight.js](https://highlightjs.org/) and [KaTeX](https://katex.org/) —
  syntax highlighting and mathematical notation.
- [Transformers.js](https://huggingface.co/docs/transformers.js/) — optional
  browser inference using the `@xenova/transformers` 2.x package.
- [jsDelivr](https://www.jsdelivr.com/) and [cdnjs](https://cdnjs.com/) —
  CDNs used to deliver browser libraries.

### AI providers, models, and search

- [OpenRouter](https://openrouter.ai/), [Hugging Face](https://huggingface.co/),
  and [Ollama](https://ollama.com/) — optional inference services or runtimes.
- [Apple Metal](https://developer.apple.com/metal/) — optional GPU framework
  used by the experimental Metal integration.
- Browser model choices include
  [DistilGPT-2](https://huggingface.co/Xenova/distilgpt2),
  [GPT-2](https://huggingface.co/Xenova/gpt2),
  [Qwen 1.5](https://huggingface.co/Xenova/Qwen1.5-0.5B-Chat),
  [TinyLlama](https://huggingface.co/Xenova/TinyLlama-1.1B-Chat-v1.0), and
  [Qwen 2.5](https://huggingface.co/onnx-community/Qwen2.5-0.5B-Instruct).
- Optional download presets reference
  [Llama 3.2 1B Instruct GGUF](https://huggingface.co/bartowski/Llama-3.2-1B-Instruct-GGUF),
  [TinyLlama 1.1B Chat GGUF](https://huggingface.co/TheBloke/TinyLlama-1.1B-Chat-v1.0-GGUF),
  and [TinyStories checkpoints](https://huggingface.co/karpathy/tinyllamas).
  Models are downloaded separately and are subject to their own licenses.
- [Wikipedia](https://www.wikipedia.org/) and [DuckDuckGo](https://duckduckgo.com/) —
  optional WebIQ search sources.

### Development and testing

- [PHPUnit](https://phpunit.de/), [FakerPHP](https://github.com/FakerPHP/Faker),
  and [vfsStream](https://github.com/mikey179/vfsStream) — PHP test dependencies.
- [Node.js](https://nodejs.org/) and [Playwright](https://playwright.dev/) —
  browser-test tooling.
- [GitHub Actions](https://github.com/features/actions) and
  [setup-php](https://github.com/shivammathur/setup-php) — CI and PHP setup.

For the complete resolved PHP and browser-test dependency trees, see
[composer.lock](composer.lock) and [package-lock.json](package-lock.json).
Listing a model or service does not guarantee its availability or compatibility;
see the [provider matrix](#providers-and-what-they-actually-do).

## License

MIT; see [LICENSE](LICENSE). Existing CodeIgniter notices and the Camelid-derived
code's [MIT notice](app/Libraries/LLM/Engine/WebIQMetal/Camelid/LICENSE) are
retained. Third-party projects, models, and services remain subject to their own
licenses and terms.

## Author

ChatIgniter is created and maintained by [Koushik Basu](https://github.com/koushikbasu).
Contributions and feedback are welcome; see [Contributing](CONTRIBUTING.md).
