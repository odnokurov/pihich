<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gyms', function (Blueprint $table) {
            $table->string('map_url', 1000)->nullable()->after('image_path');
        });

        $widgets = [
            'Алтайская' => 'https://yandex.ru/map-widget/v1/?ll=85.006201%2C56.479486&mode=search&ol=geo&ouri=ymapsbm1%3A%2F%2Fgeo%3Fdata%3DCgo3MTU0Nzk0NjY5Ej7QoNC-0YHRgdC40Y8sINCQ0LvRgtCw0LnRgdC60LDRjyDRg9C70LjRhtCwLCAxNTkvMyIKDS0DqkIV_-phQg%2C%2C&z=17.05',
            'Киевская' => 'https://yandex.ru/map-widget/v1/?ll=84.975388%2C56.457428&mode=search&ol=geo&ouri=ymapsbm1%3A%2F%2Fgeo%3Fdata%3DCgoyMTc0OTE4MDcyEjrQoNC-0YHRgdC40Y8sINCi0L7QvNGB0LosINCa0LjQtdCy0YHQutCw0Y8g0YPQu9C40YbQsCwgMTM5IgoNZvOpQhVo1GFC&z=17.05',
        ];

        foreach ($widgets as $name => $url) {
            DB::table('gyms')->where('name', $name)->whereNull('map_url')->update(['map_url' => $url]);
        }
    }

    public function down(): void
    {
        Schema::table('gyms', function (Blueprint $table) {
            $table->dropColumn('map_url');
        });
    }
};
