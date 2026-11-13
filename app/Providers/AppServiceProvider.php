<?php

namespace App\Providers;

use App\Models\ArquivoSincronizado;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->compartilharUltimaAtualizacao();
    }

    /**
     * Data da importação mais recente, exibida no rodapé de todas as páginas.
     */
    protected function compartilharUltimaAtualizacao(): void
    {
        View::composer(['layouts.app', 'layouts::app'], function (ViewContract $view): void {
            $importadoEm = Cache::remember('ultima-atualizacao-dados', now()->addMinutes(10), function (): ?string {
                return ArquivoSincronizado::query()->max('importado_em');
            });

            $view->with('ultimaAtualizacao', $importadoEm ? Date::parse($importadoEm) : null);
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
