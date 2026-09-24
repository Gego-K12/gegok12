<div class="bg-white rounded-lg border border-gray-200 p-6 hover:shadow-lg transition">
    <div class="flex items-center justify-between mb-4">
        <h3 class="text-lg font-semibold text-gray-900">Income & Expenses</h3>
        <a href="{{ url('/admin/income-expense') }}" class="text-blue-600 hover:text-blue-800 text-sm font-medium">
            View All <i class="fas fa-arrow-right ml-1"></i>
        </a>
    </div>

    <div class="grid grid-cols-2 gap-4">
        <div>
            <p class="text-gray-600 text-xs font-medium uppercase">This Month Income</p>
            <p class="text-2xl font-bold text-green-600 mt-1">₹0.00</p>
        </div>
        <div>
            <p class="text-gray-600 text-xs font-medium uppercase">This Month Expense</p>
            <p class="text-2xl font-bold text-red-600 mt-1">₹0.00</p>
        </div>
    </div>

    <div class="mt-4 pt-4 border-t border-gray-200">
        <p class="text-gray-600 text-xs font-medium uppercase">Net Balance</p>
        <p class="text-2xl font-bold text-blue-600 mt-1">₹0.00</p>
    </div>

    <div class="mt-4 flex gap-2">
        <a href="{{ url('/admin/income-expense/incomes') }}" class="flex-1 px-3 py-2 bg-green-50 text-green-700 rounded text-xs font-medium text-center hover:bg-green-100 transition">
            <i class="fas fa-plus mr-1"></i>Income
        </a>
        <a href="{{ url('/admin/income-expense/expenses') }}" class="flex-1 px-3 py-2 bg-red-50 text-red-700 rounded text-xs font-medium text-center hover:bg-red-100 transition">
            <i class="fas fa-plus mr-1"></i>Expense
        </a>
    </div>
</div>
