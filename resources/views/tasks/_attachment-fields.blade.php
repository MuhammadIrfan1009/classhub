<div
    x-data="{
        items: [],
        addFile() {
            this.items.push({ type: 'file', title: '', url: '' });
        },
        addLink() {
            this.items.push({ type: 'link', title: '', url: '' });
        },
        remove(index) {
            this.items.splice(index, 1);
        }
    }"
    class="space-y-3 border-t border-slate-200 pt-4 dark:border-slate-800"
>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 class="text-base font-semibold">Lampiran Tugas</h2>
            <p class="text-xs text-slate-600 dark:text-slate-400">
                Maksimal 5 lampiran per tugas. Berkas: PDF, DOC/DOCX, PPT/PPTX, XLS/XLSX, JPG, PNG (maks. 10 MB).
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <button
                type="button"
                @click="addFile()"
                class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-xs font-medium text-ink hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
            >
                Tambah Berkas
            </button>
            <button
                type="button"
                @click="addLink()"
                class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-xs font-medium text-ink hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
            >
                Tambah Tautan
            </button>
        </div>
    </div>

    @if ($errors->has('attachments') || $errors->has('attachments.*'))
        <div role="alert" class="rounded-lg border border-red-300 bg-red-50 p-3 text-sm text-red-900 dark:border-red-800 dark:bg-red-950/60 dark:text-red-200">
            @foreach ($errors->get('attachments') as $message)
                <p>{{ $message }}</p>
            @endforeach
            @foreach ($errors->get('attachments.*') as $fieldErrors)
                @foreach ($fieldErrors as $message)
                    <p>{{ $message }}</p>
                @endforeach
            @endforeach
        </div>
    @endif

    <div class="space-y-3">
        <template x-for="(item, index) in items" :key="index">
            <div class="rounded-lg border border-slate-200 bg-canvas p-4 dark:border-slate-700 dark:bg-canvas-dark">
                <input type="hidden" :name="`attachments[${index}][type]`" x-model="item.type">

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label :for="`att_title_${index}`" class="block text-xs font-medium">Judul lampiran (opsional)</label>
                        <input
                            :id="`att_title_${index}`"
                            :name="`attachments[${index}][title]`"
                            type="text"
                            x-model="item.title"
                            class="mt-1 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-surface px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-surface-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                        >
                    </div>

                    <template x-if="item.type === 'link'">
                        <div>
                            <label :for="`att_url_${index}`" class="block text-xs font-medium">Tautan (http/https)</label>
                            <input
                                :id="`att_url_${index}`"
                                :name="`attachments[${index}][url]`"
                                type="url"
                                x-model="item.url"
                                required
                                placeholder="https://..."
                                class="mt-1 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-surface px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-surface-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                            >
                        </div>
                    </template>

                    <template x-if="item.type === 'file'">
                        <div>
                            <label :for="`att_file_${index}`" class="block text-xs font-medium">Pilih berkas (maks. 10 MB)</label>
                            <input
                                :id="`att_file_${index}`"
                                :name="`attachments[${index}][file]`"
                                type="file"
                                required
                                accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.jpg,.jpeg,.png"
                                class="mt-1 block w-full text-xs text-slate-600 file:mr-3 file:min-h-[44px] file:rounded-lg file:border-0 file:bg-surface file:px-3 file:py-2 file:text-xs file:font-medium file:text-ink dark:text-slate-300 dark:file:bg-surface-dark dark:file:text-ink-dark"
                            >
                        </div>
                    </template>
                </div>

                <div class="mt-3 flex justify-end">
                    <button
                        type="button"
                        @click="remove(index)"
                        class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-surface px-3 py-1.5 text-xs font-medium text-urgent hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-surface-dark dark:text-red-400 dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                    >
                        Hapus Lampiran
                    </button>
                </div>
            </div>
        </template>
    </div>
</div>
