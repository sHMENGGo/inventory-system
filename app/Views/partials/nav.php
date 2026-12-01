<?php
$path = uri_string();

$navLink = static function (string $prefix) use ($path): string {
    $active = $prefix === '' ? $path === '' : str_starts_with($path, $prefix);

    return $active
        ? 'bg-white/10 text-white shadow-sm'
        : 'text-slate-300 hover:bg-white/5 hover:text-white';
};
?>

<nav class="sticky top-0 z-40 border-b border-white/10 bg-slate-950/95 backdrop-blur">
    <div class="mx-auto flex max-w-6xl items-center gap-3 px-4 py-3 sm:px-6">
        <a class="flex items-center gap-2.5" href="<?= site_url('/') ?>">
            <span class="flex size-9 items-center justify-center rounded-xl bg-gradient-to-br from-teal-300 to-emerald-500 text-slate-950 shadow-lg shadow-teal-500/20">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 7.5-9-5.25L3 7.5m18 0-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9"/>
                </svg>
            </span>
            <span class="text-base font-bold tracking-tight text-white">Inventory</span>
        </a>

        <?php if (auth_check()): ?>
            <div class="ml-4 hidden items-center gap-1 md:flex">
                <a class="rounded-lg px-3 py-2 text-sm font-medium transition <?= $navLink('requests') ?>"
                    href="<?= site_url('requests') ?>">Requests</a>
                <a class="rounded-lg px-3 py-2 text-sm font-medium transition <?= $navLink('items') ?>"
                    href="<?= site_url('items') ?>">Items</a>
                <?php if (auth_is_admin()): ?>
                    <a class="rounded-lg px-3 py-2 text-sm font-medium transition <?= $navLink('users') ?>"
                        href="<?= site_url('users') ?>">Users</a>
                <?php endif; ?>
            </div>

            <div class="ml-auto hidden items-center gap-3 md:flex">
                <button type="button" data-theme-toggle class="inline-flex size-9 items-center justify-center rounded-lg border border-white/10 bg-white/5 text-slate-200 transition hover:bg-white/10 hover:text-white" aria-label="Toggle dark mode">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-5 dark:hidden"><path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.72 9.72 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z"/></svg>
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="hidden size-5 dark:block"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z"/></svg>
                </button>
                <div class="text-right">
                    <div class="text-sm font-semibold leading-tight text-white"><?= esc(auth_user()['name']) ?></div>
                    <div class="text-xs text-slate-400 dark:text-slate-500"><?= auth_is_admin() ? 'Administrator' : 'Member' ?></div>
                </div>
                <?= form_open('logout', ['class' => 'm-0']) ?>
                    <button type="submit" class="rounded-lg border border-white/10 bg-white/5 px-3 py-2 text-sm font-medium text-slate-200 transition hover:border-white/20 hover:bg-white/10 hover:text-white">
                        Log out
                    </button>
                <?= form_close() ?>
            </div>

            <div class="ml-auto flex items-center gap-2 md:hidden">
                <button type="button" data-theme-toggle class="inline-flex size-9 items-center justify-center rounded-lg border border-white/10 bg-white/5 text-slate-200 transition hover:bg-white/10 hover:text-white" aria-label="Toggle dark mode">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-5 dark:hidden"><path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.72 9.72 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z"/></svg>
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="hidden size-5 dark:block"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z"/></svg>
                </button>
            <details class="relative">
                <summary class="flex cursor-pointer list-none items-center gap-2 rounded-xl border border-white/10 bg-white/5 px-3 py-2 text-sm font-medium text-slate-200 transition hover:bg-white/10 [&::-webkit-details-marker]:hidden">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/>
                    </svg>
                    Menu
                </summary>

                <div class="absolute right-0 z-50 mt-2 w-64 rounded-2xl border border-white/10 bg-slate-900 p-2 shadow-2xl">
                    <div class="px-3 py-2">
                        <div class="text-sm font-semibold text-white"><?= esc(auth_user()['name']) ?></div>
                        <div class="text-xs text-slate-400 dark:text-slate-500"><?= auth_is_admin() ? 'Administrator' : 'Member' ?></div>
                    </div>

                    <div class="flex flex-col gap-0.5">
                        <a class="rounded-lg px-3 py-2 text-sm font-medium transition <?= $navLink('requests') ?>"
                            href="<?= site_url('requests') ?>">Requests</a>
                        <a class="rounded-lg px-3 py-2 text-sm font-medium transition <?= $navLink('items') ?>"
                            href="<?= site_url('items') ?>">Items</a>
                        <?php if (auth_is_admin()): ?>
                            <a class="rounded-lg px-3 py-2 text-sm font-medium transition <?= $navLink('users') ?>"
                                href="<?= site_url('users') ?>">Users</a>
                        <?php endif; ?>
                    </div>

                    <div class="mt-1 border-t border-white/10 pt-1">
                        <?= form_open('logout', ['class' => 'm-0']) ?>
                            <button type="submit" class="w-full rounded-lg px-3 py-2 text-left text-sm font-medium text-slate-300 transition hover:bg-white/5 hover:text-white">
                                Log out
                            </button>
                        <?= form_close() ?>
                    </div>
                </div>
            </details>
            </div>
        <?php else: ?>
            <div class="ml-auto flex items-center gap-2">
                <button type="button" data-theme-toggle class="inline-flex size-9 items-center justify-center rounded-lg border border-white/10 bg-white/5 text-slate-200 transition hover:bg-white/10 hover:text-white" aria-label="Toggle dark mode">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-5 dark:hidden"><path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.72 9.72 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z"/></svg>
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="hidden size-5 dark:block"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z"/></svg>
                </button>
                <a class="rounded-lg px-3 py-2 text-sm font-medium text-slate-300 transition hover:bg-white/5 hover:text-white"
                    href="<?= site_url('login') ?>">Log in</a>
                <a class="rounded-lg bg-white px-3.5 py-2 text-sm font-semibold text-slate-900 shadow-sm transition hover:bg-slate-100"
                    href="<?= site_url('register') ?>">Register</a>
            </div>
        <?php endif; ?>
    </div>
</nav>
