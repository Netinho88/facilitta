<!-- Reusable Nav Link Component (Put this in components/nav-link.blade.php) -->
@props(['active', 'icon'])

<a {{ $attributes }}
   class="flex items-center gap-3 px-3.5 py-2.5 text-sm font-medium rounded-xl transition-all duration-200 {{ $active ? 'bg-red-50 text-red-700 border border-red-100 shadow-sm dark:bg-slate-800 dark:text-red-200 dark:border-slate-700' : 'text-slate-600 hover:bg-red-50/70 hover:text-red-700 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-red-200' }}">
   <span class="flex h-8 w-8 items-center justify-center rounded-lg {{ $active ? 'bg-white text-red-600 shadow-sm dark:bg-slate-900 dark:text-red-200' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-300' }}">
       <i data-lucide="{{ $icon }}" class="w-4 h-4"></i>
   </span>
   <span class="flex-1">{{ $slot }}</span>
</a>
