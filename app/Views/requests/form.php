<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= $request === null ? 'New request' : 'Edit request' ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="mx-auto w-full max-w-3xl">
    <div class="mb-5">
        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-teal-700">Workflow</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 sm:text-3xl"><?= $request === null ? 'New request' : 'Edit request' ?></h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400 dark:text-slate-500">
            <?= $request === null
                ? 'Pick as many items as you need, set the quantity for each, then submit one request.'
                : 'Only the quantities can be changed while the request is pending.' ?>
        </p>
    </div>

    <div class="rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-6 shadow-sm sm:p-8">
        <?= form_open($action) ?>
            <?php if ($request === null): ?>
                <div>
                    <label for="item_search" class="mb-1.5 block text-sm font-semibold text-slate-700 dark:text-slate-300">Add items</label>

                    <?php if ($items === []): ?>
                        <div class="rounded-xl border border-dashed border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-800/50 px-4 py-8 text-center text-sm text-slate-500 dark:text-slate-400 dark:text-slate-500">
                            There are no items in the catalogue yet, so there is nothing to request.
                        </div>
                    <?php else: ?>
                    <div class="relative" id="item-picker">
                        <input type="text" id="item_search" autocomplete="off" placeholder="Search for an item to add..."
                            class="block w-full rounded-xl border border-slate-300 dark:border-slate-600 bg-slate-50/60 dark:bg-slate-800/60 px-3.5 py-2.5 pr-10 text-sm text-slate-900 dark:text-slate-100 shadow-sm outline-none transition focus:border-teal-600 focus:bg-white dark:focus:bg-slate-900 dark:bg-slate-900 focus:ring-4 focus:ring-teal-500/10">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="pointer-events-none absolute right-3 top-1/2 size-4 -translate-y-1/2 text-slate-400 dark:text-slate-500">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/>
                        </svg>

                        <div id="item-options" class="absolute z-20 mt-1 hidden max-h-72 w-full overflow-auto rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-1 shadow-lg">
                            <?php foreach ($items as $item): ?>
                                <button type="button"
                                    class="item-option flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm text-slate-700 dark:text-slate-300 hover:bg-teal-50 hover:text-teal-900"
                                    data-id="<?= esc($item['id']) ?>"
                                    data-search="<?= esc(strtolower($item['name'] . ' ' . ($item['description'] ?? '')), 'attr') ?>">
                                    <img src="<?= esc(item_image_url($item)) ?>" alt="" class="size-9 flex-none rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 object-cover">
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate font-medium"><?= esc($item['name']) ?></span>
                                        <span class="block text-xs text-slate-500 dark:text-slate-400 dark:text-slate-500"><?= esc($item['stock']) ?> in stock</span>
                                    </span>
                                    <span class="hidden shrink-0 text-xs font-semibold text-teal-700" data-add-label>Add</span>
                                </button>
                            <?php endforeach ?>
                            <div id="item-empty" class="hidden px-3 py-2 text-sm text-slate-500 dark:text-slate-400 dark:text-slate-500">No items match your search.</div>
                        </div>
                    </div>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400 dark:text-slate-500">Type to search, then click an item to add it to this request.</p>
                    <?= field_error('item_id') ?>
                    <?php endif ?>
                </div>

                <div class="mt-5">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-semibold text-slate-700 dark:text-slate-300">Items in this request</h2>
                        <span id="cart-summary" class="text-xs font-medium text-slate-500 dark:text-slate-400 dark:text-slate-500">No items yet</span>
                    </div>

                    <div class="mt-2 overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-700">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
                            <thead class="bg-slate-50/80 dark:bg-slate-800/80">
                                <tr>
                                    <th class="px-4 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400 dark:text-slate-500">Item</th>
                                    <th class="w-32 px-4 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400 dark:text-slate-500">Qty</th>
                                    <th class="px-4 py-2.5"><span class="sr-only">Remove</span></th>
                                </tr>
                            </thead>
                            <tbody id="cart" class="divide-y divide-slate-100 dark:divide-slate-800">
                                <tr id="cart-empty" class="hidden">
                                    <td colspan="3" class="px-4 py-8 text-center text-sm text-slate-500 dark:text-slate-400 dark:text-slate-500">
                                        No items added yet. Search above and click an item to add it.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <?= field_error('quantity') ?>
                </div>

                <script type="application/json" id="item-data"><?= json_encode(
                    array_map(
                        static fn (array $item): array => [
                            'id'         => (string) $item['id'],
                            'name'       => (string) $item['name'],
                            'stock'      => (int) $item['stock'],
                            'image_url'  => (string) ($item['image_url'] ?? ''),
                        ],
                        $items
                    ),
                    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
                ) ?></script>
            <?php else: ?>
                <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-700">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
                        <thead class="bg-slate-50/80 dark:bg-slate-800/80">
                            <tr>
                                <th class="px-4 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400 dark:text-slate-500">Item</th>
                                <th class="w-32 px-4 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400 dark:text-slate-500">Qty</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <?php foreach ($lines as $line): ?>
                                <tr>
                                    <td class="px-4 py-3">
                                        <input type="hidden" name="line_id[]" value="<?= esc($line['line_id']) ?>">
                                        <div class="flex items-center gap-3">
                                            <img src="<?= esc(item_image_url($line)) ?>" alt="" class="size-9 flex-none rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 object-cover">
                                            <div class="min-w-0">
                                                <div class="truncate text-sm font-semibold text-slate-900 dark:text-slate-100"><?= esc($line['item_name']) ?></div>
                                                <div class="text-xs text-slate-500 dark:text-slate-400 dark:text-slate-500"><?= esc($line['item_stock']) ?> in stock</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <input type="number" name="quantity[]" min="1" required value="<?= esc($line['quantity']) ?>"
                                            class="block w-full rounded-xl border border-slate-300 dark:border-slate-600 bg-slate-50/60 dark:bg-slate-800/60 px-3 py-2 text-sm text-slate-900 dark:text-slate-100 shadow-sm outline-none transition focus:border-teal-600 focus:bg-white dark:focus:bg-slate-900 dark:bg-slate-900 focus:ring-4 focus:ring-teal-500/10">
                                    </td>
                                </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
                <p class="mt-2 text-xs text-slate-500 dark:text-slate-400 dark:text-slate-500">The items themselves cannot be changed after a request is created.</p>
                <?= field_error('quantity') ?>
            <?php endif ?>

            <div class="mt-6 flex flex-col-reverse gap-2 border-t border-slate-200 dark:border-slate-700 pt-5 sm:flex-row sm:justify-end">
                <a class="inline-flex items-center justify-center rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-4 py-2.5 text-sm font-semibold text-slate-700 dark:text-slate-300 shadow-sm transition hover:bg-slate-50 dark:hover:bg-slate-800/60 dark:bg-slate-800/50"
                    href="<?= $request === null ? site_url('requests') : site_url('requests/' . $request['id']) ?>">Cancel</a>
                <button type="submit" id="request-submit"
                    class="inline-flex items-center justify-center rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-800 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2">
                    <?= $request === null ? 'Submit request' : 'Save changes' ?>
                </button>
            </div>
        <?= form_close() ?>
    </div>
