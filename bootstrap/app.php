<?php

use App\Http\Middleware\EnsureConnectAccess;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\UpdateUserLastSeen;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Session\TokenMismatchException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withSchedule(function (Schedule $schedule): void {
        $schedule->command('send:deadline-reminders')->dailyAt('08:00');
        $schedule->command('connect:send-reminders')->dailyAt('08:30');
        $schedule->command('private:send-personal-alarms')->everyFiveMinutes();
        $schedule->command('linkedin:publish-scheduled')->everyFiveMinutes();
    })
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->web(append: [
            UpdateUserLastSeen::class,
        ]);
        // Daftarkan alias middleware role di sini
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'connect.access' => EnsureConnectAccess::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (TokenMismatchException $e, $request) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'message' => 'Sesi Anda telah diperbarui secara otomatis. Silakan ulangi aksi Anda.',
                    'csrf_token' => csrf_token(),
                ], 419);
            }

            return redirect()->back()
                ->withInput($request->except('password', 'password_confirmation', '_token'))
                ->with('error', 'Sesi telah diperbarui otomatis. Silakan coba klik tombol sekali lagi.');
        });
    })->create();
