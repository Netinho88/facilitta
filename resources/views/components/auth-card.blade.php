<div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-background">
    <div>
        {{ $logo }}
    </div>

    <div class="mt-6 w-full overflow-hidden rounded-2xl border border-red-100 bg-white px-6 py-5 shadow-[0_10px_30px_rgba(17,24,39,0.05)] sm:max-w-md">
        {{ $slot }}
    </div>
</div>
