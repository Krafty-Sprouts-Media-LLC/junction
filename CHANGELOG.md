# Changelog

All notable changes to Junction. Versions follow semantic versioning.

## 1.0.2 (2027-01-01)

- Ready for Teme 5. It works on earlier versions as before.

## 1.0.1 (2026-12-30)

- **Privacy fix:** a private or password-protected item's excerpt, author and terms are no longer sent when it is published or updated. 1.0.0 sent them.
- Sends a public item's featured image, as `featured_image` and `featured_image_alt`.
- Sends the owner's name as `author` when an item credits nobody else.
- An endpoint's form shows dots when a signing secret is saved, and says one is needed.
- Messages point to Junction's own Settings tab.

## 1.0.0 (2026-12-30)

The first version.

- Sends signed JSON to any https webhook address you add: Make, Zapier, n8n, Pipedream or your own.
- Events: an item published, updated, unpublished, scheduled, trashed, restored or deleted; a comment received or approved; media uploaded; settings changed (names only, never values).
- Each endpoint has its own events, content types, time limit and signing secret. The secret is kept encrypted and never shown again, and nothing is sent unsigned.
- Failed deliveries are tried again with growing waits. An endpoint that keeps failing is paused, and the people who manage plugins are told.
- A delivery log with what was sent and what came back, resending, test events, and daily pruning.
