<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { ref, nextTick } from 'vue';

const props = defineProps({
    email: String,
});

const form = useForm({
    otp: '',
});

const digits = ref(['', '', '', '', '', '']);
const inputs = ref([]);

const onInput = (index, event) => {
    const value = event.target.value.replace(/\D/g, '');
    digits.value[index] = value.slice(-1);

    if (value && index < 5) {
        nextTick(() => inputs.value[index + 1]?.focus());
    }

    form.otp = digits.value.join('');
};

const onKeydown = (index, event) => {
    if (event.key === 'Backspace' && !digits.value[index] && index > 0) {
        inputs.value[index - 1]?.focus();
    }
};

const onPaste = (event) => {
    const pasted = event.clipboardData.getData('text').replace(/\D/g, '').slice(0, 6);
    if (!pasted) return;
    event.preventDefault();
    digits.value = pasted.split('').concat(Array(6).fill('')).slice(0, 6);
    form.otp = digits.value.join('');
    nextTick(() => {
        const last = Math.min(pasted.length, 5);
        inputs.value[last]?.focus();
    });
};

const submit = () => {
    form.post(route('otp.store'), {
        onError: () => {
            digits.value = ['', '', '', '', '', ''];
            form.otp = '';
            nextTick(() => inputs.value[0]?.focus());
        },
    });
};

const resend = () => {
    form.post(route('otp.resend'), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Verify code" />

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
        <div class="w-full lg:w-1/2 flex items-center justify-center p-6 sm:p-8">
            <div class="w-full max-w-sm">
                <div class="lg:hidden flex items-center gap-2 mb-8">
                    <div class="w-8 h-8 rounded-full bg-indigo-600 flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-white" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M13 2L3 14h7v8l10-12h-7z" />
                        </svg>
                    </div>
                    <span class="font-semibold text-lg text-gray-900">TaskFlow</span>
                </div>

                <h2 class="text-2xl font-bold text-gray-900 mb-1">Check your email</h2>
                <p class="text-sm text-gray-500 mb-8">
                    We sent a 6-digit verification code to
                    <span class="font-medium text-gray-700">{{ email }}</span>
                </p>

                <div v-if="form.recentlySuccessful || form.wasSuccessful" class="mb-4 text-xs text-green-600 bg-green-50 border border-green-200 rounded-lg px-3 py-2">
                    Code has been sent again.
                </div>

                <form @submit.prevent="submit" class="space-y-6">
                    <div>
                        <div class="flex justify-between gap-2 sm:gap-3" @paste="onPaste">
                            <input
                                v-for="(digit, index) in digits"
                                :key="index"
                                :ref="el => (inputs[index] = el)"
                                :value="digits[index]"
                                @input="onInput(index, $event)"
                                @keydown="onKeydown(index, $event)"
                                type="text"
                                inputmode="numeric"
                                maxlength="1"
                                class="w-11 h-12 sm:w-12 sm:h-14 text-center text-lg font-semibold rounded-lg border border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                            />
                        </div>
                        <p v-if="form.errors.otp" class="text-xs text-red-600 mt-2 text-center">{{ form.errors.otp }}</p>
                    </div>

                    <button
                        type="submit"
                        :disabled="form.processing || form.otp.length !== 6"
                        class="w-full py-3 rounded-full bg-indigo-600 text-white font-semibold text-sm hover:bg-indigo-700 transition disabled:opacity-50"
                    >
                        Verify & continue
                    </button>

                    <p class="text-sm text-gray-600 text-center">
                        Didn't receive the code?
                        <button type="button" @click="resend" class="text-indigo-600 font-medium hover:underline">
                            Resend code
                        </button>
                    </p>

                    <p class="text-sm text-center">
                        <Link :href="route('login')" class="text-gray-500 hover:underline">‹ Back to sign in</Link>
                    </p>
                </form>
            </div>
        </div>
    </div>
</template>