                <div
                    x-show="open"
                    @click.away="open = false"
                    x-cloak
                    class="absolute left-0 right-0 mt-2 overflow-hidden rounded-2xl border border-red-100 bg-white shadow-[0_20px_45px_rgba(15,23,42,0.12)] dark:border-slate-800 dark:bg-slate-900"
                >
                    <div class="border-b border-red-100 px-4 py-3 text-[11px] font-bold uppercase tracking-[0.2em] text-slate-400 dark:border-slate-800 dark:text-slate-500">
                        Resultados
                    </div>
                    <div class="max-h-80 overflow-y-auto">
                        <template x-if="loading">
                            <div class="px-4 py-3 text-sm text-slate-500 dark:text-slate-400">Buscando...</div>
                        </template>
                        <template x-if="!loading">
                            <div>
                                <template x-if="results.products.length === 0 && results.hospitals.length === 0 && results.companies.length === 0 && results.users.length === 0 && results.needy.length === 0 && results.help_requests.length === 0 && results.blood.length === 0 && results.categories.length === 0 && results.entertainment.length === 0">
                                    <div class="px-4 py-3 text-sm text-slate-500 dark:text-slate-400">Nenhum resultado encontrado.</div>
                                </template>

                                <template x-if="results.hospitals.length">
                                    <div class="px-4 py-2 text-[11px] font-bold uppercase tracking-[0.18em] text-slate-400 dark:text-slate-500">Hospitais</div>
                                </template>
                                <template x-for="item in results.hospitals" :key="`h-${item.id}`">
                                    <a :href="item.url" class="block px-4 py-2 text-sm text-slate-700 hover:bg-red-50 dark:text-slate-200 dark:hover:bg-slate-800">
                                        <div class="font-semibold" x-text="item.name"></div>
                                        <div class="text-xs text-slate-500 dark:text-slate-400" x-text="item.location || 'Perfil público hospitalar'"></div>
                                    </a>
                                </template>
                                <template x-if="results.help_requests.length">
                                    <div class="px-4 py-2 text-[11px] font-bold uppercase tracking-[0.18em] text-slate-400 dark:text-slate-500">Pedidos de ajuda</div>
                                </template>
                                <template x-for="item in results.help_requests" :key="`hr-${item.id}`">
                                    <a :href="item.url" class="block px-4 py-2 text-sm text-slate-700 hover:bg-red-50 dark:text-slate-200 dark:hover:bg-slate-800">
                                        <div class="font-semibold" x-text="item.name"></div>
                                        <div class="text-xs text-slate-500 dark:text-slate-400" x-text="[item.category, item.location].filter(Boolean).join(' · ')"></div>
                                    </a>
                                </template>

                                <template x-if="results.products.length">
                                    <div class="px-4 py-2 text-[11px] font-bold uppercase tracking-[0.18em] text-slate-400 dark:text-slate-500">
                                        Produtos
                                     </div>
                                </template>
                                <template x-for="item in results.products" :key="`p-${item.id}`">
                                    <a :href="item.url" class="block px-4 py-2 text-sm text-slate-700 hover:bg-red-50 dark:text-slate-200 dark:hover:bg-slate-800">
                                        <div class="font-semibold" x-text="item.name"></div>
                                        <div class="text-xs text-slate-500 dark:text-slate-400" x-text="item.company || 'Empresa'"></div>
                                    </a>
                                </template>

                                <template x-if="results.companies.length">
                                    <div class="px-4 py-2 text-[11px] font-bold uppercase tracking-[0.18em] text-slate-400 dark:text-slate-500">
                                        Empresas
                                    </div>
                                </template>
                                <template x-for="item in results.companies" :key="`c-${item.id}`">
                                    <a :href="item.url" class="block px-4 py-2 text-sm text-slate-700 hover:bg-red-50 dark:text-slate-200 dark:hover:bg-slate-800">
                                        <div class="font-semibold" x-text="item.name"></div>
                                        <div class="text-xs text-slate-500 dark:text-slate-400" x-text="item.category || 'Categoria'"></div>
                                    </a>
                                </template>

                                <template x-if="results.users.length">
                                    <div class="px-4 py-2 text-[11px] font-bold uppercase tracking-[0.18em] text-slate-400 dark:text-slate-500">
                                        Usuarios
                                    </div>
                                </template>
                                <template x-for="item in results.users" :key="`u-${item.id}`">
                                    <template x-if="item.url">
                                        <a :href="item.url" class="block px-4 py-2 text-sm text-slate-700 hover:bg-red-50 dark:text-slate-200 dark:hover:bg-slate-800">
                                            <div class="font-semibold" x-text="item.name"></div>
                                            <div class="text-xs text-slate-500 dark:text-slate-400" x-text="item.email"></div>
                                        </a>
                                    </template>
                                    <template x-if="!item.url">
                                        <div class="px-4 py-2 text-sm text-slate-700 dark:text-slate-200">
                                            <div class="font-semibold" x-text="item.name"></div>
                                            <div class="text-xs text-slate-500 dark:text-slate-400" x-text="item.email"></div>
                                        </div>
                                    </template>
                                </template>

                                <template x-if="results.needy.length">
                                    <div class="px-4 py-2 text-[11px] font-bold uppercase tracking-[0.18em] text-slate-400 dark:text-slate-500">
                                        Necessitados
                                    </div>
                                </template>
                                <template x-for="item in results.needy" :key="`n-${item.id}`">
                                    <a :href="item.url" class="block px-4 py-2 text-sm text-slate-700 hover:bg-red-50 dark:text-slate-200 dark:hover:bg-slate-800">
                                        <div class="font-semibold" x-text="item.name"></div>
                                        <div class="text-xs text-slate-500 dark:text-slate-400" x-text="item.email"></div>
                                    </a>
                                </template>

                                <template x-if="results.blood.length">
                                    <div class="px-4 py-2 text-[11px] font-bold uppercase tracking-[0.18em] text-slate-400 dark:text-slate-500">
                                        Grupos Sanguineos
                                    </div>
                                </template>
                                <template x-for="item in results.blood" :key="`b-${item.id}`">
                                    <a :href="item.url" class="block px-4 py-2 text-sm text-slate-700 hover:bg-red-50 dark:text-slate-200 dark:hover:bg-slate-800">
                                        <div class="font-semibold" x-text="item.name"></div>
                                        <div class="text-xs text-slate-500 dark:text-slate-400" x-text="item.blood_group || 'Grupo sanguineo'"></div>
                                    </a>
                                </template>

                                <template x-if="results.categories.length">
                                    <div class="px-4 py-2 text-[11px] font-bold uppercase tracking-[0.18em] text-slate-400 dark:text-slate-500">
                                        Categorias
                                    </div>
                                </template>
                                <template x-for="item in results.categories" :key="`cat-${item.id}`">
                                    <a :href="item.url" class="block px-4 py-2 text-sm text-slate-700 hover:bg-red-50 dark:text-slate-200 dark:hover:bg-slate-800">
                                        <div class="font-semibold" x-text="item.name"></div>
                                        <div class="text-xs text-slate-500 dark:text-slate-400" x-text="item.type || 'Categoria'"></div>
                                    </a>
                                </template>

                                <template x-if="results.entertainment.length">
                                    <div class="px-4 py-2 text-[11px] font-bold uppercase tracking-[0.18em] text-slate-400 dark:text-slate-500">
                                        Entretenimento
                                    </div>
                                </template>
                                <template x-for="item in results.entertainment" :key="`e-${item.id}`">
                                    <a :href="item.url" class="block px-4 py-2 text-sm text-slate-700 hover:bg-red-50 dark:text-slate-200 dark:hover:bg-slate-800">
                                        <div class="font-semibold" x-text="item.name"></div>
                                        <div class="text-xs text-slate-500 dark:text-slate-400" x-text="item.category || 'Conteudo'"></div>
                                    </a>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>