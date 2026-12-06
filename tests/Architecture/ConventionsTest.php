<?php

declare(strict_types=1);

arch('strict types in all app modules')
    ->expect('App\Modules')
    ->toUseStrictTypes();

arch('no debug helpers')
    ->expect(['dd', 'dump', 'ray', 'var_dump'])
    ->not->toBeUsed();

arch('env is never used outside config')
    ->expect('env')
    ->not->toBeUsed();

arch('contracts are interfaces')
    ->expect('App\Modules\*\Contracts')
    ->toBeInterfaces();

arch('controllers never use DB facade or Eloquent directly without Actions/Queries')
    ->expect('App\Modules\*\Http\Controllers')
    ->not->toUse('Illuminate\Support\Facades\DB');

arch('actions and queries never depend on HTTP Request or Response')
    ->expect(['App\Modules\*\Actions', 'App\Modules\*\Queries'])
    ->not->toUse([
        'Illuminate\Http\Request',
        'Illuminate\Http\Response',
        'Illuminate\Http\JsonResponse',
        'Illuminate\Http\RedirectResponse',
    ]);

arch('models extend Eloquent Model')
    ->expect('App\Modules\*\Models')
    ->toExtend('Illuminate\Database\Eloquent\Model');
