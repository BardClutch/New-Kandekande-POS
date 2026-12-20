<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $host = request()->getHost();
        $isLocalHost = in_array($host, ['localhost', '127.0.0.1', '::1'], true);

        // Paksa HTTPS dan matikan debug saat berjalan di domain hosting publik (produksi)
        if (!$this->app->runningInConsole() && !$isLocalHost) {
            config(['app.debug' => false]);
            \Illuminate\Support\Facades\URL::forceScheme('https');
        } elseif ($this->app->environment('production') && !$isLocalHost) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        \Illuminate\Support\Facades\View::composer(['layouts.app', 'dashboard'], function ($view) {
            if (\Illuminate\Support\Facades\Schema::hasTable('bahan_bakus') && \Illuminate\Support\Facades\Schema::hasTable('produks')) {
                $lowBahan = \App\Models\BahanBaku::whereColumn('jumlah_stok', '<=', 'stok_minimum')->get();
                $lowProduk = \App\Models\Produk::where(function ($q) {
                        $q->whereNull('tipe_produksi')->orWhere('tipe_produksi', '!=', 'Kustom');
                    })
                    ->whereColumn('stok_etalase', '<=', 'stok_minimum')
                    ->get();
                $view->with([
                    'globalLowStockBahan' => $lowBahan,
                    'globalLowStockProduk' => $lowProduk,
                    'globalLowStockCount' => $lowBahan->count() + $lowProduk->count(),
                ]);
            }
        });
    }
}
