<?php

namespace App\Providers;

use App\Mail\DemoTransport;
use App\Models\User;
use App\Services\AuditLogger;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // 操作者の指定を、オブザーバーからも参照できるように共有する
        $this->app->scoped(AuditLogger::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureDemo();
    }

    private function configureDemo(): void
    {
        Mail::extend('demo', fn (): DemoTransport => new DemoTransport);

        // 設定の誤りで実際に送ってしまわないよう、デモ環境では送信方法を固定する
        if (config('app.demo')) {
            config(['mail.default' => 'demo']);
        }

        // デモ環境でなければ、画面があることも知らせない
        Gate::define('view-demo-mails', fn (User $user): Response => config('app.demo')
            ? Response::allow()
            : Response::denyAsNotFound());
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            // デモ環境だけは、毎晩の作り直しのために許可する
            app()->isProduction() && ! config('app.demo'),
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
