<script setup>
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    canLogin: Boolean,
    canRegister: Boolean,
    laravelVersion: String,
    phpVersion: String,
});
</script>

<template>
    <Head title="Welcome" />

    <div class="min-h-screen flex items-center justify-center bg-white px-4">
        <div class="w-full max-w-md text-center">

            <!-- Icon -->
            <div class="mx-auto mb-6 w-16 h-16 rounded-2xl bg-indigo-600 flex items-center justify-center">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8 text-white" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M13 2L3 14h7v8l10-12h-7z" />
                </svg>
            </div>

            <!-- Heading -->
            <h1 class="text-3xl font-bold text-gray-900 mb-4">Welcome to TaskFlow</h1>

            <!-- Subtext -->
            <p class="text-sm text-gray-500 mb-8 leading-relaxed max-w-sm mx-auto">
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
                    class="block w-full py-3 rounded-full border border-gray-200 text-gray-800 font-semibold text-sm hover:bg-gray-50 transition"
                >
                    Sign in to your account
                </Link>
            </div>

            <!-- Feature icons -->
            <div class="flex justify-center gap-12">
                <div class="flex flex-col items-center gap-2">
                    <div class="w-10 h-10 rounded-xl bg-indigo-50 flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <span class="text-xs text-gray-500">Smart task tracking</span>
                </div>

                <div class="flex flex-col items-center gap-2">
                    <div class="w-10 h-10 rounded-xl bg-green-50 flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-2a4 4 0 100-8 4 4 0 000 8zm6 4v-1a4 4 0 00-3-3.87M7 10a4 4 0 108 0 4 4 0 00-8 0z" />
                        </svg>
                    </div>
                    <span class="text-xs text-gray-500">Team collaboration</span>
                </div>

                <div class="flex flex-col items-center gap-2">
                    <div class="w-10 h-10 rounded-xl bg-purple-50 flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-purple-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 19V6l8-2v13M9 19c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zm8-2c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2z" />
                        </svg>
                    </div>
                    <span class="text-xs text-gray-500">Progress analytics</span>
                </div>
            </div>
        </div>
    </div>
</template>