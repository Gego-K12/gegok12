<nav class="sticky top-0 z-50 bg-white border-b border-gray-200 shadow-sm mb-4">
    <!-- Horizontal navigation bar -->
    <div class="flex items-center gap-0 px-4">
        <!-- Dashboard -->
        <a href="{{ url('/admin/income-expense') }}"
           class="flex items-center whitespace-nowrap px-4 py-4 text-gray-700 hover:text-blue-600 border-b-4 transition {{ request()->is('admin/income-expense') && !request()->is('admin/income-expense/*') ? 'border-blue-600 text-blue-600 font-medium' : 'border-transparent hover:border-blue-600' }}">
            <i class="fas fa-chart-line"></i>
            <span class="ml-2">Dashboard</span>
        </a>

        <!-- Incomes -->
        <a href="{{ url('/admin/income-expense/incomes') }}"
           class="flex items-center whitespace-nowrap px-4 py-4 text-gray-700 hover:text-blue-600 border-b-4 transition {{ request()->is('admin/income-expense/incomes') ? 'border-blue-600 text-blue-600 font-medium' : 'border-transparent hover:border-blue-600' }}">
            <i class="fas fa-arrow-down text-green-600"></i>
            <span class="ml-2">Incomes</span>
        </a>

        <!-- Expenses -->
        <a href="{{ url('/admin/income-expense/expenses') }}"
           class="flex items-center whitespace-nowrap px-4 py-4 text-gray-700 hover:text-blue-600 border-b-4 transition {{ request()->is('admin/income-expense/expenses') ? 'border-blue-600 text-blue-600 font-medium' : 'border-transparent hover:border-blue-600' }}">
            <i class="fas fa-arrow-up text-red-600"></i>
            <span class="ml-2">Expenses</span>
        </a>

        <!-- Reports -->
        <a href="{{ url('/admin/income-expense/reports') }}"
           class="flex items-center whitespace-nowrap px-4 py-4 text-gray-700 hover:text-blue-600 border-b-4 transition {{ request()->is('admin/income-expense/reports') ? 'border-blue-600 text-blue-600 font-medium' : 'border-transparent hover:border-blue-600' }}">
            <i class="fas fa-file-chart-line"></i>
            <span class="ml-2">Reports</span>
        </a>

        <!-- Settings Dropdown -->
        <div class="relative" onmouseenter="this.querySelector('[data-dropdown]').style.display='block'" onmouseleave="this.querySelector('[data-dropdown]').style.display='none'">
            <button class="flex items-center whitespace-nowrap px-4 py-4 text-gray-700 border-b-4 hover:text-blue-600 hover:border-blue-600 transition {{ request()->is('admin/income-expense/settings/*') ? 'border-blue-600 text-blue-600 font-medium' : 'border-transparent' }}">
                <i class="fas fa-cog"></i>
                <span class="ml-2">Settings</span>
                <i class="fas fa-chevron-down ml-1 text-xs"></i>
            </button>
            <div data-dropdown style="display:none;" class="absolute left-0 top-full bg-white border border-gray-200 rounded shadow-lg py-1 min-w-56 z-50">
                <a href="{{ url('/admin/income-expense/settings/income-categories') }}" class="flex items-center px-4 py-2 text-gray-700 hover:bg-blue-50 hover:text-blue-600 text-sm">
                    <i class="fas fa-tag mr-2"></i>Income Categories
                </a>
                <a href="{{ url('/admin/income-expense/settings/expense-categories') }}" class="flex items-center px-4 py-2 text-gray-700 hover:bg-blue-50 hover:text-blue-600 text-sm">
                    <i class="fas fa-tag mr-2"></i>Expense Categories
                </a>
                <div class="border-t border-gray-100 my-1"></div>
                <a href="{{ url('/admin/income-expense/settings/income-accounts') }}" class="flex items-center px-4 py-2 text-gray-700 hover:bg-blue-50 hover:text-blue-600 text-sm">
                    <i class="fas fa-bank mr-2"></i>Income Accounts
                </a>
                <a href="{{ url('/admin/income-expense/settings/expense-accounts') }}" class="flex items-center px-4 py-2 text-gray-700 hover:bg-blue-50 hover:text-blue-600 text-sm">
                    <i class="fas fa-bank mr-2"></i>Expense Accounts
                </a>
            </div>
        </div>

        <!-- Tools Dropdown -->
        <div class="relative" onmouseenter="this.querySelector('[data-dropdown]').style.display='block'" onmouseleave="this.querySelector('[data-dropdown]').style.display='none'">
            <button class="flex items-center whitespace-nowrap px-4 py-4 text-gray-700 border-b-4 hover:text-blue-600 hover:border-blue-600 transition {{ request()->is('admin/income-expense/tools/*') ? 'border-blue-600 text-blue-600 font-medium' : 'border-transparent' }}">
                <i class="fas fa-toolbox"></i>
                <span class="ml-2">Tools</span>
                <i class="fas fa-chevron-down ml-1 text-xs"></i>
            </button>
            <div data-dropdown style="display:none;" class="absolute left-0 top-full bg-white border border-gray-200 rounded shadow-lg py-1 min-w-60 z-50">
                <a href="{{ url('/admin/income-expense/tools/bank-register') }}" class="flex items-center px-4 py-2 text-gray-700 hover:bg-blue-50 hover:text-blue-600 text-sm">
                    <i class="fas fa-book mr-2"></i>Bank Account Register
                </a>
                <a href="{{ url('/admin/income-expense/tools/transfers') }}" class="flex items-center px-4 py-2 text-gray-700 hover:bg-blue-50 hover:text-blue-600 text-sm">
                    <i class="fas fa-exchange-alt mr-2"></i>Bank In/Out Records
                </a>
                <a href="{{ url('/admin/income-expense/tools/cheques') }}" class="flex items-center px-4 py-2 text-gray-700 hover:bg-blue-50 hover:text-blue-600 text-sm">
                    <i class="fas fa-check-circle mr-2"></i>Cheques Given Record
                </a>
                <a href="{{ url('/admin/income-expense/tools/online-transfers') }}" class="flex items-center px-4 py-2 text-gray-700 hover:bg-blue-50 hover:text-blue-600 text-sm">
                    <i class="fas fa-wifi mr-2"></i>Online Transfers Register
                </a>
                <div class="border-t border-gray-100 my-1"></div>
                <a href="{{ url('/admin/income-expense/tools/third-parties') }}" class="flex items-center px-4 py-2 text-gray-700 hover:bg-blue-50 hover:text-blue-600 text-sm">
                    <i class="fas fa-users mr-2"></i>3rd Parties
                </a>
            </div>
        </div>
    </div>
</nav>
