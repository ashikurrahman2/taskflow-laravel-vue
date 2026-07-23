<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref, onMounted } from 'vue';

defineProps({
    canResetPassword: Boolean,
    status: String,
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};

// Theme handling (same approach as the welcome page: localStorage + system preference fallback)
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
    const stored = localStorage.getItem('theme');
    if (stored) {
        applyTheme(stored === 'dark');
    } else {
        const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        applyTheme(prefersDark);
    }
});
</script>

<template>
    <Head title="Login" />

    <div class="min-h-screen flex bg-gray-50 dark:bg-gray-950 transition-colors">

        <!-- LEFT PANEL -->
        <div class="hidden lg:flex lg:w-1/2 relative overflow-hidden bg-gradient-to-br from-indigo-500 via-indigo-600 to-purple-700 dark:from-indigo-900 dark:via-indigo-950 dark:to-purple-950">
            <div class="absolute -top-10 -right-10 w-64 h-64 rounded-full bg-white/10"></div>
            <div class="absolute -bottom-16 -left-10 w-72 h-72 rounded-full bg-white/10"></div>

            <div class="relative z-10 flex flex-col justify-between w-full p-12 text-white">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-full bg-white/20 flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-white" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M13 2L3 14h7v8l10-12h-7z" />
                        </svg>
                    </div>
                    <span class="font-semibold text-lg">TaskFlow</span>
                </div>

                <div class="max-w-sm">
                    <p class="text-xl font-medium leading-relaxed mb-6">
                        "TaskFlow completely transformed how our team collaborates. We ship 40% faster now."
                    </p>
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-full bg-white/20 flex items-center justify-center text-sm font-semibold">
                            MR
                        </div>
                        <div>
                            <p class="text-sm font-semibold">Maya Rodriguez</p>
                            <p class="text-xs text-white/70">CTO, Meridian Labs</p>
                        </div>
                    </div>
                </div>

                <div class="flex gap-10">
                    <div>
                        <p class="text-2xl font-bold">10K+</p>
                        <p class="text-xs text-white/70">Teams</p>
                    </div>
                    <div>
                        <p class="text-2xl font-bold">99.9%</p>
                        <p class="text-xs text-white/70">Uptime</p>
                    </div>
                    <div>
                        <p class="text-2xl font-bold">4.9/5</p>
                        <p class="text-xs text-white/70">Rating</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- RIGHT PANEL -->
        <div class="w-full lg:w-1/2 flex items-center justify-center p-8 relative">

            <!-- Theme toggle -->
            <button
                type="button"
                @click="toggleTheme"
                class="absolute top-6 right-6 w-10 h-10 rounded-full flex items-center justify-center border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-500 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition"
                aria-label="Toggle dark mode"
            >
                <!-- Sun icon (shown in dark mode) -->
                <svg v-if="isDark" xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="4" />
                    <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41" />
                </svg>
                <!-- Moon icon (shown in light mode) -->
                <svg v-else xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z" />
                </svg>
            </button>

            <div class="w-full max-w-sm">
                <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-1">Sign in to TaskFlow</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-8">Enter your credentials to access your workspace</p>

                <div v-if="status" class="mb-4 text-sm font-medium text-green-600 dark:text-green-400">
                    {{ status }}
                </div>

                <form @submit.prevent="submit" class="space-y-4">
                    <!-- Email -->
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Email address</label>
                        <input
                            id="email"
                            v-model="form.email"
                            type="email"
                            placeholder="you@company.com"
                            class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 placeholder-gray-400 dark:placeholder-gray-500 px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                            required
                            autofocus
                            autocomplete="username"
                        />
                        <p v-if="form.errors.email" class="text-xs text-red-600 dark:text-red-400 mt-1">{{ form.errors.email }}</p>
                    </div>

                    <!-- Password -->
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label for="password" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Password</label>
                            <Link
                                v-if="canResetPassword"
                                :href="route('password.request')"
                                class="text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:underline"
                            >
                                Forgot password?
                            </Link>
                        </div>
                        <input
                            id="password"
                            v-model="form.password"
                            type="password"
                            placeholder="••••••••"
                            class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 placeholder-gray-400 dark:placeholder-gray-500 px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                            required
                            autocomplete="current-password"
                        />
                        <p v-if="form.errors.password" class="text-xs text-red-600 dark:text-red-400 mt-1">{{ form.errors.password }}</p>
                    </div>

                    <!-- Remember me -->
                    <label class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400">
                        <input
                            v-model="form.remember"
                            type="checkbox"
                            class="rounded border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-indigo-600 focus:ring-indigo-500"
                        />
                        Remember me
                    </label>

                    <!-- Submit -->
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full py-3 rounded-full bg-indigo-600 dark:bg-indigo-500 text-white font-semibold text-sm hover:bg-indigo-700 dark:hover:bg-indigo-400 transition disabled:opacity-50"
                    >
                        Sign in
                    </button>

                    <!-- Divider -->
                    <div class="relative py-2">
                        <div class="absolute inset-0 flex items-center">
                            <div class="w-full border-t border-gray-200 dark:border-gray-700"></div>
                        </div>
                        <div class="relative flex justify-center text-xs">
                            <span class="bg-gray-50 dark:bg-gray-950 px-2 text-gray-400 dark:text-gray-500">or continue with</span>
                        </div>
                    </div>

                    <!-- Google button (UI only) -->
                    <button
                        type="button"
                        class="w-full flex items-center justify-center gap-2 py-2.5 rounded-full border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 transition"
                    >
                        <svg class="w-4 h-4" viewBox="0 0 24 24">
                            <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                            <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                            <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                            <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                        </svg>
                        Continue with Google
                    </button>

                    <p class="text-sm text-gray-600 dark:text-gray-400 text-center">
                        Don't have an account?
                        <Link :href="route('register')" class="text-indigo-600 dark:text-indigo-400 font-medium hover:underline">Sign up free</Link>
                    </p>
                </form>
            </div>
        </div>
    </div>
</template>