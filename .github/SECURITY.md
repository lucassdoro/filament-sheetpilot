# Security Policy

## Supported versions

| Version | Supported |
|---|---|
| 1.x | Yes |

## Reporting a vulnerability

Please do not open a public issue for security problems.

Report them through [GitHub's private vulnerability reporting](https://github.com/lucassdoro/filament-sheetpilot/security/advisories/new). Include the affected version, the action configuration and the steps to reproduce.

You will get a reply within a week. Once the issue is confirmed, a fix is released as soon as possible and the advisory is published with credit to the reporter, unless you prefer to stay anonymous.

## Scope

SheetPilot imports user files into your database. Before reporting, check that the behavior is not covered by the [Security](https://github.com/lucassdoro/filament-sheetpilot#security) section of the README, such as mass assignment on models with `$guarded = []`.
