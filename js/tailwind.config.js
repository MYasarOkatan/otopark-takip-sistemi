/* Tailwind (CDN) ayarları. Renk, yazı tipi vb. özelleştirmeleri buraya ekleyin.
   Bu dosya, HTML içinde Tailwind CDN betiğinden SONRA yüklenir. */
if (window.tailwind) {
  window.tailwind.config = {
    theme: {
      extend: {
        colors: {
          brand: { 600: '#4f46e5', 700: '#4338ca' },
        },
      },
    },
  };
}
