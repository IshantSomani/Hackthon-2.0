/** Compiles the utility classes used in the PHP templates into assets/css/tailwind.css. */
module.exports = {
  content: ['./*.php', './sections/*.php', './includes/*.php', './assets/js/main.js'],
  // Hover styles only where a pointer can hover, so they do not stick after a tap.
  future: { hoverOnlyWhenSupported: true },
  theme: {
    extend: {
      fontFamily: {
        sans: ['"Plus Jakarta Sans"', '"Jakarta Fallback"', 'system-ui', 'sans-serif'],
        mono: ['"Plus Jakarta Sans"', '"Jakarta Fallback"', 'system-ui', 'sans-serif'],
      },
      opacity: { 12: '0.12' }, // border-white/12
      spacing: { 18: '4.5rem' }, // sm:py-18
    },
  },
};
