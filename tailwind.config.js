// [PERBAIKAN D-04] Konfigurasi kompilasi Tailwind lokal (pengganti cdn.tailwindcss.com).
// Jalankan: npm run build:css setiap kali kelas Tailwind baru ditambahkan pada tampilan.
module.exports = {
  content: [
    './sistem/**/*.php',
    './publik/**/*.php',
    './panduan/**/*.md',
  ],
  plugins: [require('@tailwindcss/typography')],
};
