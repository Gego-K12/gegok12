<?php

use Illuminate\Support\Facades\Route;
use Gegok12\IncomeExpense\Http\Controllers\Admin\IncomeExpenseController;

Route::prefix('admin')
    ->middleware(['web', 'auth', 'schooladmin', 'privilegeconditions'])
    ->group(function () {
        Route::get('/income-expense', [IncomeExpenseController::class, 'dashboard']);
        Route::get('/income-expense/incomes', [IncomeExpenseController::class, 'incomes']);
        Route::get('/income-expense/expenses', [IncomeExpenseController::class, 'expenses']);
        Route::get('/income-expense/reports', [IncomeExpenseController::class, 'reports']);

        Route::get('/income-expense/settings/income-categories', [IncomeExpenseController::class, 'incomeCategories']);
        Route::get('/income-expense/settings/expense-categories', [IncomeExpenseController::class, 'expenseCategories']);
        Route::get('/income-expense/settings/income-accounts', [IncomeExpenseController::class, 'incomeAccounts']);
        Route::get('/income-expense/settings/expense-accounts', [IncomeExpenseController::class, 'expenseAccounts']);

        Route::get('/income-expense/tools/bank-register', [IncomeExpenseController::class, 'bankRegister']);
        Route::get('/income-expense/tools/transfers', [IncomeExpenseController::class, 'transfers']);
        Route::get('/income-expense/tools/cheques', [IncomeExpenseController::class, 'cheques']);
        Route::get('/income-expense/tools/online-transfers', [IncomeExpenseController::class, 'onlineTransfers']);
        Route::get('/income-expense/tools/third-parties', [IncomeExpenseController::class, 'thirdParties']);
    });
