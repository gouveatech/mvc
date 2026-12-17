# Security Policy

## Supported versions

Security fixes are currently handled for the latest published release. Before the first release, report issues against the current `main` branch.

## Reporting a vulnerability

Please use GitHub's private vulnerability reporting for `gouveatech/mvc` when it is available. Otherwise, contact the repository owner privately before public disclosure. Do not include exploit details in a public issue.

Include the affected version or commit, PHP version, a concise impact description, and steps to reproduce with synthetic data. Do not send customer data, credentials, or production secrets.

## Security boundaries

MVC templates are trusted PHP code. The renderer confines logical view names to configured directories, but it is not a sandbox for uploaded or otherwise untrusted PHP. See [Security](docs/SECURITY.md) and the [Threat Model](docs/THREAT-MODEL.md).
