/**
 * Konfigurasi Tailwind — SAMA dengan tailwind.config di versi lama (CDN),
 * supaya warna & tampilan tidak berubah.
 * Setelah mengubah kelas di tampilan, jalankan:  npm install  lalu  npm run build
 */
module.exports = {
  content: [
    './resources/views/**/*.blade.php',
    './app/**/*.php',
    './public/assets/js/**/*.js',
  ],
  // Kelas yang namanya dirangkai di kode (tidak tertulis utuh) — tetap disertakan
  safelist: ['lg:grid-cols-1', 'lg:grid-cols-2', 'lg:grid-cols-3', 'lg:grid-cols-4'],
  theme: {
    extend: {
      fontFamily: {
        sans:    ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'],
        display: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'],
      },
      colors: {
        // Biru utama
        biru:   { 50:'#eff6ff',100:'#dbeafe',200:'#bfdbfe',300:'#93c5fd',400:'#60a5fa',500:'#3b82f6',600:'#2563eb',700:'#1d4ed8',800:'#1e40af',900:'#1e3a8a',950:'#0b1a3d' },
        // Biru langit untuk aksen di atas latar gelap
        langit: { 200:'#e0f2fe',300:'#bae6fd',400:'#7dd3fc',500:'#38bdf8',600:'#0ea5e9' },
        // Putih kebiruan / abu netral untuk latar dan garis
        kabut:  { 50:'#f8fafc',100:'#f1f5f9',200:'#e2e8f0',300:'#cbd5e1',400:'#94a3b8',500:'#64748b' },
      },
      boxShadow: { lembut: '0 12px 32px -14px rgba(37,99,235,.45)' },
    },
  },
  plugins: [],
};
