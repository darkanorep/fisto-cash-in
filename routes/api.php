<?php

use App\Http\Controllers\AccountTitleController;
use App\Http\Controllers\ApproveController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BankController;
use App\Http\Controllers\ChargesController;
use App\Http\Controllers\ClearController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\EntryController;
use App\Http\Controllers\PendingUserController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SlipController;
use App\Http\Controllers\SubmitController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
//     return $request->user();
// });

//Authentication
Route::post('login', [AuthController::class, 'login']);

Route::group(['middleware' => 'auth:sanctum'], function() {

    //Admin Routes
    Route::group(['middleware' => 'admin'], function() {
        //Password Reset
        Route::patch('reset-password/{id}', [AuthController::class, 'resetPassword']);

        Route::group(['prefix' => 'admin'], function() {

            //TRUNCATE
            Route::delete('transactions/truncate', [TransactionController::class, 'truncate']);
            Route::delete('users/truncate', [UserController::class, 'truncate']);

            //Roles
            Route::resource('roles', RoleController::class);

            //Permissions
            Route::resource('permissions', PermissionController::class);

            //Users
            Route::resource('users', UserController::class);

            //Account Titles
            Route::post('account-titles/sync', [AccountTitleController::class, 'sync']);
            Route::resource('account-titles', AccountTitleController::class);

            //One Charging
            Route::post('charges/sync', [ChargesController::class, 'sync']);
            Route::resource('charges', ChargesController::class);

            //Customers
            Route::resource('customers', CustomerController::class);

            //Banks
            Route::resource('banks', BankController::class);

            //Entries
            Route::resource('entries', EntryController::class);

            //Pending Users
            Route::resource('pending-requests', PendingUserController::class);
            Route::patch('change-pass/{id_prefix_id_no}', [PendingUserController::class, 'changePassword']);
            Route::patch('reset/{id_prefix_id_no}', [PendingUserController::class, 'resetPassword']);
        });
    });

    //Dropdown
    Route::group(['prefix' => 'dropdown'], function () {
        Route::get('banks', [BankController::class, 'index']);
        Route::get('customers', [CustomerController::class, 'index']);
        Route::get('charges', [ChargesController::class, 'index']);
        Route::get('account-titles', [AccountTitleController::class, 'index']);
        Route::get('entries', [EntryController::class, 'index']);
    });

    //Transactions
    Route::post('transactions/return/{transaction}', [TransactionController::class, 'return']);
    Route::get('transactions/export', [TransactionController::class, 'export']);
    Route::delete('transactions/void/{transaction}', [TransactionController::class, 'void']);
    Route::resource('transactions', TransactionController::class)->only(['index', 'store', 'show', 'update']);
    Route::get('transactions-status-count', [TransactionController::class, 'statusCount']);

    //Tagging
    Route::get('tag-transactions', [TagController::class, 'index']);
    Route::post('tag-transaction', [TagController::class, 'action']);
    Route::get('tag-status-count', [TagController::class, 'statusCount']);

    //Approval
    Route::get('approve-transactions', [ApproveController::class, 'index']);
    Route::post('approve-transaction', [ApproveController::class, 'action']);
    Route::get('approve-status-count', [ApproveController::class, 'statusCount']);

    //Clearing
    Route::get('clear-transactions', [ClearController::class, 'index']);
    Route::post('clear-transaction', [ClearController::class, 'action']);
    Route::get('clear-status-count', [ClearController::class, 'statusCount']);

    //Submit (Non-Cash)
    Route::get('submit-transactions', [SubmitController::class, 'index']);
    Route::post('submit-transaction', [SubmitController::class, 'action']);
    Route::get('submit-status-count', [SubmitController::class, 'statusCount']);

    //Filing
    Route::get('file-transactions', [FileController::class, 'index']);
    Route::post('file-transaction', [FileController::class, 'action']);
    Route::get('file-status-count', [FileController::class, 'statusCount']);

    //Slip
    Route::get('remaining-slip-amount', [SlipController::class, 'getRemainingSlipAmount']);


    //Change Password
    Route::post('change-password', [AuthController::class, 'changePassword']);
    //Logout

    Route::patch('settings/{id}/toggle', [SettingController::class, 'toggle']);
    Route::resource('settings', SettingController::class)->only(['index', 'update']);

    Route::post('logout', [AuthController::class, 'logout']);
});

Route::middleware('api_key')->group(function () {
    Route::post('transactions/external', [TransactionController::class, 'store']);
});
