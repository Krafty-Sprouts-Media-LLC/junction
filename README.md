# Junction for Teme

Sends your site's events, signed, to Make, Zapier, n8n, Pipedream or any webhook address.

When something happens on your site, such as a post going live or a comment arriving, Junction sends a small JSON message to each address that asked for it. What happens next is up to the app at the other end: post to a chat, add a row to a sheet, start a workflow.

## Features

- **Choose what each endpoint gets:** its events, and only some content types if you like.
- **Signed deliveries:** every message carries an HMAC-SHA256 signature, so the receiver can tell it came from your site.
- **Tries again:** after 1 minute, 5 minutes, 30 minutes, 2 hours, then every 6 hours, up to 6 tries unless you change it.
- **Pauses what keeps failing:** after 10 failures in a row, and tells the people who manage plugins.
- **A delivery log:** what was sent, what came back, and a way to send it again. Kept 30 days unless you change it.
- **Test events**, to one endpoint or to all of them.

Deliveries are sent in the background and leave within about a minute.

## Install

Find Junction in **Plugins › Add plugin**, install it and enable it. It needs Teme with developer kit 1.30 or later, and the site's scheduler and queue running.

## Usage

1. In Junction's **Settings**, add your webhook address under **Endpoint addresses**. Teme asks you to agree to its host: Junction can reach no host you haven't agreed to.
2. In **Endpoints**, add an endpoint with that address and choose its events.
3. Type a **signing secret** of 16 to 128 random characters, and give the receiving app the same one. A password manager can make it, or run `openssl rand -hex 32`. Junction never shows it again: dots mean one is saved. To change it, clear the dots and type a new one.
4. Tick **Send a test event when I save**, save, then look in **Delivery log**.

To send a delivery again, choose **Duplicate** on its row in the log. A copied endpoint starts off and without a secret; give it one before you turn it on.

## Events

| Event | When |
|---|---|
| `item.published` | An item is published for the first time |
| `item.updated` | A published item is published again |
| `item.unpublished` | An item is taken down |
| `item.scheduled` | An item is scheduled |
| `item.trashed`, `item.restored`, `item.deleted` | An item goes to the trash, comes back, or is deleted for good |
| `comment.received`, `comment.approved` | A comment arrives, or is approved |
| `media.uploaded` | A file is added to the media library, or replaced |
| `settings.changed` | Settings are saved: the group and the names changed, never the values |
| `junction.test` | You send a test |

Each delivery is a JSON `POST`:

```json
{
    "event": "item.published",
    "event_id": "01k9x2m4q7r8s5t6v3w1y0z9ab",
    "occurred_at": "2026-12-30T09:15:00Z",
    "site": { "name": "Example", "url": "https://example.com" },
    "data": {
        "item": {
            "id": "01k9x2kz3n4p5q6r7s8t9v0w1x",
            "type": "post",
            "title": "Hello",
            "url": "https://example.com/hello",
            "status": "published",
            "language": "en",
            "published_at": "2026-12-30T09:15:00Z",
            "author": "Ada Lovelace",
            "excerpt": "The first words of the post…",
            "featured_image": "https://example.com/storage/media/hello.webp",
            "featured_image_alt": "A hand waving",
            "terms": { "category": ["news"] }
        }
    }
}
```

`author`, `excerpt`, `featured_image`, `featured_image_alt` and `terms` come only with `item.published` and `item.updated`, and never for a private or password-protected item. Any that an item doesn't have is `null`. The picture is sent as its address, in the format your site keeps it in, often WebP.

Any answer from 200 to 299 counts as delivered.

## Check the signature

| Header | What it holds |
|---|---|
| `X-Junction-Signature` | `sha256=` and the HMAC-SHA256 of the timestamp, a dot and the raw body, keyed with your secret |
| `X-Junction-Timestamp` | When it was signed, in Unix seconds |
| `X-Junction-Delivery` | The delivery's ID, the same on every retry: use it to ignore repeats |
| `X-Junction-Event` | The event's name |

Use the raw body, before anything parses it, and refuse a timestamp more than 5 minutes old.

PHP:

```php
$body = file_get_contents('php://input');
$time = $_SERVER['HTTP_X_JUNCTION_TIMESTAMP'] ?? '';
$ours = 'sha256='.hash_hmac('sha256', $time.'.'.$body, $secret);

$genuine = abs(time() - (int) $time) <= 300
    && hash_equals($ours, $_SERVER['HTTP_X_JUNCTION_SIGNATURE'] ?? '');
```

Node.js:

```js
const crypto = require('node:crypto');

function isGenuine(rawBody, headers, secret) {
    const time = headers['x-junction-timestamp'] ?? '';
    const ours = Buffer.from('sha256=' + crypto.createHmac('sha256', secret).update(`${time}.${rawBody}`).digest('hex'));
    const theirs = Buffer.from(headers['x-junction-signature'] ?? '');

    return Math.abs(Date.now() / 1000 - Number(time)) <= 300
        && ours.length === theirs.length
        && crypto.timingSafeEqual(ours, theirs);
}
```

In a no-code app, this needs a step that can read the raw body. If yours has none, the signature can't be checked there, so keep the webhook address private.

## What it asks for

| Permission | Why |
|---|---|
| Read content | To hear when items change, and read a public item's excerpt, picture and terms |
| Read the media library | To hear when a file is added |
| Read people | To name an item's author |
| Connect to other services | To send deliveries, only to hosts you agree to |
| Background jobs | To send without making anyone wait |
| Send notices | To say when an endpoint is paused |

The list also names one host, `junction.invalid`. Teme needs a plugin that connects out to name a host in advance, and Junction doesn't know yours, so it names one that can never exist.

## Privacy

Junction never sends the text of a draft or of a private or password-protected item, a comment's text, readers' names or email addresses, passwords or the values of settings. The titles of items do travel, including those of private, scheduled, trashed and restored items, to the endpoints that ask for those events.

Endpoints, waiting events and the log are kept in Junction's own tables. Removing the plugin's data deletes them.

## The other direction

To let an app write to your site, use Teme's own [management API](https://github.com/temecms/teme/blob/main/docs/guides/developers/outside/management-api.md); Junction isn't needed for that.

## Support

Report a problem on [GitHub](https://github.com/Krafty-Sprouts-Media-LLC/junction/issues). What is planned next is in [ROADMAP.md](ROADMAP.md).

## Licence

GPL-2.0-or-later. Made by [Krafty Sprouts Media, LLC](https://kraftysprouts.com).
