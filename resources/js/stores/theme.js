import { defineStore } from 'pinia'

export const useThemeStore = defineStore('theme', {
    state: () => ({
        isDark: false // Will be set in the init function
    }),

    actions: {
        init() {
            // Check localStorage first, then system preference
            const storedTheme = localStorage.getItem('theme')

            if (storedTheme === 'dark') {
                this.isDark = true
            } else if (storedTheme === 'light') {
                this.isDark = false
            } else {
                // No stored preference, use system preference
                this.isDark = window.matchMedia('(prefers-color-scheme: dark)').matches
            }

            this.applyTheme()
        },

        toggleTheme() {
            this.isDark = !this.isDark
            this.applyTheme()
        },

        applyTheme() {
            if (this.isDark) {
                document.documentElement.classList.add('dark')
                localStorage.setItem('theme', 'dark')
            } else {
                document.documentElement.classList.remove('dark')
                localStorage.setItem('theme', 'light')
            }
        }
    }
})
