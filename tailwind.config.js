/** @type {import('tailwindcss').Config} */
import forms from '@tailwindcss/forms'
import typography from '@tailwindcss/typography'

export default {
  content: [
    "./resources/**/*.blade.php",
    "./resources/**/*.js",
    "./resources/**/*.vue",
    "./vendor/filament/**/*.blade.php",
    "./vendor/filament/**/*.js",
  ],
  theme: {
    extend: {},
  },
  plugins: [
    forms,
    typography,
  ],
}
