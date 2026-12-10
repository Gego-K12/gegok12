<div class="space-y-4">
    <!-- Toolbar -->
    <div class="flex items-center justify-between">
        <h2 class="text-2xl font-bold text-gray-900">{{ $usableFor === 'income' ? 'Income' : 'Expense' }} Accounts</h2>

        <div class="flex gap-2">
            <input type="text" placeholder="Search..." wire:model.live="search"
                   class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 w-56">
            <button wire:click="openForm()" class="flex items-center gap-2 px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition font-medium text-sm">
                <i class="fas fa-plus"></i>
                <span>Add Account</span>
            </button>
        </div>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-3 text-left text-sm font-semibold text-gray-700">Account Name</th>
                        <th class="px-6 py-3 text-left text-sm font-semibold text-gray-700">Type</th>
                        <th class="px-6 py-3 text-right text-sm font-semibold text-gray-700">Balance</th>
                        <th class="px-6 py-3 text-center text-sm font-semibold text-gray-700">Usable For</th>
                        <th class="px-6 py-3 text-center text-sm font-semibold text-gray-700">Status</th>
                        <th class="px-6 py-3 text-center text-sm font-semibold text-gray-700">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($accounts as $account)
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-6 py-3 text-sm text-gray-900 font-medium">
                                <div>{{ $account->name }}</div>
                                @if($account->account_number)
                                    <div class="text-xs text-gray-500">{{ $account->account_number }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-3 text-sm text-gray-600">
                                <span class="inline-flex items-center gap-1 px-2 py-1 rounded text-xs font-medium
                                           {{ $account->account_type === 'bank' ? 'bg-blue-100 text-blue-700' : 'bg-amber-100 text-amber-700' }}">
                                    <i class="fas {{ $account->account_type === 'bank' ? 'fa-building' : 'fa-wallet' }}"></i>
                                    {{ ucfirst($account->account_type) }}
                                </span>
                            </td>
                            <td class="px-6 py-3 text-right text-sm font-semibold text-gray-900">₹{{ number_format($account->currentBalance(), 2) }}</td>
                            <td class="px-6 py-3 text-center text-sm">
                                <span class="inline-flex items-center gap-1 px-2 py-1 rounded text-xs font-medium bg-gray-100 text-gray-700">
                                    {{ ucfirst($account->usable_for) }}
                                </span>
                            </td>
                            <td class="px-6 py-3 text-center">
                                <button wire:click="toggleActive({{ $account->id }})"
                                        class="inline-flex items-center gap-1 px-3 py-1 rounded text-sm font-medium transition
                                               {{ $account->is_active ? 'bg-green-100 text-green-700 hover:bg-green-200' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                                    <i class="fas {{ $account->is_active ? 'fa-check-circle' : 'fa-times-circle' }}"></i>
                                    {{ $account->is_active ? 'Active' : 'Inactive' }}
                                </button>
                            </td>
                            <td class="px-6 py-3 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    <button wire:click="edit({{ $account->id }})" class="px-3 py-1 text-blue-600 hover:bg-blue-50 rounded transition text-sm">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button wire:click="delete({{ $account->id }})" wire:confirm="Are you sure?" class="px-3 py-1 text-red-600 hover:bg-red-50 rounded transition text-sm">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center">
                                <div class="text-gray-500">
                                    <i class="fas fa-inbox text-3xl mb-2"></i>
                                    <p class="mt-2">No accounts found</p>
                                    <p class="text-sm text-gray-400">Click "Add Account" to create your first account</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($accounts->hasPages())
            <div class="px-6 py-4 border-t border-gray-200">
                {{ $accounts->links() }}
            </div>
        @endif
    </div>

    <!-- Form Modal -->
    @if($showForm)
        <div class="fixed inset-0 bg-black bg-opacity-50 z-40"></div>
        <div class="fixed top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 bg-white rounded-lg shadow-xl p-6 max-w-md w-full z-50 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900">
                    {{ $editingId ? 'Edit Account' : 'Add Account' }}
                </h3>
                <button wire:click="closeForm()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>

            <form wire:submit="save()" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Account Name *</label>
                    <input type="text" wire:model="name" placeholder="e.g., Main Bank Account"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    @error('name') <span class="text-red-600 text-xs">{{ $message }}</span> @enderror
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Type *</label>
                        <select wire:model="account_type" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="bank">Bank</option>
                            <option value="cash">Cash</option>
                        </select>
                        @error('account_type') <span class="text-red-600 text-xs">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Usable For *</label>
                        <select wire:model="usableForForm" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="income">Income</option>
                            <option value="expense">Expense</option>
                            <option value="both">Both</option>
                        </select>
                        @error('usableForForm') <span class="text-red-600 text-xs">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Account Number</label>
                    <input type="text" wire:model="account_number" placeholder="e.g., 1234567890"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    @error('account_number') <span class="text-red-600 text-xs">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Bank Name</label>
                    <input type="text" wire:model="bank_name" placeholder="e.g., State Bank of India"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    @error('bank_name') <span class="text-red-600 text-xs">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Opening Balance *</label>
                    <input type="number" step="0.01" wire:model="opening_balance" placeholder="0.00"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    @error('opening_balance') <span class="text-red-600 text-xs">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Opening Balance Date *</label>
                    <input type="date" wire:model="opening_balance_date"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    @error('opening_balance_date') <span class="text-red-600 text-xs">{{ $message }}</span> @enderror
                </div>

                <div class="flex items-center gap-2">
                    <input type="checkbox" wire:model="is_active" id="is_active" class="w-4 h-4 border-gray-300 rounded">
                    <label for="is_active" class="text-sm text-gray-700">Active</label>
                </div>

                <div class="flex gap-2 justify-end mt-6">
                    <button type="button" wire:click="closeForm()"
                            class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition font-medium">
                        Cancel
                    </button>
                    <button type="submit"
                            class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition font-medium">
                        {{ $editingId ? 'Update' : 'Save' }}
                    </button>
                </div>
            </form>
        </div>
    @endif
</div>
