<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($item['name']) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="mx-auto w-full max-w-4xl">
    <div class="mb-5 flex flex-wrap items-center gap-3">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-teal-700">Catalogue</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 sm:text-3xl"><?= esc($item['name']) ?></h1>
        </div>

        <a class="ml-auto inline-flex items-center gap-1.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3.5 py-2 text-sm font-semibold text-slate-700 dark:text-slate-300 shadow-sm transition hover:bg-slate-50 dark:hover:bg-slate-800/60 dark:bg-slate-800/50"
            href="<?= site_url('items') ?>">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-4">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/>
            </svg>
            Back to items
        </a>

        <?php if (auth_is_admin()): ?>
            <a class="inline-flex items-center gap-1.5 rounded-xl bg-teal-700 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-800"
                href="<?= site_url('items/' . $item['id'] . '/edit') ?>">Edit item</a>
        <?php endif; ?>
    </div>

    <div class="overflow-hidden rounded-3xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-sm">
        <div class="grid gap-6 p-5 sm:p-8 md:grid-cols-[minmax(0,240px)_1fr] md:items-start">
            <div class="mx-auto w-full max-w-[240px] sm:max-w-[280px] md:mx-0 md:max-w-none">
                <button type="button" id="photo-enlarge"
                    class="group block w-full overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 focus:outline-none focus:ring-4 focus:ring-teal-500/20"
                    aria-label="Enlarge photo">
                    <img id="item-photo" src="<?= esc(item_image_url($item)) ?>" alt="<?= esc($item['name']) ?>"
                        class="max-h-56 w-full object-contain transition duration-300 group-hover:scale-[1.02] sm:max-h-64">
                </button>
            </div>

            <div class="flex min-w-0 flex-col">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <h2 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100 sm:text-2xl"><?= esc($item['name']) ?></h2>
                    <?= stock_badge($item['stock']) ?>
                </div>

                <p class="mt-4 text-sm leading-relaxed text-slate-600 dark:text-slate-400 dark:text-slate-500">
                    <?= $item['description'] !== null && $item['description'] !== '' ? esc($item['description']) : '<span class="text-slate-400 dark:text-slate-500">No description has been added for this item yet.</span>' ?>
                </p>

                <dl class="mt-6 grid grid-cols-1 gap-4 border-t border-slate-200 dark:border-slate-700 pt-5 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400 dark:text-slate-500">Stock on hand</dt>
                        <dd class="mt-1 text-lg font-bold text-slate-900 dark:text-slate-100"><?= esc($item['stock']) ?> units</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400 dark:text-slate-500">Added</dt>
                        <dd class="mt-1 text-sm font-medium text-slate-700 dark:text-slate-300"><?= esc($item['created_at']) ?></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400 dark:text-slate-500">Last updated</dt>
                        <dd class="mt-1 text-sm font-medium text-slate-700 dark:text-slate-300"><?= esc($item['updated_at']) ?></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400 dark:text-slate-500">Item ID</dt>
                        <dd class="mt-1 font-mono text-xs text-slate-500 dark:text-slate-400 dark:text-slate-500"><?= esc($item['id']) ?></dd>
                    </div>
                </dl>

                <div class="mt-auto flex flex-col gap-2 pt-6 sm:flex-row sm:justify-end">
                    <a class="inline-flex items-center justify-center rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-4 py-2.5 text-sm font-semibold text-slate-700 dark:text-slate-300 shadow-sm transition hover:bg-slate-50 dark:hover:bg-slate-800/60 dark:bg-slate-800/50"
                        href="<?= site_url('items') ?>">Back to catalogue</a>
                    <a class="inline-flex items-center justify-center rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-800 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2"
                        href="<?= site_url('requests/new') ?>">Request this item</a>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="photo-lightbox" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/85 p-4 backdrop-blur-sm" role="dialog" aria-modal="true" aria-label="Enlarged photo">
    <figure class="max-h-full max-w-full">
        <img id="photo-lightbox-img" src="" alt="<?= esc($item['name']) ?>"
            class="max-h-[80vh] max-w-full rounded-2xl border border-white/10 object-contain shadow-2xl">
        <figcaption class="mt-3 text-center text-sm font-medium text-slate-200"><?= esc($item['name']) ?></figcaption>
    </figure>
    <button type="button" id="photo-lightbox-close"
        class="absolute right-4 top-4 inline-flex size-10 items-center justify-center rounded-full bg-white/10 text-white transition hover:bg-white/20"
        aria-label="Close">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/>
        </svg>
    </button>
</div>

<script>
(() => {
    const photo = document.getElementById('item-photo');
    const box = document.getElementById('photo-lightbox');
    const img = document.getElementById('photo-lightbox-img');
    const close = document.getElementById('photo-lightbox-close');

    function open() {
        img.src = photo.currentSrc || photo.src;
        box.classList.remove('hidden');
        box.classList.add('flex');
        close.focus();
    }

    function shut() {
        box.classList.add('hidden');
        box.classList.remove('flex');
    }

    document.getElementById('photo-enlarge').addEventListener('click', open);
    close.addEventListener('click', shut);
    box.addEventListener('click', (e) => { if (e.target === box) shut(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') shut(); });
})();
</script>
<?= $this->endSection() ?>
