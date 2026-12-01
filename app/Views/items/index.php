<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>Items<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-teal-700">Catalogue</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 sm:text-3xl">Items</h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400 dark:text-slate-500">Browse available stock and manage the catalogue.</p>
    </div>

    <div class="flex flex-wrap gap-2">
        <a class="inline-flex flex-1 items-center justify-center rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-800 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2 sm:flex-none"
            href="<?= site_url('requests/new') ?>">New request</a>
        <?php if (auth_is_admin()): ?>
            <a class="inline-flex flex-1 items-center justify-center rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-4 py-2.5 text-sm font-semibold text-slate-700 dark:text-slate-300 shadow-sm transition hover:bg-slate-50 dark:hover:bg-slate-800/60 dark:bg-slate-800/50 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2 sm:flex-none"
                href="<?= site_url('items/new') ?>">New item</a>
        <?php endif ?>
    </div>
</div>

<form action="<?= site_url('items') ?>" method="get" id="items-search" class="mb-5">
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
        <div class="relative flex-1">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-slate-400 dark:text-slate-500">
                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/>
            </svg>
            <input type="search" name="q" id="items-search-input" value="<?= esc($q ?? '') ?>" placeholder="Search items by name or description..."
                autocomplete="off"
                class="block w-full rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 py-2.5 pl-10 pr-3.5 text-sm text-slate-900 dark:text-slate-100 shadow-sm outline-none transition focus:border-teal-600 focus:ring-4 focus:ring-teal-500/10">
        </div>
        <div class="flex gap-2">
            <button type="submit" class="inline-flex flex-1 items-center justify-center rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-800 sm:flex-none">Search</button>
            <a href="<?= site_url('items') ?>" id="items-search-clear"
                class="inline-flex flex-1 items-center justify-center rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-4 py-2.5 text-sm font-semibold text-slate-700 dark:text-slate-300 shadow-sm transition hover:bg-slate-50 dark:hover:bg-slate-800/60 dark:bg-slate-800/50 sm:flex-none <?= ($q ?? '') === '' ? 'hidden' : '' ?>">Clear</a>
        </div>
    </div>
</form>

<div id="items-results" aria-live="polite">
    <?= $this->include('items/_results') ?>
</div>

<script>
(() => {
    const form = document.getElementById('items-search');
    const input = document.getElementById('items-search-input');
    const clear = document.getElementById('items-search-clear');
    const results = document.getElementById('items-results');
    let timer = null;
    let inflight = null;

    // Swap only the results card for the server's answer; the page itself
    // never reloads, and the URL stays in sync for bookmarking/back.
    async function search() {
        const url = '<?= site_url('items') ?>?q=' + encodeURIComponent(input.value.trim()) + '&ajax=1';

        if (inflight) inflight.abort();
        inflight = new AbortController();

        results.setAttribute('aria-busy', 'true');
        results.classList.add('opacity-60', 'transition', 'duration-150');

        try {
            const response = await fetch(url, { signal: inflight.signal, headers: { 'X-Requested-With': 'fetch' } });
            if (!response.ok) return;

            results.innerHTML = await response.text();
            history.replaceState(null, '', url.replace('&ajax=1', ''));
        } catch (error) {
            if (error.name !== 'AbortError') console.error(error);
        } finally {
            results.removeAttribute('aria-busy');
            results.classList.remove('opacity-60');
        }
    }

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        clearTimeout(timer);
        search();
    });

    // Debounced live search as the visitor types.
    input.addEventListener('input', () => {
        clearTimeout(timer);
        clear.classList.toggle('hidden', input.value.trim() === '');
        timer = setTimeout(search, 300);
    });

    function reset() {
        clearTimeout(timer);
        input.value = '';
        clear.classList.add('hidden');
        search();
    }

    clear.addEventListener('click', (event) => { event.preventDefault(); reset(); });

    results.addEventListener('click', (event) => {
        const link = event.target.closest('[data-clear-search]');
        if (link) { event.preventDefault(); reset(); return; }

        // Whole row opens the item detail page, unless a control inside it
        // was the actual target (Edit, Delete, the name link itself...).
        const row = event.target.closest('tr[data-href]');
        if (row && ! event.target.closest('a, button, input, label, form')) {
            window.location.href = row.dataset.href;
        }
    });
})();
</script>
<?= $this->endSection() ?>
