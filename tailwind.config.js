/**
 * Tailwind del CRM Comercial Ps-pool.
 * Compila a public/css/tailwind.css (ese fichero se sube a git: el servidor no ejecuta Node).
 *   npm run css        → compila una vez (minificado)
 *   npm run css:watch  → recompila al guardar mientras se trabaja en las vistas
 * Después de añadir clases nuevas en vistas/controladores hay que recompilar.
 */
module.exports = {
  content: [
    './resources/views/**/*.blade.php',
    './app/**/*.php',          // badges/clases generadas en controladores
    './public/js/**/*.js',
    '!./public/js/jquery*.js',
  ],
  theme: {
    extend: {
      fontFamily: {
        head: ['Outfit', 'ui-sans-serif', 'system-ui', 'sans-serif'],
        body: ['DM Sans', 'ui-sans-serif', 'system-ui', 'sans-serif'],
      },
      colors: {
        // Colores corporativos de www.ps-pool.com:
        //   #042C5A marino (900) · #00588E azul (700) · #1C9FD4 celeste (500)
        marca: {
          50:  '#eef8fd',
          100: '#d7eefa',
          200: '#b2dff4',
          300: '#7ccaec',
          400: '#45b4e1',
          500: '#1c9fd4',
          600: '#0b7db6',
          700: '#00588e',
          800: '#03457a',
          900: '#042c5a',
          950: '#021b39',
        },
        sidebar: {
          DEFAULT: '#042c5a',
          hover:   '#0a3a6e',
          active:  '#00588e',
          border:  'rgba(255,255,255,0.08)',
        },
      },
    },
  },
  plugins: [],
};
