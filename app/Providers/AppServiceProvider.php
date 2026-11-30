<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Models\AmigoSecreto\Group;
use App\Models\User;
use App\Policies\AmigoSecreto\GroupPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use View;

class AppServiceProvider extends ServiceProvider
{
    private $totalVisitors = 0;
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind('App\Domain\Veiculo\Repositories\VeiculoRepositoryInterface', 'App\Infrastructure\Persistence\Eloquent\VeiculoRepository');
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('access-organizer', fn (User $user): bool => (bool) $user->is_organizer);
        Gate::define('access-super-admin', fn (User $user): bool => $user->is_organizer && $user->is_super_admin);
        Gate::policy(Group::class, GroupPolicy::class);

        RateLimiter::for('verified-participant-link', fn (Request $request) => Limit::perMinutes(10, 6)->by($request->ip())
            ->response(function (Request $request, array $headers) {
                $message = 'Muitas solicitações de e-mail nesta conexão. Aguarde alguns minutos e abra o convite novamente.';

                return $request->expectsJson()
                    ? response()->json(['message' => $message], 429, $headers)
                    : redirect()->route('participant.identity')->withErrors(['email' => $message])->withHeaders($headers);
            }));
        RateLimiter::for('verified-participant-whatsapp', fn (Request $request) => Limit::perMinutes(10, 6)->by($request->ip()));
        RateLimiter::for('verified-participant-code', fn (Request $request) => Limit::perMinute(8)->by($request->ip()));
        RateLimiter::for('participant-code', fn (Request $request) => Limit::perMinute(8)->by($request->ip()));
        RateLimiter::for('participant-recovery', fn (Request $request) => Limit::perMinutes(10, 4)->by($request->ip()));

        // total de visitantes únicos registrados
        // só executa se a tabela existir
        if (\Schema::hasTable('visitors')) {
            $this->totalVisitors = \DB::table('visitors')->count();
            view()->share('totalVisitors', $this->totalVisitors);
        }

         View::composer('layouts.amigo-secreto', function ($view) {
            $data = $view->getData();
            $group = $data['group'] ?? request()->route('group');
            $year = $data['selectedYear'] ?? ($group instanceof Group
                ? $group->eventYear()
                : Group::selectedYear(request()->query('year')));
            $user = request()->user();
            $canConsultAllGroups = $user?->can('access-super-admin') ?? false;
            $groups = $user?->is_organizer
                ? Group::viewableBy($user)->select('id', 'name', 'event_date', 'created_at')->orderBy('name')->get()
                : collect();
            $years = $groups->toBase()->map(fn (Group $group) => $group->eventYear())
                ->push(now()->year, $year)->unique()->sortDesc();

            $view->with([
                'selectedYear' => $year,
                'availableYears' => $years,
                'canConsultAllGroups' => $canConsultAllGroups,
                'allGroups' => $canConsultAllGroups
                    ? $groups->sortByDesc(fn (Group $group) => $group->eventYear())
                    : $groups->filter(fn (Group $group) => $group->eventYear() === $year),
            ]);
        });

        // compartilhar com todas as views
        view()->share('totalVisitors', $this->totalVisitors);
    }
}
