/** @type {import('tailwindcss').Config} */
module.exports = {
  // CONFIGURATION DES CHEMINS (Indispensable)
  content: [
    "./*.php",                // Fichiers à la racine (index.php, login.php)
    "./views/**/*.php",       // Toutes vos pages dans le dossier views
    "./includes/**/*.php", 
    "./views/caissier/**/*.php",    // Vos composants (sidebar, navbar)
    "./assets/js/**/*.js"     // Vos scripts JavaScript
  ],
  theme: {
    extend: {
      colors: {
        'print-blue-light': '#077bec',
        'print-blue-dark': '#1765bd',
        'print-orange': '#ff6c00',
      },
      backgroundImage: {
        'gradient-print': 'linear-gradient(to bottom right, #077bec, #1765bd)',
      }
    },
  },
  plugins: [],
}