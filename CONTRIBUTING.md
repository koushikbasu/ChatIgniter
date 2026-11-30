# Contributing

Thank you for helping improve ChatIgniter.

1. Open an issue describing the problem or proposed change before large changes.
2. Fork the repository and create a focused branch.
3. Follow the existing PHP namespaces, CodeIgniter APIs, four-space indentation,
   and JavaScript conventions. Keep changes small and validate input server-side.
4. Report failures explicitly; do not turn missing providers into pretend AI answers.
5. Add regression tests for changed behavior. Update documentation when setup,
   provider support, or observable behavior changes.
6. Run:

   ```bash
   composer validate --strict --no-check-publish
   composer audit
   composer test
   npm ci
   npx playwright install chromium
   composer test:all
   ```

7. Open a pull request with the motivation, test commands/results, and any remaining
   limitations. Distinguish mocked adapter tests from real provider/model checks.

Never commit `.env`, credentials, model weights, user conversations, SQLite
databases, sessions, or generated test artifacts. Use synthetic data when reporting
bugs. For sensitive reports, follow [SECURITY.md](SECURITY.md).

Contributions are distributed under the project's [MIT license](LICENSE).
Preserve third-party license notices when adapting or redistributing code.
