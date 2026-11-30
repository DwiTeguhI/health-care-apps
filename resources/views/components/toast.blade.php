<div
    x-data="{
        show: {{ session()->has('error') || session()->has('success') ? 'true' : 'false' }},
        message: @js(session('error') ?? session('success') ?? ''),
        type: '{{ session()->has('error') ? 'error' : 'success' }}',
        timeout: null,
        trigger(detail) {
            this.message = detail.message || '';
            this.type = detail.type || 'success';
            this.show = true;
            clearTimeout(this.timeout);
            this.timeout = setTimeout(() => { this.show = false; }, 5000);
        }
    }"
    x-init="if (show) { timeout = setTimeout(() => { show = false; }, 5000); }"
    x-on:notify.window="trigger($event.detail)"
    x-on:toast.window="trigger($event.detail)"
    x-show="show"
    x-transition:enter="transition ease-out duration-300"
    x-transition:enter-start="opacity-0 translate-y-2"
    x-transition:enter-end="opacity-100 translate-y-0"
    x-transition:leave="transition ease-in duration-200"
    x-transition:leave-start="opacity-100 translate-y-0"
    x-transition:leave-end="opacity-0 translate-y-2"
    style="display: none"
    class="fixed top-5 right-5 z-50 flex items-center p-4 py-3 rounded shadow text-white min-w-[250px]"
    :class="{
        'bg-emerald-500': type === 'success',
        'bg-red-500': type === 'error',
        'bg-blue-500': type === 'info'
    }"
>
    <template x-if="type === 'error'" ><x-icon name="circle-x" class="size-6 mr-2" /></template>
    <template x-if="type === 'success'" ><x-icon name="circle-check" class="size-6 mr-2" /></template>
    <span x-text="message" class="font-medium" ></span>
</div>