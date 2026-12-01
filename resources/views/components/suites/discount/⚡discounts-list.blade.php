<?php

declare(strict_types=1);

use App\Models\Suite\RoomDiscount as Discount;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Validation\Rule;
use Livewire\Component;
use TallStackUi\Traits\Interactions;

new class () extends Component {
    use Interactions;

    public bool $discountModal = false;

    public ?int $editingDiscountId = null;

    public ?int $deletingDiscountId = null;

    public string $code = '';

    public string $type = 'percentage';

    public string $value = '';

    public ?string $minimum_amount = null;

    public ?string $max_uses = null;

    public ?string $valid_from = null;

    public ?string $valid_until = null;

    public ?string $description = null;

    public bool $is_active = true;

    public function getDiscountsProperty(): EloquentCollection
    {
        return Discount::query()->latest()->get();
    }

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->discountModal = true;
    }

    public function openEditModal(int $id): void
    {
        $discount = Discount::query()->findOrFail($id);

        $this->resetValidation();
        $this->editingDiscountId = $discount->id;
        $this->code = $discount->code;
        $this->type = $discount->type;
        $this->value = (string) $discount->value;
        $this->minimum_amount = $discount->minimum_amount !== null ? (string) $discount->minimum_amount : null;
        $this->max_uses = $discount->max_uses !== null ? (string) $discount->max_uses : null;
        $this->valid_from = $discount->valid_from?->format('Y-m-d');
        $this->valid_until = $discount->valid_until?->format('Y-m-d');
        $this->description = $discount->description;
        $this->is_active = (bool) $discount->is_active;
        $this->discountModal = true;
    }

    public function saveDiscount(): void
    {
        $this->code = strtoupper(trim($this->code));
        $this->minimum_amount = filled($this->minimum_amount) ? trim((string) $this->minimum_amount) : null;
        $this->max_uses = filled($this->max_uses) ? trim((string) $this->max_uses) : null;
        $this->valid_from = filled($this->valid_from) ? $this->valid_from : null;
        $this->valid_until = filled($this->valid_until) ? $this->valid_until : null;
        $this->description = filled($this->description) ? trim($this->description) : null;

        $validated = $this->validate([
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('room_discounts', 'code')->ignore($this->editingDiscountId),
            ],
            'type' => ['required', Rule::in(['percentage', 'fixed'])],
            'value' => [
                'required',
                'numeric',
                'min:0',
                ...($this->type === 'percentage' ? ['max:100'] : []),
            ],
            'minimum_amount' => ['nullable', 'numeric', 'min:0'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'valid_from' => ['nullable', 'date'],
            'valid_until' => [
                'nullable',
                'date',
                ...($this->valid_from ? ['after_or_equal:valid_from'] : []),
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ]);

        $payload = [
            'code' => $validated['code'],
            'type' => $validated['type'],
            'value' => (float) $validated['value'],
            'minimum_amount' => $validated['minimum_amount'] !== null ? (float) $validated['minimum_amount'] : null,
            'max_uses' => $validated['max_uses'] !== null ? (int) $validated['max_uses'] : null,
            'valid_from' => $validated['valid_from'],
            'valid_until' => $validated['valid_until'],
            'description' => $validated['description'],
            'is_active' => (bool) $validated['is_active'],
        ];

        if ($this->editingDiscountId) {
            $discount = Discount::query()->findOrFail($this->editingDiscountId);
            $discount->update($payload);
            $message = "Discount '{$discount->code}' updated successfully.";
        } else {
            $discount = Discount::query()->create($payload);
            $message = "Discount '{$discount->code}' created successfully.";
        }

        $this->discountModal = false;
        $this->resetForm();
        $this->toast()->success('Success', $message)->send();
    }

    public function toggleStatus(int $id): void
    {
        $discount = Discount::query()->findOrFail($id);
        $discount->update(['is_active' => ! $discount->is_active]);

        $this->toast()->success(
            'Updated',
            "Discount '{$discount->code}' marked as ".($discount->is_active ? 'active' : 'inactive').'.'
        )->send();
    }

    public function confirmDelete(int $id): void
    {
        $discount = Discount::query()->findOrFail($id);
        $this->deletingDiscountId = $discount->id;

        $this->dialog()
            ->question('Delete Discount?', "Are you sure you want to delete promo code '{$discount->code}'?")
            ->confirm('Delete', 'deleteDiscount')
            ->cancel('Cancel')
            ->send();
    }

    public function deleteDiscount(): void
    {
        if (! $this->deletingDiscountId) {
            return;
        }

        $discount = Discount::query()->findOrFail($this->deletingDiscountId);
        $code = $discount->code;
        $discount->delete();

        $this->deletingDiscountId = null;
        $this->toast()->success('Deleted', "Discount '{$code}' deleted successfully.")->send();
    }

    private function resetForm(): void
    {
        $this->reset([
            'editingDiscountId',
            'code',
            'value',
            'minimum_amount',
            'max_uses',
            'valid_from',
            'valid_until',
            'description',
        ]);
        $this->type = 'percentage';
        $this->is_active = true;
        $this->resetValidation();
    }
};
?>

