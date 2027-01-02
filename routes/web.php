<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DocumentItemController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TeamUserController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RollupController;
use App\Http\Controllers\SecurityController;
use App\Http\Controllers\StockSplitController;
use App\Http\Controllers\QuoteController;
use App\Http\Controllers\BalanceController;
use App\Http\Controllers\CollectionController;
use Illuminate\Http\Request;

// Welcome page (public)
Route::get('/', function () {
    return view('welcome');
});

// Authenticated application routes
Route::middleware('auth', 'verified')->group(function () {

    Route::get('/import', [\App\Http\Controllers\ImportController::class, 'index']);
    Route::post('/import', [\App\Http\Controllers\ImportController::class, 'store']);

    // Teams
    Route::resource('teams', TeamController::class);
    Route::resource('teams.memberships', TeamUserController::class);

    // Documents
    Route::resource('documents', DocumentController::class);
    Route::resource('documents.items', DocumentItemController::class);
    Route::post('/documents/toggle', [DocumentController::class, 'toggle'])->name('documents.toggle');
    Route::get('/documents/{document}/suggest-category', [DocumentItemController::class, 'suggestCategory'])->name('documents.items.suggest-category');
    Route::post('/documents/reconcile', [DocumentController::class, 'reconcile'])->name('documents.reconcile');

    // Categories
    Route::resource('categories', CategoryController::class);
    
    // Rollups
    Route::resource('rollups', RollupController::class);
    Route::prefix('rollups')->name('rollups.')->group(function () {
        Route::post('/', [RollupController::class, 'storeRoot'])->name('storeRoot');
        Route::post('/{parent}/children', [RollupController::class, 'storeChild'])->name('storeChild');
        Route::post('/{rollup}/categories', [RollupController::class, 'attachCategory'])->name('attachCategory');
        Route::delete('/{rollup}/categories/{category}', [RollupController::class, 'detachCategory'])->name('detachCategory');
    });

    // Securities
    Route::resource('securities', SecurityController::class);
    Route::resource('stock-splits', StockSplitController::class);
    Route::get('/quotes/import', [QuoteController::class, 'showImportForm'])->name('quotes.import');
    Route::post('/quotes/import', [QuoteController::class, 'import'])->name('quotes.import.process');
    Route::delete('/quotes/filtered', [QuoteController::class, 'destroyFiltered'])->name('quotes.destroy-filtered');
    Route::resource('quotes', QuoteController::class);

    Route::get('/balances', [BalanceController::class, 'index'])->name('balances.index');
//    Route::post('/balances/set-root', [BalanceController::class, 'setRoot'])->name('balances.setRoot');

    // Collections
    Route::resource('collections', CollectionController::class);

    // PROFILES
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');

    Route::get('/profile/recovery-codes', function () {
        $user = auth()->user();

        abort_unless($user->hasEnabledTwoFactorAuthentication(), 404);

        return view('profile.recovery-codes', [
            'codes' => $user->recoveryCodes(),
        ]);
    })
        ->middleware('password.confirm')
        ->name('profile.recovery-codes');

    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile/email/pending', [ProfileController::class, 'cancelEmailChange'])->name('profile.email.cancel');
    Route::post('/profile/email/resend', [ProfileController::class, 'resendEmailChange'])->middleware('throttle:3,1')->name('profile.email.resend');
    
    Route::get('/user/passkeys/sync-details', function (Request $request) {
        $user = $request->user();

        $handle = $user->getPasskeyUserHandle();

        return response()->json([
            'rpId' => config('passkeys.relying_party_id'),

            'userId' => rtrim(
                strtr(
                    base64_encode($handle),
                    '+/',
                    '-_'
                ),
                '='
            ),

            'name' => $user->getPasskeyUsername(),
            'displayName' => $user->getPasskeyDisplayName(),
        ]);
    })->name('passkeys.sync-details');
    
});

Route::get(
    '/profile/email/verify/{id}/{hash}',
    [ProfileController::class, 'verifyEmail']
)
    ->middleware(['auth', 'signed'])
    ->name('profile.email.verify');
    
require __DIR__.'/auth.php';
