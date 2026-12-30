<?php

/**
 * Junction's admin area as core calls it: endpoint forms and their checks,
 * the endpoint and log tables, row actions, and the overview.
 *
 * @package   KraftySprouts\Junction
 * @author    Krafty Sprouts Media, LLC
 * @copyright 2026 Krafty Sprouts Media, LLC
 * @license   GPL-2.0-or-later
 * @since     1.0.0
 */

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use KraftySprouts\Junction\Area\JunctionArea;
use KraftySprouts\Junction\Endpoints\SecretBox;
use KraftySprouts\Junction\Storage\DeliveryStore;
use KraftySprouts\Junction\Storage\EndpointStore;
use KraftySprouts\Junction\Storage\EventStore;
use KraftySprouts\Junction\Tests\Support\FakeDoors;
use KraftySprouts\Junction\Tests\Support\Junctions;
use Teme\Contracts\Admin\AreaContext;
use Teme\Contracts\Admin\TableQuery;
use Teme\Contracts\Content\WriteRefused;
use Teme\Testing\TemeTestCase;

uses(TemeTestCase::class);

beforeEach(function (): void {
    $this->plugin(junctionFolder())->enable();
    $this->jobs = FakeDoors::jobs();
    $this->area = new JunctionArea(
        new EndpointStore,
        new DeliveryStore,
        new EventStore,
        FakeDoors::settings(['endpoint_urls' => [Junctions::URL]]),
        $this->jobs,
    );
    $this->context = new AreaContext('1', 'en', 'UTC', ['manage']);
    $this->form = fn (array $overrides = []): array => [
        'name' => 'Make: new posts',
        'url' => Junctions::URL,
        'enabled' => true,
        'timeout' => 10,
        'events' => ['item.published'],
        'types' => [],
        'secret' => Junctions::SECRET,
        'send_test' => false,
        ...$overrides,
    ];
});

it('keeps a new endpoint\'s secret encrypted, and never hands it back to the form', function (): void {
    $saved = $this->area->save('endpoint', null, ($this->form)(), $this->context);

    $values = $this->area->values('endpoint', $saved->id, $this->context);
    expect($values['name'])->toBe('Make: new posts')
        ->and($values['send_test'])->toBeFalse()
        ->and(json_encode($values))->not->toContain(Junctions::SECRET)
        ->and(DB::table(EndpointStore::TABLE)->value('secret'))->not->toContain(Junctions::SECRET)
        ->and((new EndpointStore)->find($saved->id)->secret)->toBe(Junctions::SECRET);
});

it('shows dots for a saved secret, which keep it, and refuses dots mixed with letters', function (): void {
    $id = $this->area->save('endpoint', null, ($this->form)(), $this->context)->id;
    $shown = $this->area->values('endpoint', $id, $this->context)['secret'];

    expect($shown)->toBe(SecretBox::MASK);

    $this->area->save('endpoint', $id, ($this->form)(['secret' => $shown]), $this->context);
    expect((new EndpointStore)->find($id)->secret)->toBe(Junctions::SECRET)
        ->and(fn () => $this->area->save('endpoint', $id, ($this->form)(['secret' => $shown.'and-more-letters']), $this->context))->toThrow(WriteRefused::class, 'Clear')
        ->and(fn () => $this->area->save('endpoint', null, ($this->form)(['secret' => $shown]), $this->context))->toThrow(WriteRefused::class, 'signing secret')
        ->and((new EndpointStore)->find($id)->secret)->toBe(Junctions::SECRET);
});

it('keeps the saved secret when the box is left blank, and replaces it when one is typed', function (): void {
    $id = $this->area->save('endpoint', null, ($this->form)(), $this->context)->id;

    $this->area->save('endpoint', $id, ($this->form)(['name' => 'Renamed', 'secret' => '']), $this->context);
    expect((new EndpointStore)->find($id)->secret)->toBe(Junctions::SECRET);

    $this->area->save('endpoint', $id, ($this->form)(['secret' => 'another-made-up-secret-for-tests']), $this->context);
    expect((new EndpointStore)->find($id)->secret)->toBe('another-made-up-secret-for-tests');
});

it('refuses an endpoint with no signing secret, or a short one', function (string $secret): void {
    expect(fn () => $this->area->save('endpoint', null, ($this->form)(['secret' => $secret]), $this->context))
        ->toThrow(WriteRefused::class, '16 characters');

    expect(DB::table(EndpointStore::TABLE)->count())->toBe(0);
})->with(['blank' => '', 'short' => 'too-short']);

it('gives a copy no secret, and won\'t turn it on until it has one', function (): void {
    $endpoint = Junctions::endpoint();
    $this->area->act('endpoint', 'duplicate', [$endpoint->id], $this->context);
    $store = new EndpointStore;
    $copy = $store->find((string) DB::table(EndpointStore::TABLE)->where('id', '!=', $endpoint->id)->value('id'));

    expect($copy->secret)->toBe('')
        ->and($this->area->values('endpoint', $copy->id, $this->context)['secret'])->toBe('')
        ->and($copy->enabled)->toBeFalse()
        ->and(fn () => $this->area->act('endpoint', 'enable', [$copy->id], $this->context))->toThrow(WriteRefused::class, 'signing secret')
        ->and($store->find($copy->id)->enabled)->toBeFalse();
});

