<?php

namespace App\Providers;

use App\Services\QrService;
use Carbon\Carbon;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $dayNames = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
        $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];

        View::composer('*', function ($view) use ($dayNames, $monthNames) {
            $now = Carbon::now('Asia/Jakarta');
            $dateStr = $dayNames[$now->dayOfWeekIso - 1].', '.$now->day.' '.$monthNames[$now->month - 1].' '.$now->year;

            $view->with([
                'current_year' => $now->year,
                'current_date' => $dateStr,
            ]);
        });

        View::share([
            'app_name' => config('laatansa.app_name', 'Laatansa Monitoring'),
            'company_name' => config('laatansa.company_name', 'Laatansa Agung Digital Printing'),
        ]);

        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        if ($this->app->runningUnitTests()) {
            return;
        }

        try {
            QrService::syncQrCodesWithBaseUrl();
        } catch (\Throwable $e) {
            // Sinkronisasi QR Code dapat dicoba lagi pada request berikutnya.
        }
    }
}
