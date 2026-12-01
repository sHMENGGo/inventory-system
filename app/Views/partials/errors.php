<?php $errors = session('errors'); ?>
<?php $hasFlash = session()->getFlashdata('message') || session()->getFlashdata('error'); ?>

<?php if (is_array($errors) && $errors !== []): ?>
    <div id="toast-stack-errors" class="pointer-events-none fixed inset-x-0 <?= $hasFlash ? 'top-24' : 'top-4' ?> z-[60] flex flex-col items-center gap-2 px-4">
        <div data-toast class="pointer-events-auto flex w-fit max-w-[calc(100vw-2rem)] items-start gap-3 rounded-xl border border-red-200 bg-red-50/95 px-4 py-3 text-sm text-red-800 shadow-lg backdrop-blur transition duration-300 dark:border-red-800 dark:bg-red-950/90 dark:text-red-200">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="mt-0.5 size-5 flex-none text-red-600 dark:text-red-400">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z"/>
            </svg>
            <div class="min-w-0">
                <p class="font-semibold">Please fix the following:</p>
                <ul class="mt-1 list-inside list-disc space-y-0.5">
                    <?php foreach ($errors as $error): ?>
                        <li><?= esc($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>

    <script>
    (() => {
        const toasts = document.querySelectorAll('#toast-stack-errors [data-toast]');
        if (!toasts.length) return;
        setTimeout(() => {
            toasts.forEach((toast) => {
                toast.classList.add('opacity-0', '-translate-y-2');
                toast.addEventListener('transitionend', () => toast.remove(), { once: true });
            });
        }, 2000);
    })();
    </script>
<?php endif; ?>
