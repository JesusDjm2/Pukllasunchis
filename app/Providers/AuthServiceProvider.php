<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        //
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        // Seguimiento de Egresados: admin y super-admin tienen todas sus capacidades por su rol, sin escribir
        // permisos en esos roles (los roles existentes del sistema no se modifican). Solo aplica a los permisos
        // «seguimiento-egresados.*»; para cualquier otra habilidad devuelve null y decide Spatie como siempre.
        Gate::before(function (User $user, string $ability) {
            if (str_starts_with($ability, 'seguimiento-egresados.') && $user->hasAnyRole(['admin', 'super-admin'])) {
                return true;
            }

            return null;
        });
    }
}