it('saves and reads an endpoint through Teme\'s own area, without showing the secret', function (): void {
    $plugin = $this->plugin(junctionFolder())->changeSettings(['endpoint_urls' => [Junctions::URL]]);

    $saved = $plugin->area()->save('endpoint', null, ($this->form)());

    expect(json_encode($plugin->area()->values('endpoint', $saved['id'])))->not->toContain(Junctions::SECRET)
        ->and($plugin->area()->rows('endpoint')['total'])->toBe(1)
        ->and((new EndpointStore)->find($saved['id'])->secret)->toBe(Junctions::SECRET);
});

it('refuses an address whose host was not agreed to', function (): void {
    $this->area->save('endpoint', null, ($this->form)(['url' => 'https://elsewhere.example.org/hook']), $this->context);
})->throws(WriteRefused::class, 'Settings tab');

it('refuses an address that is not https', function (): void {
    $this->area->save('endpoint', null, ($this->form)(['url' => 'http://hooks.example.com/junction-test']), $this->context);
})->throws(WriteRefused::class, 'https');

it('queues a test to the endpoint when asked on save', function (): void {
    $saved = $this->area->save('endpoint', null, ($this->form)(['send_test' => true]), $this->context);

    expect($this->jobs->queued)->toBe([['key' => 'send-test', 'payload' => ['endpoint' => $saved->id]]]);
});

it('lists endpoints with their state, and finds them by name', function (): void {
    Junctions::endpoint(['name' => 'Zapier digest']);
    $paused = Junctions::endpoint(['name' => 'n8n flow']);
    (new EndpointStore)->pause($paused->id);

    $page = $this->area->rows('endpoint', new TableQuery(1, 25, '', [], 'name', 'asc'), $this->context);
    expect($page->total)->toBe(2)
        ->and($page->rows[0]->cells['name']->value)->toBe('n8n flow')
        ->and($page->rows[0]->cells['state']->value)->toBe('Paused')
        ->and($page->rows[1]->cells['host']->value)->toBe(Junctions::HOST);

    $found = $this->area->rows('endpoint', new TableQuery(1, 25, 'digest', [], null, 'asc'), $this->context);
    expect($found->total)->toBe(1);
});

it('turns endpoints off and on, copies and deletes them', function (): void {
    $endpoint = Junctions::endpoint();
    $store = new EndpointStore;

    $this->area->act('endpoint', 'disable', [$endpoint->id], $this->context);
    expect($store->find($endpoint->id)->enabled)->toBeFalse();

    $this->area->act('endpoint', 'enable', [$endpoint->id], $this->context);
    expect($store->find($endpoint->id)->enabled)->toBeTrue();

    $this->area->act('endpoint', 'duplicate', [$endpoint->id], $this->context);
    expect(DB::table(EndpointStore::TABLE)->count())->toBe(2);

    $this->area->act('endpoint', 'delete', [$endpoint->id], $this->context);
    expect($store->find($endpoint->id))->toBeNull();
});

it('resends a delivery from its try, as a new delivery of the same event', function (): void {
    $endpoint = Junctions::endpoint();
    $store = new DeliveryStore;
    $delivery = $store->create($endpoint->id, 'item.published', 'event00000000000000000001', ['event' => 'item.published']);
    $store->recordAttempt($delivery, $endpoint->id, $endpoint->name, 'item.published', false, 500, null, 'oops', 12);
    $store->failed($delivery, 6);
    $attempt = (string) DB::table(DeliveryStore::ATTEMPTS)->value('id');

    $this->area->act('attempt', 'duplicate', [$attempt], $this->context);

    $new = DB::table(DeliveryStore::TABLE)->where('id', '!=', $delivery)->first();
    expect($new->status)->toBe('waiting')
        ->and($new->event_id)->toBe('event00000000000000000001')
        ->and($this->jobs->queued[0]['key'])->toBe('deliver');
});

it('shows a try with what was sent and what came back, and lists tries', function (): void {
    $endpoint = Junctions::endpoint();
    $store = new DeliveryStore;
    $delivery = $store->create($endpoint->id, 'junction.test', 'event00000000000000000002', ['event' => 'junction.test']);
    $store->recordAttempt($delivery, $endpoint->id, $endpoint->name, 'junction.test', true, 200, null, 'Accepted', 40);
    $attempt = (string) DB::table(DeliveryStore::ATTEMPTS)->value('id');

    $values = $this->area->values('attempt', $attempt, $this->context);
    expect($values['reply'])->toBe('Accepted')
        ->and($values['sent'])->toContain('junction.test')
        ->and($values['delivery'])->toBe($delivery);

    $page = $this->area->rows('attempt', new TableQuery(1, 50, '', [], null, 'desc'), $this->context);
    expect($page->rows[0]->cells['result']->value)->toBe('Delivered')
        ->and($page->rows[0]->cells['code']->value)->toBe(200);
});

it('refuses to change a try', function (): void {
    $this->area->save('attempt', '1', [], $this->context);
})->throws(WriteRefused::class);

it('answers the overview figures', function (): void {
    Junctions::endpoint();

    $figures = $this->area->figures('overview', '0', $this->context);

    expect($figures['endpoints']->value)->toBe(1)
        ->and($figures['waiting']->value)->toBe(0);
});
