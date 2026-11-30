@persist('custom-app-toast')
<div
    x-cloak
    x-data="{
        show: false,
        toast: {},
        timer: null,
        interval: null,
        progress: 100,
        startTime: 0,
        remaining: 0,

        start(toast) {
            this.clearTimers();
            this.toast = toast;
            this.progress = 100;
            this.remaining = toast.timeout || 3500;
            this.startTime = Date.now();

            setTimeout(() => this.show = true, 30);
            this.startProgress();
            this.startCloseTimer();
        },

        startProgress() {
            if (this.toast.noProgress) return;
            const refreshRate = 16;
            this.startTime = Date.now();
            const startProgress = this.progress;

            this.interval = setInterval(() => {
                const elapsed = Date.now() - this.startTime;
                const ratio = elapsed / this.remaining;
                this.progress = Math.max(0, startProgress * (1 - ratio));

                if (this.progress <= 0) {
                    clearInterval(this.interval);
                    this.interval = null;
                }
            }, refreshRate);
        },

        startCloseTimer() {
            this.startTime = Date.now();
            this.timer = setTimeout(() => {
                this.close();
            }, this.remaining);
        },

        pause() {
            if (!this.show) return;
            const elapsed = Date.now() - this.startTime;
            this.remaining = Math.max(200, this.remaining - elapsed);
            this.clearTimers();
        },

        resume() {
            if (!this.show || this.remaining <= 0) return;
            this.startProgress();
            this.startCloseTimer();
        },

        close() {
            this.show = false;
            this.clearTimers();
        },

        clearTimers() {
            clearTimeout(this.timer);
            clearInterval(this.interval);
            this.timer = null;
            this.interval = null;
        }
    }"
    @mary-toast.window="start($event.detail.toast)"
    class="pointer-events-none fixed bottom-5 right-5 z-[999] flex flex-col gap-2"
>
    <div
        x-show="show"
        x-transition:enter="transition ease-out duration-250"
        x-transition:enter-start="opacity-0 translate-y-3 scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 translate-y-2 scale-95"
        @mouseenter="pause()"
        @mouseleave="resume()"
        role="status"
        aria-live="polite"
        class="pointer-events-auto relative w-[360px] max-w-[calc(100vw-2.5rem)] overflow-hidden rounded-2xl border bg-white px-4 py-3.5 shadow-xl transition-all duration-300"
        :class="{
            'border-emerald-300 bg-emerald-50/40 ring-4 ring-emerald-500/5': toast.type === 'success' || !toast.type,
            'border-rose-300 bg-rose-50/40 ring-4 ring-rose-500/5': toast.type === 'error',
            'border-amber-300 bg-amber-50/40 ring-4 ring-amber-500/5': toast.type === 'warning',
            'border-primary/30 ring-4 ring-primary/5': toast.type === 'info'
        }"
    >
        <div class="flex items-center gap-3.5">
            {{-- Status Indicator Icon Container (Consistent 36x36px badge) --}}
            <div class="shrink-0 flex items-center justify-center">
                {{-- Success Icon --}}
                <template x-if="toast.type === 'success' || !toast.type">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-100 text-emerald-600">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                </template>

                {{-- Error Icon --}}
                <template x-if="toast.type === 'error'">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-rose-100 text-rose-600">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                        </svg>
                    </div>
                </template>

                {{-- Warning Icon --}}
                <template x-if="toast.type === 'warning'">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-100 text-amber-600">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                        </svg>
                    </div>
                </template>

                {{-- Info Icon --}}
                <template x-if="toast.type === 'info'">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-primary/10 text-primary">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
                        </svg>
                    </div>
                </template>
            </div>

            {{-- Toast Content --}}
            <div class="min-w-0 flex-1">
                <div class="flex items-center justify-between gap-2">
                    <p class="truncate text-xs font-bold leading-none text-slate-900" x-html="toast.description ? toast.title : (toast.type === 'error' ? 'Terjadi Kesalahan' : (toast.type === 'warning' ? 'Perhatian' : 'Berhasil'))">
                    </p>
                    
                    {{-- Close Button --}}
                    <button
                        type="button"
                        @click="close()"
                        title="Tutup notifikasi"
                        aria-label="Tutup notifikasi"
                        class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-lg text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700"
                    >
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <p
                    class="mt-1.5 text-[11px] leading-snug text-slate-600 line-clamp-2"
                    x-html="toast.description || toast.title"
                ></p>
            </div>
        </div>

        {{-- Smooth Bottom Progress Bar --}}
        <div
            x-show="!toast.noProgress"
            class="absolute bottom-0 inset-x-0 h-1 bg-slate-100/80 overflow-hidden"
        >
            <div
                class="h-full transition-all duration-75"
                :class="{
                    'bg-emerald-500': toast.type === 'success' || !toast.type,
                    'bg-rose-500': toast.type === 'error',
                    'bg-amber-500': toast.type === 'warning',
                    'bg-primary': toast.type === 'info'
                }"
                :style="'width: ' + progress + '%'"
            ></div>
        </div>
    </div>
</div>

<script>
    window.toast = function(payload){
        window.dispatchEvent(new CustomEvent('mary-toast', {detail: payload}));
    }

    document.addEventListener('livewire:init', () => {
        Livewire.hook('request', ({fail}) => {
            fail(({status, content, preventDefault}) => {
                try {
                    let result = JSON.parse(content);
                    if (result?.toast && typeof window.toast === "function") {
                        window.toast(result);
                    }
                    if ((result?.prevent_default ?? false) === true) {
                        preventDefault();
                    }
                } catch (e) {
                    // ignore
                }
            })
        })
    });
</script>
@endpersist

