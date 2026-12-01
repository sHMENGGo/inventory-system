<div class="overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-sm">
    <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 dark:border-slate-700 px-5 py-4">
        <div>
            <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Inventory catalogue</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 dark:text-slate-500"><?= ($q ?? '') !== '' ? 'Search results for "' . esc($q) . '"' : 'Stock on hand for every item.' ?></p>
        </div>
        <span class="ml-auto rounded-full bg-slate-100 dark:bg-slate-800 px-2.5 py-1 text-xs font-semibold text-slate-600 dark:text-slate-400 dark:text-slate-500">
            <?= esc(count($items)) ?> <?= count($items) === 1 ? 'item' : 'items' ?>
        </span>
    </div>

    <?php if ($items === []): ?>
        <div class="flex flex-col items-center gap-2 px-5 py-12 text-center">
            <span class="flex size-12 items-center justify-center rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-400 dark:text-slate-500">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-6">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 7.5-9-5.25L3 7.5m18 0-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9"/>
                </svg>
            </span>
            <p class="text-sm font-medium text-slate-600 dark:text-slate-400 dark:text-slate-500"><?= ($q ?? '') !== '' ? 'No items match your search' : 'No items found' ?></p>
            <?php if (($q ?? '') !== ''): ?>
                <a class="text-sm font-semibold text-teal-700 hover:text-teal-800" href="<?= site_url('items') ?>" data-clear-search>Clear search</a>
            <?php elseif (auth_is_admin()): ?>
                <a class="text-sm font-semibold text-teal-700 hover:text-teal-800" href="<?= site_url('items/new') ?>">Add the first item</a>
            <?php endif ?>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
                <thead class="bg-slate-50/80 dark:bg-slate-800/80">
                    <tr>
                        <th class="whitespace-nowrap px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400 dark:text-slate-500">Item</th>
                        <th class="hidden whitespace-nowrap px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400 dark:text-slate-500 md:table-cell">Description</th>
                        <th class="whitespace-nowrap px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400 dark:text-slate-500">Stock</th>
                        <?php if (auth_is_admin()): ?>
                            <th class="px-5 py-3"><span class="sr-only">Actions</span></th>
                        <?php endif ?>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    <?php foreach ($items as $item): ?>
                        <tr class="cursor-pointer transition hover:bg-slate-50 dark:hover:bg-slate-800/60 dark:bg-slate-800/50" data-href="<?= esc(site_url('items/' . $item['id']), 'attr') ?>">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    <img src="<?= esc(item_image_url($item)) ?>" alt="" loading="lazy"
                                        class="size-11 flex-none rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 object-cover">
                                    <div class="min-w-0">
                                        <a class="text-sm font-semibold text-slate-900 dark:text-slate-100 hover:text-teal-700" href="<?= site_url('items/' . $item['id']) ?>"><?= esc($item['name']) ?></a>
                                        <div class="mt-0.5 line-clamp-2 text-xs text-slate-500 dark:text-slate-400 dark:text-slate-500 md:hidden"><?= esc($item['description'] ?? '') ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="hidden max-w-md px-5 py-3.5 text-sm text-slate-500 dark:text-slate-400 dark:text-slate-500 md:table-cell">
                                <div class="line-clamp-2"><?= esc($item['description'] ?? '') ?></div>
                            </td>
                            <td class="px-5 py-3.5 text-sm">
                                <?= stock_badge($item['stock']) ?>
                            </td>
                            <?php if (auth_is_admin()): ?>
                                <td class="px-5 py-3.5 text-sm">
                                    <div class="flex flex-wrap items-center justify-end gap-2">
                                        <a class="inline-flex items-center justify-center rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 py-1.5 text-xs font-semibold text-slate-700 dark:text-slate-300 shadow-sm transition hover:bg-slate-50 dark:hover:bg-slate-800/60 dark:bg-slate-800/50"
                                            href="<?= site_url('items/' . $item['id'] . '/edit') ?>">Edit</a>
                                        <?= form_open('items/' . $item['id'] . '/delete', [
                                            'class'    => 'm-0 inline',
                                            'onsubmit' => "return confirm('Delete this item?')",
                                        ]) ?>
                                            <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:bg-rose-700">
                                                Delete
                                            </button>
                                        <?= form_close() ?>
                                    </div>
                                </td>
                            <?php endif ?>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
</div>
