@php
    $isAr = app()->getLocale() === 'ar';
    $initialToasts = [];

    if (session('status')) {
        $initialToasts[] = [
            'id' => 'flash-status',
            'type' => 'success',
            'title' => $isAr ? 'تمت العملية بنجاح' : 'Success',
            'message' => (string) session('status'),
        ];
    }
    if (session('success')) {
        $initialToasts[] = [
            'id' => 'flash-success',
            'type' => 'success',
            'title' => $isAr ? 'تمت العملية بنجاح' : 'Success',
            'message' => (string) session('success'),
        ];
    }
    if (session('warning')) {
        $initialToasts[] = [
            'id' => 'flash-warning',
            'type' => 'warning',
            'title' => $isAr ? 'تنبيه' : 'Warning',
            'message' => (string) session('warning'),
        ];
    }
    if (session('error')) {
        $initialToasts[] = [
            'id' => 'flash-error',
            'type' => 'danger',
            'title' => $isAr ? 'خطأ' : 'Error',
            'message' => (string) session('error'),
        ];
    }
@endphp

<div
    x-data="{
        toasts: @js($initialToasts),
        confirmLeave: null,
        dirty: false,
        bypassOnce: false,
        init() {
            this.toasts.forEach((t) => this.scheduleDismiss(t.id));

            window.addEventListener('volt-toast', (e) => {
                const detail = e.detail || {};
                this.push(detail.type || 'info', detail.title || '', detail.message || '');
            });

            // Track dirty inputs inside admin forms without native browser confirm() popups
            document.addEventListener('input', (e) => {
                if (e.target && e.target.closest('form.fi-form, .fi-fo-component-ctn')) {
                    this.dirty = true;
                }
            }, true);

            document.addEventListener('submit', () => {
                this.dirty = false;
                this.confirmLeave = null;
            }, true);

            document.addEventListener('livewire:navigate', (e) => {
                if (this.bypassOnce) {
                    this.bypassOnce = false;
                    this.dirty = false;
                    return;
                }
                if (this.dirty && e.detail && e.detail.url) {
                    e.preventDefault();
                    this.confirmLeave = {
                        url: e.detail.url,
                        title: @js($isAr ? 'تغييرات غير محفوظة' : 'Unsaved Changes'),
                        message: @js($isAr ? 'توجد لديك تغييرات غير محفوظة في هذه الصفحة. هل تريد المغادرة دون حفظ؟' : 'You have unsaved changes on this page. Leave without saving?'),
                    };
                }
            });

            document.addEventListener('livewire:navigated', () => {
                this.dirty = false;
                this.confirmLeave = null;
            });
        },
        push(type, title, message) {
            const id = 'vt-' + Date.now() + '-' + Math.random().toString(36).slice(2, 6);
            this.toasts.push({ id, type, title, message });
            this.scheduleDismiss(id);
        },
        scheduleDismiss(id) {
            setTimeout(() => this.dismiss(id), 5200);
        },
        dismiss(id) {
            this.toasts = this.toasts.filter((t) => t.id !== id);
        },
        proceedLeave() {
            if (! this.confirmLeave) return;
            const targetUrl = this.confirmLeave.url;
            this.confirmLeave = null;
            this.dirty = false;
            this.bypassOnce = true;
            if (window.Livewire && typeof window.Livewire.navigate === 'function') {
                window.Livewire.navigate(targetUrl);
            } else {
                window.location.href = targetUrl;
            }
        },
        stayHere() {
            this.confirmLeave = null;
        }
    }"
    class="volt-toast-stack pointer-events-none fixed inset-x-0 top-4 z-[80] flex flex-col items-center gap-2.5 px-3"
    aria-live="polite"
    role="region"
    aria-label="Notifications"
>
    {{-- Interactive Unsaved Changes Top-Center Toast (Replaces Native Browser window.confirm) --}}
    <template x-if="confirmLeave">
        <div
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 -translate-y-4 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 -translate-y-3 scale-95"
            class="volt-toast-card volt-toast-warning pointer-events-auto w-full max-w-md overflow-hidden rounded-2xl p-4"
            role="alertdialog"
        >
            <div class="flex items-start gap-3">
                <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-500/15 text-amber-500 ring-1 ring-amber-500/35">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <h4 class="text-sm font-extrabold text-zinc-900 dark:text-white" x-text="confirmLeave.title"></h4>
                    <p class="mt-0.5 text-xs text-zinc-600 dark:text-zinc-300 leading-relaxed" x-text="confirmLeave.message"></p>
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            @click="proceedLeave()"
                            class="inline-flex min-h-9 items-center justify-center rounded-xl bg-gradient-to-r from-[#E01B1B] to-[#B40E0E] hover:from-[#FF3B30] hover:to-[#CF1212] px-3.5 py-1.5 text-xs font-bold text-white shadow-md transition-all cursor-pointer"
                        >
                            {{ $isAr ? 'مغادرة الصفحة' : 'Leave Page' }}
                        </button>
                        <button
                            type="button"
                            @click="stayHere()"
                            class="inline-flex min-h-9 items-center justify-center rounded-xl border border-zinc-300 dark:border-white/15 bg-zinc-100 dark:bg-white/8 hover:bg-zinc-200 dark:hover:bg-white/15 px-3.5 py-1.5 text-xs font-bold text-zinc-800 dark:text-white transition-colors cursor-pointer"
                        >
                            {{ $isAr ? 'البقاء هنا' : 'Stay Here' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </template>

    {{-- Dynamic Flash & Custom Top-Center Toasts --}}
    <template x-for="toast in toasts" :key="toast.id">
        <div
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 -translate-y-4 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 -translate-y-3 scale-95"
            :class="{
                'volt-toast-success': toast.type === 'success',
                'volt-toast-danger': toast.type === 'danger',
                'volt-toast-warning': toast.type === 'warning',
                'volt-toast-info': toast.type === 'info'
            }"
            class="volt-toast-card pointer-events-auto relative w-full max-w-md overflow-hidden rounded-2xl p-4"
            role="status"
        >
            <div class="flex items-start gap-3">
                <div
                    class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl ring-1"
                    :class="{
                        'bg-emerald-500/15 text-emerald-500 ring-emerald-500/35': toast.type === 'success',
                        'bg-[#E01B1B]/15 text-[#FF3B30] ring-[#E01B1B]/40': toast.type === 'danger',
                        'bg-amber-500/15 text-amber-500 ring-amber-500/35': toast.type === 'warning',
                        'bg-[#00A6E0]/15 text-[#00A6E0] ring-[#00A6E0]/35': toast.type === 'info'
                    }"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path x-show="toast.type === 'success'" stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                        <path x-show="toast.type === 'danger'" stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                        <path x-show="toast.type === 'warning'" stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126z" />
                        <path x-show="toast.type === 'info'" stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
                    </svg>
                </div>

                <div class="min-w-0 flex-1">
                    <div x-show="toast.title" class="text-sm font-extrabold text-zinc-900 dark:text-white" x-text="toast.title"></div>
                    <p class="text-xs text-zinc-600 dark:text-zinc-300 leading-relaxed" x-text="toast.message"></p>
                </div>

                <button
                    type="button"
                    @click="dismiss(toast.id)"
                    aria-label="Close"
                    class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-zinc-400 hover:bg-zinc-200/70 dark:hover:bg-white/10 hover:text-zinc-900 dark:hover:text-white transition-colors cursor-pointer"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div class="volt-toast-progress" aria-hidden="true"></div>
        </div>
    </template>
</div>
