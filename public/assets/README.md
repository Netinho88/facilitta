Guia de configuracao offline

Para funcionamento sem internet, adicione manualmente:

1) JavaScript em `public/assets/js/`
- `tailwindcss.js` (conteudo de `https://cdn.tailwindcss.com`)
- `alpine.min.js` (conteudo de `https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js`)
- `lucide.min.js` (conteudo de `https://unpkg.com/lucide@latest/dist/lucide.min.js`)

2) Fontes em `public/assets/fonts/`
- `Inter-Light.woff2`
- `Inter-Regular.woff2`
- `Inter-Medium.woff2`
- `Inter-SemiBold.woff2`
- `Inter-Bold.woff2`

As views estao configuradas para tentar CDN primeiro e usar os arquivos locais em caso de falha.
