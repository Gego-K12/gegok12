<div class="space-y-4">
    <!-- Filters -->
    <div class="bg-white p-6 rounded-lg border border-gray-200">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">Report Filters</h3>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Date Range From</label>
                <input type="date" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Date Range To</label>
                <input type="date" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Category</label>
                <select class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option>All Categories</option>
                </select>
            </div>
        </div>
        <button class="mt-4 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition font-medium">
            <i class="fas fa-search mr-2"></i>Generate Report
        </button>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <p class="text-gray-600 text-sm font-medium">Total Income</p>
            <p class="text-3xl font-bold text-green-600 mt-2">₹0.00</p>
        </div>
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <p class="text-gray-600 text-sm font-medium">Total Expense</p>
            <p class="text-3xl font-bold text-red-600 mt-2">₹0.00</p>
        </div>
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <p class="text-gray-600 text-sm font-medium">Net Difference</p>
            <p class="text-3xl font-bold text-blue-600 mt-2">₹0.00</p>
        </div>
    </div>

    <!-- Report Table -->
    <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
        <div class="p-6 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900">Category-wise Summary</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-3 text-left text-sm font-semibold text-gray-700">Category</th>
                        <th class="px-6 py-3 text-right text-sm font-semibold text-gray-700">Income</th>
                        <th class="px-6 py-3 text-right text-sm font-semibold text-gray-700">Expense</th>
                        <th class="px-6 py-3 text-right text-sm font-semibold text-gray-700">Net</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <tr class="hover:bg-gray-50 transition">
                        <td colspan="4" class="px-6 py-8 text-center">
                            <div class="text-gray-500">
                                <i class="fas fa-chart-bar text-3xl mb-2"></i>
                                <p class="mt-2">No data available</p>
                                <p class="text-sm text-gray-400">Select date range and click "Generate Report"</p>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Export -->
    <div class="bg-white p-4 rounded-lg border border-gray-200 flex items-center gap-3">
        <button class="flex items-center gap-2 px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition">
            <i class="fas fa-download"></i>
            <span>Download PDF</span>
        </button>
        <button class="flex items-center gap-2 px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition">
            <i class="fas fa-file-excel"></i>
            <span>Download Excel</span>
        </button>
    </div>
</div>
