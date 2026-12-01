<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= $item === null ? 'New item' : 'Edit item' ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="mx-auto w-full max-w-2xl">
    <div class="mb-5">
        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-teal-700">Catalogue</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 sm:text-3xl"><?= $item === null ? 'New item' : 'Edit item' ?></h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400 dark:text-slate-500"><?= $item === null ? 'Add a product to the inventory catalogue.' : 'Update the product details and stock level.' ?></p>
    </div>

    <div class="rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-6 shadow-sm sm:p-8">
        <?= form_open_multipart($action) ?>
            <div class="grid gap-4 sm:grid-cols-[1fr_140px]">
                <div>
                    <label for="name" class="mb-1.5 block text-sm font-semibold text-slate-700 dark:text-slate-300">Name</label>
                    <input type="text" id="name" name="name" value="<?= form_value('name', $item['name'] ?? '') ?>" required maxlength="100"
                        class="block w-full rounded-xl border border-slate-300 dark:border-slate-600 bg-slate-50/60 dark:bg-slate-800/60 px-3.5 py-2.5 text-sm text-slate-900 dark:text-slate-100 shadow-sm outline-none transition focus:border-teal-600 focus:bg-white dark:focus:bg-slate-900 dark:bg-slate-900 focus:ring-4 focus:ring-teal-500/10">
                    <?= field_error('name') ?>
                </div>

                <div>
                    <label for="stock" class="mb-1.5 block text-sm font-semibold text-slate-700 dark:text-slate-300">Stock</label>
                    <input type="number" id="stock" name="stock" value="<?= form_value('stock', $item['stock'] ?? 0) ?>" min="0" required
                        class="block w-full rounded-xl border border-slate-300 dark:border-slate-600 bg-slate-50/60 dark:bg-slate-800/60 px-3.5 py-2.5 text-sm text-slate-900 dark:text-slate-100 shadow-sm outline-none transition focus:border-teal-600 focus:bg-white dark:focus:bg-slate-900 dark:bg-slate-900 focus:ring-4 focus:ring-teal-500/10">
                    <?= field_error('stock') ?>
                </div>
            </div>

            <div class="mt-4">
                <label for="description" class="mb-1.5 block text-sm font-semibold text-slate-700 dark:text-slate-300">Description</label>
                <textarea id="description" name="description" rows="5" maxlength="1000"
                    class="block w-full rounded-xl border border-slate-300 dark:border-slate-600 bg-slate-50/60 dark:bg-slate-800/60 px-3.5 py-2.5 text-sm leading-relaxed text-slate-900 dark:text-slate-100 shadow-sm outline-none transition focus:border-teal-600 focus:bg-white dark:focus:bg-slate-900 dark:bg-slate-900 focus:ring-4 focus:ring-teal-500/10"><?= form_value('description', $item['description'] ?? '') ?></textarea>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400 dark:text-slate-500">Optional. Keep it short and useful for other users.</p>
                <?= field_error('description') ?>
            </div>

            <div class="mt-4">
                <label for="image" class="mb-1.5 block text-sm font-semibold text-slate-700 dark:text-slate-300">Photo</label>
                <div class="flex items-start gap-4">
                    <img id="image-preview" src="<?= esc(item_image_url($item)) ?>" alt="" width="80" height="80"
                        class="size-20 flex-none rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 object-cover">

                    <div class="min-w-0 flex-1">
                        <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/gif,image/webp"
                            class="block w-full cursor-pointer text-sm text-slate-600 dark:text-slate-400 dark:text-slate-500 file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-teal-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-teal-700 transition hover:file:bg-teal-100">
                        <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400 dark:text-slate-500">
                            Optional. JPG, PNG, WEBP or GIF up to <?= number_format(config('Cloudinary')->maxSizeKilobytes / 1024, 1) ?> MB.
                            Stored on Cloudinary under <span class="font-semibold text-slate-600 dark:text-slate-400 dark:text-slate-500">Inventory/ItemPhoto</span>.
                        </p>
                        <?= field_error('image') ?>

                        <?php if ($item !== null && ! empty($item['image_url'])): ?>
                            <label class="mt-2.5 inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-slate-600 dark:text-slate-400 dark:text-slate-500">
                                <input type="checkbox" name="remove_image" value="1"
                                    class="size-3.5 rounded border-slate-300 dark:border-slate-600 text-teal-600 focus:ring-teal-500" <?= checked(old('remove_image')) ?>>
                                Remove the current photo
                            </label>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="mt-6 flex flex-col-reverse gap-2 border-t border-slate-200 dark:border-slate-700 pt-5 sm:flex-row sm:justify-end">
                <a class="inline-flex items-center justify-center rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-4 py-2.5 text-sm font-semibold text-slate-700 dark:text-slate-300 shadow-sm transition hover:bg-slate-50 dark:hover:bg-slate-800/60 dark:bg-slate-800/50"
                    href="<?= site_url('items') ?>">Cancel</a>
                <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-800 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2">
                    Save item
                </button>
            </div>
        <?= form_close() ?>
    </div>
</div>

<script>
    // Live preview of the photo the visitor just picked.
    document.getElementById('image').addEventListener('change', function () {
        var preview = document.getElementById('image-preview');

        if (this.files && this.files[0]) {
            preview.src = URL.createObjectURL(this.files[0]);
        }
    });
</script>
<?= $this->endSection() ?>
