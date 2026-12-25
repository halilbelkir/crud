<?php

namespace crudPackage\Support;

use Illuminate\Support\Facades\Log;

class FrontCache
{
    public static function clear(): void
    {
        $url = config('crudPanel.front_cache.url');

        if (empty($url))
        {
            return;
        }

        $curl = curl_init($url);

        curl_setopt_array(
            $curl,
            [
                CURLOPT_NOBODY         => true,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_CONNECTTIMEOUT => config('crudPanel.front_cache.connect_timeout', 3),
                CURLOPT_TIMEOUT        => config('crudPanel.front_cache.timeout', 10),
            ]
        );

        if (curl_exec($curl) === false)
        {
            Log::warning('FrontCache: ' . curl_error($curl));
        }
    }
}
