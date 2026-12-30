<?php

return [

    /*
    |--------------------------------------------------------------------------
    | CR-017 — urednička mapa kataloških Lokacija
    |--------------------------------------------------------------------------
    |
    | Leaflet se učitava samo na formama kreiranja i izmjene Lokacije.
    | Javni detalj ne učitava mapu. Pločice i atribucija su konfigurabilni.
    | Podrazumijevani pružalac je OpenStreetMap, uz zvaničnu Tile Usage Policy.
    |
    */

    'tile_url' => env('KK_MAP_TILE_URL', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'),

    'attribution' => env(
        'KK_MAP_ATTRIBUTION',
        '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    ),

    'max_zoom' => (int) env('KK_MAP_MAX_ZOOM', 19),

    'default_lat' => (float) env('KK_MAP_DEFAULT_LAT', 42.4247),

    'default_lng' => (float) env('KK_MAP_DEFAULT_LNG', 18.7712),

    'default_zoom' => (int) env('KK_MAP_DEFAULT_ZOOM', 14),

];
