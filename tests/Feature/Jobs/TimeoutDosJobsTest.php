<?php

/**
 * Se um job puder rodar por mais tempo que o `retry_after` da fila, outro worker
 * pega o mesmo job enquanto o primeiro ainda está rodando.
 */
it('finishes every job before the queue considers it abandoned', function (string $job) {
    $timeout = (new ReflectionClass($job))->getDefaultProperties()['timeout'] ?? null;

    expect($timeout)->toBeInt()
        ->and($timeout)->toBeLessThan(config('queue.connections.database.retry_after'));
})->with(fn (): array => collect(glob(dirname(__DIR__, 3).'/app/Jobs/*.php'))
    ->mapWithKeys(fn (string $arquivo): array => [basename($arquivo, '.php') => 'App\\Jobs\\'.basename($arquivo, '.php')])
    ->all());
