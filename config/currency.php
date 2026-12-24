<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Application currency
    |--------------------------------------------------------------------------
    |
    | Code, symbol and decimal places used when storing, calculating and
    | displaying money. Website catalog prices use display_decimals.
    |
    */

    'code' => env('APP_CURRENCY', 'EUR'),

    'symbol' => env('APP_CURRENCY_SYMBOL', '€'),

    'decimals' => (int) env('APP_CURRENCY_DECIMALS', 2),

    'display_decimals' => (int) env('APP_CURRENCY_DISPLAY_DECIMALS', 0),

];
