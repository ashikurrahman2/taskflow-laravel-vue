<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { ref, onMounted } from 'vue';

defineProps({
    canLogin: Boolean,
    canRegister: Boolean,
    laravelVersion: String,
    phpVersion: String,
});

const isDark = ref(false);

const applyTheme = (dark) => {
    isDark.value = dark;
    document.documentElement.classList.toggle('dark', dark);
    localStorage.setItem('theme', dark ? 'dark' : 'light');
};

const toggleTheme = () => {
    applyTheme(!isDark.value);
};

onMounted(() => {
    const saved = localStorage.getItem('theme');
    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    applyTheme(saved ? saved === 'dark' : prefersDark);
});
</script>

<template>
    <Head title="Welcome" />

    <div class="min-h-screen flex items-center justify-center bg-white dark:bg-gray-950 px-4 transition-colors duration-300 relative">

        <!-- Theme toggle -->
        <button
            @click="toggleTheme"
            class="absolute top-5 right-5 w-10 h-10 rounded-full border border-gray-200 dark:border-gray-700 flex items-center justify-center text-gray-500 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800 transition"
            aria-label="Toggle dark mode"
        >
            <svg v-if="!isDark" xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
            </svg>
            <svg v-else xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
            </svg>
        </button>

        <div class="w-full max-w-md text-center">

            <!-- Icon -->
            <div class="mx-auto mb-6 w-16 h-16 rounded-2xl bg-indigo-600 flex items-center justify-center">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8 text-white" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M13 2L3 14h7v8l10-12h-7z" />
                </svg>
            </div>

            <!-- Heading -->
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-4">Welcome to TaskFlow</h1>

            <!-- Subtext -->
            <p class="text-sm text-gray-500 dark:text-gray-400 mb-8 leading-relaxed max-w-sm mx-auto">
                The modern task management platform designed for high-performance teams.
                Ship faster, collaborate smarter, stay organized.
            </p>

            <!-- Buttons -->
            <div class="space-y-3 mb-10">
                <Link
                    v-if="canRegister"
                    href="/register"
                    class="block w-full py-3 rounded-full bg-indigo-600 text-white font-semibold text-sm hover:bg-indigo-700 transition"
                >
                    Get started for free
                </Link>

                <Link
                    v-if="canLogin"
                    href="/login"
                    class="block w-full py-3 rounded-full border border-gray-200 dark:border-gray-700 text-gray-800 dark:text-gray-200 font-semibold text-sm hover:bg-gray-50 dark:hover:bg-gray-800 transition"
                >
                    Sign in to your account
                </Link>
            </div>

            <!-- Feature icons -->
            <div class="flex justify-center gap-12">
                <div class="flex flex-col items-center gap-2">
                    <div class="w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-950 flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-indigo-600 dark:text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <span class="text-xs text-gray-500 dark:text-gray-400">Smart task tracking</span>
                </div>

                <div class="flex flex-col items-center gap-2">
                    <div class="w-10 h-10 rounded-xl bg-green-50 dark:bg-green-950 flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-green-600 dark:text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-2a4 4 0 100-8 4 4 0 000 8zm6 4v-1a4 4 0 00-3-3.87M7 10a4 4 0 108 0 4 4 0 00-8 0z" />
                        </svg>
                    </div>
                    <span class="text-xs text-gray-500 dark:text-gray-400">Team collaboration</span>
                </div>

                <div class="flex flex-col items-center gap-2">
                    <div class="w-10 h-10 rounded-xl bg-purple-50 dark:bg-purple-950 flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-purple-600 dark:text-purple-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 19V6l8-2v13M9 19c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zm8-2c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2z" />
                        </svg>
                    </div>
                    <span class="text-xs text-gray-500 dark:text-gray-400">Progress analytics</span>
                </div>
            </div>
        </div>
    </div>
</template>