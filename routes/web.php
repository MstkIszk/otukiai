<?php

use App\Http\Controllers\CounterpartyController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExcelImportController;
use App\Http\Controllers\FamilyEventController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

// ログイン認証（auth）が必要なルート群
Route::middleware('auth')->group(function () {

    // ログイン直後のダッシュボード（お付き合いリストへのリンク＋家族イベントリスト）
    Route::get('/', [DashboardController::class, 'index'])->name('home');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // お付き合いリスト（付き合い先一覧）
    Route::get('/counterparties', [CounterpartyController::class, 'index'])->name('counterparties.index');
    
    // ユーザープロフィール画面
    Route::get('/profile', [FamilyEventController::class, 'profile'])->name('profile');

    // 付き合い先管理（新規登録・編集）
    Route::prefix('counterparties')->name('counterparties.')->group(function () {
        Route::get('/create', [CounterpartyController::class, 'create'])->name('create');          // 新規登録画面表示
        Route::post('/', [CounterpartyController::class, 'store'])->name('store');                // 新規登録処理
        Route::get('/{counterparty}/edit', [CounterpartyController::class, 'edit'])->name('edit');  // 編集画面表示
        Route::put('/{counterparty}', [CounterpartyController::class, 'update'])->name('update');  // 更新処理
    });

    // Excel データ取り込み
    Route::prefix('import')->name('import.')->group(function () {
        Route::get('/excel', [ExcelImportController::class, 'create'])->name('excel.create'); // 取込画面表示
        Route::post('/excel', [ExcelImportController::class, 'store'])->name('excel.store');   // 取込実行処理
    });

    // やり取り履歴管理（一覧・登録・更新・削除）
    Route::prefix('transactions')->name('transactions.')->group(function () {
        Route::get('/', [TransactionController::class, 'index'])->name('index');                      // 一覧・登録・編集画面表示
        Route::post('/', [TransactionController::class, 'store'])->name('store');                    // 新規登録処理
        Route::put('/{transaction}', [TransactionController::class, 'update'])->name('update');       // 更新処理（相手先変更不可）
        Route::delete('/{transaction}', [TransactionController::class, 'destroy'])->name('destroy');  // 削除処理
    });

    //  やり取り一覧表のPDF作成
    Route::get('/dashboard/export-list', [DashboardController::class, 'exportList'])
        ->name('dashboard.export-list');

    // 家族イベント用（FamilyEventController を作成・使用している場合）
    Route::resource('family-events', FamilyEventController::class);
});

// Breeze 等の認証用ルート（ログイン・ログアウト・パスワードリセットなど）
require __DIR__.'/auth.php';
