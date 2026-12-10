<div class="space-y-4">
    <!-- Heading -->
    <h2 class="text-2xl font-bold text-gray-900">Bank Account Register</h2>

    <!-- Select Account -->
    <div class="bg-white p-4 rounded-lg border border-gray-200">
        <label class="block text-sm font-medium text-gray-700 mb-2">Select Account</label>
        <select class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            <option>Choose an account...</option>
        </select>
    </div>

    <!-- Bank Register Table -->
    <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-3 text-left text-sm font-semibold text-gray-700">Date</th>
                        <th class="px-6 py-3 text-left text-sm font-semibold text-gray-700">Description</th>
                        <th class="px-6 py-3 text-right text-sm font-semibold text-gray-700">Debit</th>
                        <th class="px-6 py-3 text-right text-sm font-semibold text-gray-700">Credit</th>
                        <th class="px-6 py-3 text-right text-sm font-semibold text-gray-700">Balance</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <tr class="hover:bg-gray-50 transition">
                        <td colspan="5" class="px-6 py-8 text-center">
                            <div class="text-gray-500">
                                <i class="fas fa-inbox text-3xl mb-2"></i>
                                <p class="mt-2">Select an account to view transactions</p>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
