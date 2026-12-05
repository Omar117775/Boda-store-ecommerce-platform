{{--
    Toast notifications. Livewire components dispatch a browser event:
        $this->dispatch('toast', message: '…', type: 'success');
--}}

<div x-data="bodaToasts()"
     @toast.window="push($event.detail)"
     class="pointer-events-none fixed inset-x-3 top-1 z-[80] flex flex-col gap-2 sm:inset-x-auto sm:end-6 sm:top-24 sm:w-[22rem]"
     role="status"
     aria-live="polite">

    <template x-for="toast in toasts" :key="toast.id">
        <div x-show="toast.visible"
             x-transition:enter="transition ease-[var(--ease-editorial)] duration-400"
             x-transition:enter-start="opacity-0 translate-y-3 scale-[0.98]"
             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0 translate-y-1"
             class="pointer-events-auto flex items-start gap-3 border px-4 py-2 sm:py-3.5 shadow-[0_18px_40px_-20px_rgba(41,39,34,0.5)]"
             :class="{
                 'bg-forest text-ivory border-forest': toast.type === 'success',
                 'bg-ivory text-charcoal border-charcoal/15': toast.type === 'info',
                 'bg-[#8E3B31] text-ivory border-[#8E3B31]': toast.type === 'error',
             }">

            <span class="mt-0.5 shrink-0" aria-hidden="true">
                <template x-if="toast.type === 'success'">
                    <svg class="h-4 w-4" viewBox="0 0 16 16" fill="none">
                        <path d="m3 8.5 3.2 3.2L13 4.9" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </template>
                <template x-if="toast.type === 'error'">
                    <svg class="h-4 w-4" viewBox="0 0 16 16" fill="none">
                        <path d="M8 4.5v4.2M8 11.3h.01" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                        <circle cx="8" cy="8" r="6.4" stroke="currentColor" stroke-width="1.2"/>
                    </svg>
                </template>
                <template x-if="toast.type === 'info'">
                    <svg class="h-4 w-4" viewBox="0 0 16 16" fill="none">
                        <circle cx="8" cy="8" r="6.4" stroke="currentColor" stroke-width="1.2"/>
                        <path d="M8 7.3v4M8 4.9h.01" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>
                    </svg>
                </template>
            </span>

            <p class="flex-1 text-sm leading-snug" x-text="toast.message"></p>

            <button type="button" @click="dismiss(toast.id)"
                    class="tap-target -me-1 -mt-1 grid h-6 w-6 shrink-0 place-items-center opacity-60 transition-opacity hover:opacity-100"
                    aria-label="{{ __('common.actions.close') }}">
                <svg class="h-3 w-3" viewBox="0 0 12 12" fill="none" aria-hidden="true">
                    <path d="m1.5 1.5 9 9M10.5 1.5l-9 9" stroke="currentColor" stroke-width="1.2"/>
                </svg>
            </button>
        </div>
    </template>
</div>

@push('scripts')
<script>
    document.addEventListener('alpine:init', () => Alpine.data('bodaToasts', () => ({
        toasts: [],
        nextId: 1,

        push(detail) {
            // Livewire wraps dispatched params in an array on some event shapes.
            const payload = Array.isArray(detail) ? detail[0] : detail;
            if (!payload?.message) return;

            // The open cart already shows what changed; a banner over it only
            // hides its close button. Errors are still announced.
            const drawer = document.querySelector('aside[role=dialog]');
            if (payload.type !== 'error' && drawer && getComputedStyle(drawer).display !== 'none') return;

            const id = this.nextId++;
            const toast = {
                id,
                message: payload.message,
                type: payload.type || 'success',
                visible: true,
            };

            this.toasts.push(toast);

            // Brief on a phone, where it sits over the page; errors stay longer.
            const short = window.innerWidth < 640 && toast.type !== 'error';
            setTimeout(() => this.dismiss(id), payload.duration || (short ? 2600 : 4200));
        },

        dismiss(id) {
            const toast = this.toasts.find((t) => t.id === id);
            if (!toast) return;

            toast.visible = false;
            setTimeout(() => {
                this.toasts = this.toasts.filter((t) => t.id !== id);
            }, 250);
        },
    })));
</script>
@endpush