</div>

<?php if ($request === null): ?>
<script>
(() => {
    const picker = document.getElementById('item-picker');
    if (!picker) return;

    const search = document.getElementById('item_search');
    const list = document.getElementById('item-options');
    const empty = document.getElementById('item-empty');
    const cart = document.getElementById('cart');
    const cartEmpty = document.getElementById('cart-empty');
    const summary = document.getElementById('cart-summary');
    const options = [...picker.querySelectorAll('.item-option')];
    const items = Object.fromEntries(JSON.parse(document.getElementById('item-data').textContent).map((item) => [item.id, item]));

    // Restore whatever was typed before a validation error bounced back.
    const oldIds = <?= json_encode(old('item_id', []), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const oldQty = <?= json_encode(old('quantity', []), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    function open() { list.classList.remove('hidden'); }
    function close() { list.classList.add('hidden'); }

    function filter() {
        const q = search.value.toLowerCase().trim();
        let visible = 0;

        options.forEach((btn) => {
            const item = items[btn.dataset.id];
            const match = q === ''
                || btn.dataset.search.includes(q)
                || item.name.toLowerCase().includes(q);
            btn.classList.toggle('hidden', !match);
            btn.classList.toggle('opacity-50', Boolean(cart.querySelector(`[data-item-id="${btn.dataset.id}"]`)));
            if (match) visible++;
        });

        empty.classList.toggle('hidden', visible !== 0);
    }

    function updateSummary() {
        const rows = [...cart.querySelectorAll('tr[data-item-id]')];
        cartEmpty.classList.toggle('hidden', rows.length !== 0);

        const units = rows.reduce((total, row) => total + (parseInt(row.querySelector('input[name="quantity[]"]').value, 10) || 0), 0);
        summary.textContent = rows.length === 0
            ? 'No items yet'
            : `${rows.length} ${rows.length === 1 ? 'item' : 'items'} · ${units} ${units === 1 ? 'unit' : 'units'}`;
    }

    function addRow(id, quantity) {
        const item = items[id];
        if (!item || cart.querySelector(`[data-item-id="${id}"]`)) return;

        const row = document.createElement('tr');
        row.dataset.itemId = id;
        row.innerHTML = `
            <td class="px-4 py-3">
                <input type="hidden" name="item_id[]" value="${id}">
                <div class="flex items-center gap-3">
                    <img alt="" class="size-9 flex-none rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 object-cover">
                    <div class="min-w-0">
                        <div class="truncate text-sm font-semibold text-slate-900 dark:text-slate-100"></div>
                        <div class="text-xs text-slate-500 dark:text-slate-400 dark:text-slate-500">${item.stock} in stock</div>
                    </div>
                </div>
            </td>
            <td class="px-4 py-3">
                <input type="number" name="quantity[]" min="1" required value="${quantity || 1}"
                    class="block w-full rounded-xl border border-slate-300 dark:border-slate-600 bg-slate-50/60 dark:bg-slate-800/60 px-3 py-2 text-sm text-slate-900 dark:text-slate-100 shadow-sm outline-none transition focus:border-teal-600 focus:bg-white dark:focus:bg-slate-900 dark:bg-slate-900 focus:ring-4 focus:ring-teal-500/10">
            </td>
            <td class="px-4 py-3 text-right">
                <button type="button" data-remove class="inline-flex size-8 items-center justify-center rounded-lg text-slate-400 dark:text-slate-500 transition hover:bg-rose-50 hover:text-rose-600" aria-label="Remove">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-4">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/>
                    </svg>
                </button>
            </td>`;

        // Names and URLs are set as properties, never spliced into HTML.
        row.querySelector('img').src = item.image_url || '<?= esc(base_url('images/item-placeholder.svg')) ?>';
        row.querySelector('.truncate').textContent = item.name;

        cart.appendChild(row);
        updateSummary();
    }

    if (Array.isArray(oldIds)) {
        oldIds.forEach((id, index) => addRow(id, Array.isArray(oldQty) ? oldQty[index] : 1));
    }

    search.addEventListener('focus', () => { filter(); open(); });
    search.addEventListener('input', () => { filter(); open(); });

    options.forEach((btn) => {
        btn.addEventListener('click', () => {
            addRow(btn.dataset.id, 1);
            search.value = '';
            filter();
            open();
        });
    });

    cart.addEventListener('click', (event) => {
        const remove = event.target.closest('[data-remove]');
        if (!remove) return;
        remove.closest('tr[data-item-id]').remove();
        updateSummary();
        filter();
    });

    cart.addEventListener('input', updateSummary);

    document.addEventListener('click', (event) => {
        if (!picker.contains(event.target)) close();
    });

    search.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') close();
    });

    updateSummary();
})();
</script>
<?php endif ?>
<?= $this->endSection() ?>
