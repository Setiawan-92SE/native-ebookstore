# Tailwind CSS - Local Setup

Tailwind tidak lagi dimuat dari CDN. Sekarang di-build secara lokal.

## File yang digunakan
- `assets/css/tailwind.css` — input file (source)
- `assets/css/tailwind.min.css` — output file (terpakai di semua halaman)

## Cara penggunaan

Install dependencies (sekali saja):
```bash
npm install
```

Build ulang setelah ada perubahan class:
```bash
npm run build
```

Mode development (auto-rebuild saat file berubah):
```bash
npm run watch
```

## Catatan Tailwind v4
- Tidak perlu `tailwind.config.js` — Tailwind v4 auto-detect file PHP
- Gunakan `npm run build` setiap kali menambah class baru ke PHP file
