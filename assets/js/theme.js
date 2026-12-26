// theme.js - Handles dark mode toggle
document.addEventListener('DOMContentLoaded', function () {
  const toggle = document.getElementById('darkModeToggle');
  const icon = document.getElementById('darkModeIcon');
  const savedTheme = localStorage.getItem('theme') || 'light';
  setTheme(savedTheme);

  if (toggle) {
    toggle.addEventListener('click', function () {
      const current = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
      setTheme(current);
    });
  }

  function setTheme(theme) {
    document.documentElement.dataset.theme = theme;
    localStorage.setItem('theme', theme);
    if (icon) {
      icon.textContent = theme === 'dark' ? '🌞' : '🌙';
    }
  }
});
