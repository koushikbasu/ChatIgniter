# Security policy

ChatIgniter is currently a preview. There is no supported stable release line or
guaranteed security-response SLA.

## Reporting

Use the repository's **Security > Report a vulnerability** option when private
vulnerability reporting is enabled:

https://github.com/koushikbasu/ChatIgniter/security

If that option is unavailable, contact the maintainer through their GitHub profile
to arrange a private reporting channel. Do not publish exploit details, credentials,
private prompts, or databases in a public issue.

Include the affected commit/version, deployment configuration, a minimal
reproduction using synthetic data, impact, and any suggested mitigation.

## Deployment responsibilities

- Use HTTPS and a `public/` document root; keep configuration and writable data private.
- Use unique administrator credentials and restrict admin access.
- Apply dependency updates and inspect CI/audit output for your release commit.
- Add reverse-proxy abuse controls and provider budget limits for public deployments.
- Protect backups and database-stored provider keys; keys are not encrypted at rest.
- Treat provider output and external search content as untrusted.
- Review the README limitations before exposing a deployment to untrusted users.