<div>
    <x-slot:heading>Discounts & Promo Codes</x-slot:heading>
    <x-slot:subheading>Manage booking discounts and promotions</x-slot:subheading>

    <div class="flex justify-end mb-5">
        <x-ts-button wire:click="openCreateModal">
            + New Discount
        </x-ts-button>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-stone-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-stone-50 border-b border-stone-200">
                    <tr>
                        @foreach(['Code', 'Type', 'Value', 'Min Amount', 'Uses', 'Validity', 'Status', 'Actions'] as $h)
                            <th class="px-4 py-3 text-left text-xs font-semibold text-stone-500 uppercase tracking-wide">{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-50">
                    @forelse($this->discounts as $discount)
                        <tr wire:key="discount-row-{{ $discount->id }}" class="hover:bg-stone-50/50 transition-colors">
                            <td class="px-4 py-4">
                                <span class="font-mono font-bold text-emerald-600">{{ $discount->code }}</span>
                                @if($discount->description)
                                    <p class="text-xs text-stone-400 mt-0.5 truncate max-w-[180px]">{{ $discount->description }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-4 capitalize text-stone-600">{{ $discount->type }}</td>
                            <td class="px-4 py-4 font-semibold text-stone-900">
                                {{ $discount->type === 'percentage' ? rtrim(rtrim((string) $discount->value, '0'), '.').'%' : '₱'.number_format((float) $discount->value, 2) }}
                            </td>
                            <td class="px-4 py-4 text-stone-500">{{ $discount->minimum_amount ? '₱'.number_format((float) $discount->minimum_amount, 2) : '—' }}</td>
                            <td class="px-4 py-4 text-stone-600">{{ $discount->used_count }} / {{ $discount->max_uses ?? '∞' }}</td>
                            <td class="px-4 py-4 text-stone-500 text-xs">
                                @if($discount->valid_from || $discount->valid_until)
                                    {{ $discount->valid_from?->format('M d, Y') ?? 'Any' }} — {{ $discount->valid_until?->format('M d, Y') ?? 'No expiry' }}
                                @else
                                    No expiry
                                @endif
                            </td>
                            <td class="px-4 py-4">
                                <button type="button" wire:click="toggleStatus({{ $discount->id }})"
                                        title="Click to toggle active status"
                                        class="px-2.5 py-1 rounded-lg text-xs font-semibold cursor-pointer transition-colors {{ $discount->is_active && $discount->isValidNow() ? 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200' : 'bg-stone-200 text-stone-600 hover:bg-stone-300' }}">
                                    {{ $discount->is_active && $discount->isValidNow() ? 'Active' : ($discount->is_active ? 'Expired / Limit Reached' : 'Inactive') }}
                                </button>
                            </td>
                            <td class="px-4 py-4">
                                <div class="flex items-center gap-1.5">
                                    <button type="button" wire:click="openEditModal({{ $discount->id }})"
                                            class="px-2.5 py-1.5 bg-emerald-100 hover:bg-emerald-200 text-emerald-700 text-xs font-medium rounded-lg transition-colors cursor-pointer">
                                        Edit
                                    </button>
                                    <button type="button" wire:click="confirmDelete({{ $discount->id }})"
                                            class="px-2.5 py-1.5 bg-red-100 hover:bg-red-200 text-red-700 text-xs font-medium rounded-lg transition-colors cursor-pointer">
                                        Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-16 text-center text-stone-400">
                                <div class="text-4xl mb-3">🏷️</div>
                                <p class="font-medium">No discounts yet</p>
                                <button type="button" wire:click="openCreateModal"
                                        class="mt-2 inline-block text-sm text-emerald-600 hover:underline cursor-pointer">
                                    Create your first discount →
                                </button>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-ts-modal title="{{ $editingDiscountId ? 'Edit Discount Code' : 'New Discount Code' }}" wire="discountModal" size="xl" center>
        <form wire:submit="saveDiscount" class="space-y-4">
            <div class="bg-white rounded-2xl p-5 border border-stone-100 space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-stone-700 mb-1.5">Promo Code * <span class="text-xs text-stone-400">(uppercase)</span></label>
                        <input type="text" wire:model="code" required placeholder="e.g. SUMMER20"
                               oninput="this.value = this.value.toUpperCase()"
                               class="w-full px-3 py-2.5 border border-stone-200 rounded-xl text-sm font-mono uppercase focus:outline-none focus:ring-2 focus:ring-emerald-500 @error('code') border-red-400 @enderror">
                        @error('code') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-stone-700 mb-1.5">Type *</label>
                        <select wire:model.live="type" class="w-full px-3 py-2.5 border border-stone-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 @error('type') border-red-400 @enderror">
                            <option value="percentage">Percentage (%)</option>
                            <option value="fixed">Fixed Amount (₱)</option>
                        </select>
                        @error('type') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-stone-700 mb-1.5">
                            {{ $type === 'percentage' ? 'Percentage (%) *' : 'Amount (₱) *' }}
                        </label>
                        <input type="number" wire:model="value" min="0" @if($type === 'percentage') max="100" @endif step="0.01" required
                               placeholder="{{ $type === 'percentage' ? 'e.g. 20 for 20%' : 'e.g. 500 for ₱500' }}"
                               class="w-full px-3 py-2.5 border border-stone-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 @error('value') border-red-400 @enderror">
                        @error('value') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-stone-700 mb-1.5">Minimum Booking Amount (₱)</label>
                        <input type="number" wire:model="minimum_amount" min="0" step="0.01" placeholder="Optional"
                               class="w-full px-3 py-2.5 border border-stone-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 @error('minimum_amount') border-red-400 @enderror">
                        @error('minimum_amount') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-stone-700 mb-1.5">Max Uses</label>
                        <input type="number" wire:model="max_uses" min="1" placeholder="Unlimited"
                               class="w-full px-3 py-2.5 border border-stone-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 @error('max_uses') border-red-400 @enderror">
                        @error('max_uses') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-stone-700 mb-1.5">Valid From</label>
                        <input type="date" wire:model="valid_from"
                               class="w-full px-3 py-2.5 border border-stone-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 @error('valid_from') border-red-400 @enderror">
                        @error('valid_from') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-stone-700 mb-1.5">Valid Until</label>
                        <input type="date" wire:model="valid_until"
                               class="w-full px-3 py-2.5 border border-stone-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 @error('valid_until') border-red-400 @enderror">
                        @error('valid_until') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-stone-700 mb-1.5">Description</label>
                    <input type="text" wire:model="description" placeholder="Internal note about this code"
                           class="w-full px-3 py-2.5 border border-stone-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 @error('description') border-red-400 @enderror">
                    @error('description') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <label class="flex items-center gap-2 cursor-pointer pt-1">
                    <input type="checkbox" wire:model="is_active" class="rounded border-stone-300 text-emerald-600 focus:ring-emerald-500">
                    <span class="text-sm font-medium text-stone-700">Active (usable immediately)</span>
                </label>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <button type="button" wire:click="$set('discountModal', false)"
                        class="px-5 py-2.5 border border-stone-200 text-stone-600 hover:bg-stone-50 rounded-xl text-sm font-medium transition-colors cursor-pointer">
                    Cancel
                </button>
                <button type="submit" wire:loading.attr="disabled" wire:target="saveDiscount"
                        class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-xl text-sm transition-colors shadow-sm disabled:opacity-60 cursor-pointer">
                    <span wire:loading.remove wire:target="saveDiscount">{{ $editingDiscountId ? 'Update Discount' : 'Create Discount' }}</span>
                    <span wire:loading wire:target="saveDiscount">Saving...</span>
                </button>
            </div>
        </form>
    </x-ts-modal>
</div>
