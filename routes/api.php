<?php

use App\Http\Controllers\Api\ApiController;
use App\Http\Middleware\ApiTenant;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('licenses/check', [ApiController::class, 'licenseCheck'])->middleware('throttle:30,1');

    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
        $t = fn (string $scope, string $permission) => ApiTenant::class.":$scope,$permission";

        Route::get('me', [ApiController::class, 'me'])->middleware(ApiTenant::class);
        Route::get('profiles', [ApiController::class, 'profiles'])->middleware($t('profiles:read', 'profiles.view'));
        Route::get('profiles/{profile}', [ApiController::class, 'profile'])->middleware($t('profiles:read', 'profiles.view'));
        Route::post('profiles', [ApiController::class, 'createProfile'])->middleware($t('profiles:write', 'profiles.edit'));
        Route::patch('profiles/{profile}', [ApiController::class, 'updateProfile'])->middleware($t('profiles:write', 'profiles.edit'));
        Route::post('profiles/{profile}/publish', [ApiController::class, 'publishProfile'])->middleware($t('profiles:write', 'profiles.publish'));
        Route::delete('profiles/{profile}', [ApiController::class, 'deleteProfile'])->middleware($t('profiles:write', 'profiles.edit'));
        Route::get('analytics', [ApiController::class, 'analytics'])->middleware($t('analytics:read', 'analytics.view'));
        Route::post('events', [ApiController::class, 'track'])->middleware($t('events:write', 'profiles.edit'));
        Route::get('pages', [ApiController::class, 'pages'])->middleware($t('pages:read', 'content.manage'));
        Route::post('pages', [ApiController::class, 'createPage'])->middleware($t('pages:write', 'content.manage'));
        Route::get('media', [ApiController::class, 'media'])->middleware($t('media:read', 'media.manage'));
        Route::post('media', [ApiController::class, 'upload'])->middleware($t('media:write', 'media.manage'));
    });
});
