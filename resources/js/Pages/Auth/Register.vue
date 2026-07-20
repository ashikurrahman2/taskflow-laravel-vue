<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({
    name: '',
    email: '',
    password: '',
});

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <Head title="Sign up" />

    <div class="min-h-screen flex bg-gray-50">

        <!-- LEFT PANEL -->
        <div class="hidden lg:flex lg:w-1/2 relative overflow-hidden bg-gradient-to-br from-indigo-500 via-indigo-600 to-purple-700">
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
        <div class="w-full lg:w-1/2 flex items-center justify-center p-8">
            <div class="w-full max-w-sm">
                <h2 class="text-2xl font-bold text-gray-900 mb-1">Create your account</h2>
                <p class="text-sm text-gray-500 mb-8">Start managing tasks like a pro — it's free forever</p>

                <form @submit.prevent="submit" class="space-y-4">
                    <!-- Name -->
                    <div>
                        <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Full name</label>
                        <input
                            id="name"
                            v-model="form.name"
                            type="text"
                            placeholder="Alex Morgan"
                            class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                            required
                            autofocus
                            autocomplete="name"
                        />
                        <p v-if="form.errors.name" class="text-xs text-red-600 mt-1">{{ form.errors.name }}</p>
                    </div>

                    <!-- Email -->
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Work email</label>
                        <input
                            id="email"
                            v-model="form.email"
                            type="email"
                            placeholder="you@company.com"
                            class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                            required
                            autocomplete="username"
                        />
                        <p v-if="form.errors.email" class="text-xs text-red-600 mt-1">{{ form.errors.email }}</p>
                    </div>

                    <!-- Password -->
                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                        <input
                            id="password"
                            v-model="form.password"
                            type="password"
                            placeholder="Min. 8 characters"
                            class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                            required
                            autocomplete="new-password"
                        />
                        <p v-if="form.errors.password" class="text-xs text-red-600 mt-1">{{ form.errors.password }}</p>
                    </div>

                    <!-- Submit -->
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full py-3 rounded-full bg-indigo-600 text-white font-semibold text-sm hover:bg-indigo-700 transition disabled:opacity-50"
                    >
                        Create account
                    </button>

                    <p class="text-xs text-gray-500 text-center">
                        By creating an account, you agree to our
                        <a href="#" class="text-indigo-600 hover:underline">Terms</a>
                        and
                        <a href="#" class="text-indigo-600 hover:underline">Privacy Policy</a>
                    </p>

                    <p class="text-sm text-gray-600 text-center">
                        Already have an account?
                        <Link :href="route('login')" class="text-indigo-600 font-medium hover:underline">Sign in</Link>
                    </p>
                </form>
            </div>
        </div>
    </div>
</template>