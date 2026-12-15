const sage = {
  50: '#f5f8f5', 100: '#e9efe9', 200: '#dce5dd', 300: '#c5d1c7',
  400: '#899e8e', 500: '#637868', 600: '#4d6353', 700: '#394f40',
  800: '#26382d', 900: '#18261d', 950: '#101a13',
};

const green = {
  50: '#edf8ef', 100: '#def1e2', 200: '#c6e9ce', 300: '#a4d9b5',
  400: '#77c795', 500: '#21804a', 600: '#176b3a', 700: '#155a31',
  800: '#14532d', 900: '#123c25', 950: '#0e301e',
};

const neutralText = {
  50: '#fafafa', 100: '#f5f5f5', 200: '#e5e5e5', 300: '#d4d4d4',
  400: '#a3a3a3', 500: '#666666', 600: '#525252', 700: '#404040',
  800: '#262626', 900: '#171717', 950: '#0a0a0a',
};

/** @type {import('tailwindcss').Config} */
module.exports = {
  darkMode: 'class',
  content: [
    './*.php',
    './views/**/*.php',
    './assets/js/**/*.js',
  ],
  theme: {
    extend: {
      fontFamily: { sans: ['Inter', 'sans-serif'] },
      textColor: {
        gray: neutralText,
        slate: neutralText,
        blue: neutralText,
        sky: neutralText,
        cyan: neutralText,
        indigo: neutralText,
        brand: neutralText,
        info: neutralText,
        dark: neutralText[900],
      },
      placeholderColor: {
        gray: neutralText,
        slate: neutralText,
      },
      colors: {
        gray: sage,
        slate: sage,
        // Existing utility names share the madrasah palette across all templates.
        blue: green,
        sky: green,
        cyan: green,
        indigo: green,
        gold: '#f5c543',
        /*
           ========================================================================
           SIAKAD PALET WARNA RESMI & ATURAN PEMAKAIAN (Single Source of Truth)
           ========================================================================
           1. brand-*   -> Aksi utama, header aktif/sidebar, hover, status positif
                           (Hadir, Lunas, Disetujui, Izin, Aktif).
           2. warning-* -> Status menunggu/perhatian: Sakit, Menunggu, Belum Lunas, Telat.
           3. danger-*  -> Status negatif/hapus: Alpa, Ditolak, tombol Hapus, tunggakan.
           4. info-*    -> Angka statistik netral (bukan status baik/buruk).
           5. gray-*    -> Teks & border netral (Hapus semua pemakaian slate-*).
           6. dark      -> Teks/tombol gelap (#17211b).
           ========================================================================
        */
        brand: {
          50:  '#e8f1e9',
          100: '#d4e4d7',
          400: '#4a7456',
          500: '#14532d',
          600: '#14532d',
          700: '#123c25',
          800: '#0e301e',
          900: '#2c653e',
        },
        warning: {
          50:  '#fffbeb',
          100: '#fef3c7',
          500: '#f59e0b',
          600: '#d97706',
          700: '#b45309',
        },
        danger: {
          50:  '#fef2f2',
          100: '#fee2e2',
          500: '#ef4444',
          600: '#dc2626',
          700: '#b91c1c',
        },
        info: {
          50:  '#e8f1e9',
          500: '#14532d',
          600: '#14532d',
        },
        dark: '#17211b',
      }
    }
  },
  plugins: [],
}
