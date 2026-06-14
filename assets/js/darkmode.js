// Dark Mode Toggle Functionality
(function() {
    'use strict';
    
    // Get elements
    const darkModeToggle = document.getElementById('darkModeToggle');
    const darkModeIcon = document.getElementById('darkModeIcon');
    const body = document.body;
    
    // Check localStorage for saved theme preference
    const savedTheme = localStorage.getItem('theme');
    const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
    
    // Initialize theme
    function initTheme() {
        if (savedTheme) {
            if (savedTheme === 'dark') {
                enableDarkMode();
            } else {
                disableDarkMode();
            }
        } else if (prefersDark) {
            enableDarkMode();
        } else {
            disableDarkMode();
        }
    }
    
    // Enable dark mode
    function enableDarkMode() {
        body.classList.add('dark-theme');
        if (darkModeIcon) {
            darkModeIcon.classList.remove('fa-moon');
            darkModeIcon.classList.add('fa-sun');
        }
        localStorage.setItem('theme', 'dark');
    }
    
    // Disable dark mode
    function disableDarkMode() {
        body.classList.remove('dark-theme');
        if (darkModeIcon) {
            darkModeIcon.classList.remove('fa-sun');
            darkModeIcon.classList.add('fa-moon');
        }
        localStorage.setItem('theme', 'light');
    }
    
    // Toggle dark mode
    function toggleDarkMode() {
        if (body.classList.contains('dark-theme')) {
            disableDarkMode();
        } else {
            enableDarkMode();
        }
    }
    
    // Event listener
    if (darkModeToggle) {
        darkModeToggle.addEventListener('click', toggleDarkMode);
    }
    
    // Initialize on page load
    initTheme();
    
    // Listen for system theme changes
    if (window.matchMedia) {
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (e) => {
            if (!savedTheme) {
                if (e.matches) {
                    enableDarkMode();
                } else {
                    disableDarkMode();
                }
            }
        });
    }
})();

