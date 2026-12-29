<?php

namespace Tests\Concerns;

use Illuminate\Testing\TestResponse;

/**
 * Livewire::test() skips the persistent middleware. These helpers post to the real update address with the
 * snapshot of a rendered page, as the browser does.
 */
trait PostsLivewireUpdates
{
    protected function snapshotOf(TestResponse $page, string $component): string
    {
        preg_match_all('/wire:snapshot="([^"]+)"/', $page->getContent(), $matches);

        foreach ($matches[1] as $encoded) {
            $snapshot = html_entity_decode($encoded, ENT_QUOTES);

            if (json_decode($snapshot, true)['memo']['name'] === $component) {
                return $snapshot;
            }
        }

        $this->fail("The page contains no [{$component}] component.");
    }

    /**
     * @param  list<mixed>  $parameters
     */
    protected function callLivewire(string $snapshot, string $method, array $parameters = []): TestResponse
    {
        // In production every request starts with a new Livewire. Here it would remember checks that already ran.
        app('livewire')->flushState();

        return $this->withHeaders(['X-Livewire' => '1'])->postJson(app('livewire')->getUpdateUri(), [
            '_token' => csrf_token(),
            'components' => [[
                'snapshot' => $snapshot,
                'updates' => [],
                'calls' => [['method' => $method, 'params' => $parameters, 'metadata' => []]],
            ]],
        ]);
    }
}
