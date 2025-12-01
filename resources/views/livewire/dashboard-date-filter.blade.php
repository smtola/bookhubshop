<div class="mb-6 grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
    {{-- Predefined Range --}}
    <div>
        <label class="block text-sm font-medium text-gray-700">Date Range</label>
        <select wire:model="range" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
            <option value="today">Today</option>
            <option value="this_week">This Week</option>
            <option value="this_month">This Month</option>
            <option value="custom">Custom Range</option>
        </select>
    </div>

    {{-- Custom Start/End Date --}}
    @if($range === 'custom')
    <div>
        <label class="block text-sm font-medium text-gray-700">Start Date</label>
        <input type="date" wire:model="startDate" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700">End Date</label>
        <input type="date" wire:model="endDate" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
    </div>
    @endif

    {{-- Buttons --}}
    <div class="flex gap-2">
        <button type="button" wire:click="apply" class="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700">Apply</button>
        <button type="button" wire:click="resetFilter" class="inline-flex justify-center py-2 px-4 border border-gray-300 shadow-sm text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">Reset</button>
    </div>
</div>
