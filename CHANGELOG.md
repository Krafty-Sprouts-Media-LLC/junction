# Changelog

All notable changes to Junction. Versions follow semantic versioning.

## 1.0.0 (2026-12-30)

The first version.

- Sends signed JSON to any https webhook address you add: Make, Zapier, n8n, Pipedream or your own.
- Events: an item published, updated, unpublished, scheduled, trashed, restored or deleted; a comment received or approved; media uploaded; settings changed (names only, never values).
- Each endpoint has its own events, content types, time limit and signing secret. The secret is kept encrypted and never shown again, and nothing is sent unsigned.
- Failed deliveries are tried again with growing waits. An endpoint that keeps failing is paused, and the people who manage plugins are told.
- A delivery log with what was sent and what came back, resending, test events, and daily pruning.
