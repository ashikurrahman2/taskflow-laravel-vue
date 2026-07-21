<script setup>
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';

const props = defineProps({
    task: Object,
});

const page = usePage();
const activeTab = ref('overview');

// ------------------------------------------------------------------
// EDIT MODAL LOGIC
// ------------------------------------------------------------------
const showEditModal = ref(false);

const editForm = useForm({
    title: props.task.title,
    description: props.task.description || '',
    status: props.task.status,
    priority: props.task.priority,
    due_date: props.task.due_date ? props.task.due_date.split('T')[0] : '',
});

function openEditModal() {
    showEditModal.value = true;
}

function closeEditModal() {
    showEditModal.value = false;
    editForm.reset();
}

function submitUpdate() {
    editForm.put(route('tasks.update', props.task.id), {
        preserveScroll: true,
        onSuccess: () => {
            showEditModal.value = false;
        },
    });
}

// ------------------------------------------------------------------
// Dark mode
// ------------------------------------------------------------------
const isDark = ref(false);

function applyTheme(dark) {
    isDark.value = dark;
    document.documentElement.classList.toggle('dark', dark);
    localStorage.setItem('theme', dark ? 'dark' : 'light');
}

function toggleTheme() {
    applyTheme(!isDark.value);
}

onMounted(() => {
    const stored = localStorage.getItem('theme');
    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    applyTheme(stored ? stored === 'dark' : prefersDark);
});

// ------------------------------------------------------------------
// Sidebar / header state
// ------------------------------------------------------------------
const showHeaderMenu = ref(false);
const showSidebarMenu = ref(false);
const showMobileSidebar = ref(false);

const logout = () => {
    router.post(route('logout'));
};

const projects = [
    { name: 'Platform', count: 12, color: 'bg-blue-500' },
    { name: 'Growth', count: 8, color: 'bg-purple-500' },
    { name: 'Infrastructure', count: 5, color: 'bg-green-500' },
    { name: 'Design', count: 3, color: 'bg-red-500' },
];

// ------------------------------------------------------------------
// Comments
// ------------------------------------------------------------------
const commentForm = useForm({ body: '' });

function submitComment() {
    if (!commentForm.body.trim()) return;
    commentForm.post(route('tasks.comments.store', props.task.id), {
        preserveScroll: true,
        onSuccess: () => commentForm.reset(),
    });
}

function deleteComment(comment) {
    if (!confirm('Delete this comment?')) return;
    router.delete(route('comments.destroy', comment.id), { preserveScroll: true });
}

// ------------------------------------------------------------------
// Attachments
// ------------------------------------------------------------------
const attachmentForm = useForm({ file: null });
const fileInput = ref(null);

function pickFile() {
    fileInput.value?.click();
}

function onFileChange(e) {
    const file = e.target.files[0];
    if (!file) return;

    attachmentForm.file = file;
    attachmentForm.post(route('tasks.attachments.store', props.task.id), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            attachmentForm.reset();
            if (fileInput.value) fileInput.value.value = '';
        },
    });
}

function deleteAttachment(attachment) {
    if (!confirm(`Delete "${attachment.original_filename}"?`)) return;
    router.delete(route('attachments.destroy', attachment.id), { preserveScroll: true });
}

// ------------------------------------------------------------------
// Display helpers
// ------------------------------------------------------------------
const statusStyles = {
    'In Progress': 'bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400',
    'In Review': 'bg-purple-50 text-purple-600 dark:bg-purple-500/10 dark:text-purple-400',
    Todo: 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400',
    Done: 'bg-green-50 text-green-600 dark:bg-green-500/10 dark:text-green-400',
    Cancelled: 'bg-gray-100 text-gray-400 dark:bg-gray-700 dark:text-gray-500',
};

const priorityStyles = {
    High: 'text-orange-500 dark:text-orange-400',
    Urgent: 'text-red-500 dark:text-red-400',
    Medium: 'text-amber-500 dark:text-amber-400',
    Low: 'text-gray-400 dark:text-gray-500',
};

const projectStyles = {
    indigo: 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400',
    purple: 'bg-purple-50 text-purple-600 dark:bg-purple-500/10 dark:text-purple-400',
    green: 'bg-green-50 text-green-600 dark:bg-green-500/10 dark:text-green-400',
    red: 'bg-red-50 text-red-600 dark:bg-red-500/10 dark:text-red-400',
    blue: 'bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400',
    amber: 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400',
};

const avatarColors = [
    'bg-indigo-100 text-indigo-600 dark:bg-indigo-500/20 dark:text-indigo-400',
    'bg-green-100 text-green-600 dark:bg-green-500/20 dark:text-green-400',
    'bg-purple-100 text-purple-600 dark:bg-purple-500/20 dark:text-purple-400',
    'bg-amber-100 text-amber-600 dark:bg-amber-500/20 dark:text-amber-400',
];

function displayId(id) {
    return 'TF-' + String(id).padStart(3, '0');
}

function initials(name) {
    if (!name) return '?';
    return name
        .split(' ')
        .map((w) => w[0])
        .join('')
        .slice(0, 2)
        .toUpperCase();
}

function avatarColor(name) {
    if (!name) return avatarColors[0];
    const sum = name.split('').reduce((a, c) => a + c.charCodeAt(0), 0);
    return avatarColors[sum % avatarColors.length];
}

function timeAgo(dateStr) {
    const diff = (Date.now() - new Date(dateStr).getTime()) / 1000;
    if (diff < 60) return 'just now';
    if (diff < 3600) return Math.floor(diff / 60) + ' min ago';
    if (diff < 86400) return Math.floor(diff / 3600) + ' hours ago';
    return Math.floor(diff / 86400) + ' days ago';
}
</script>

<template>
    <Head :title="`Task ${displayId(task.id)}`" />

    <div class="min-h-screen flex bg-gray-50 dark:bg-gray-900 transition-colors">

        <!-- Mobile overlay -->
        <div
            v-if="showMobileSidebar"
            @click="showMobileSidebar = false"
            class="fixed inset-0 bg-black/40 z-30 lg:hidden"
        ></div>

        <!-- SIDEBAR -->
        <aside
            class="w-64 bg-white dark:bg-gray-800 border-r border-gray-200 dark:border-gray-700 flex flex-col fixed inset-y-0 left-0 z-40 transform transition-transform duration-200 lg:static lg:translate-x-0"
            :class="showMobileSidebar ? 'translate-x-0' : '-translate-x-full'"
        >
            <div class="flex items-center justify-between px-6 py-5">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-indigo-600 flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-white" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M13 2L3 14h7v8l10-12h-7z" />
                        </svg>
                    </div>
                    <span class="font-semibold text-gray-900 dark:text-gray-100">TaskFlow</span>
                </div>
                <button @click="showMobileSidebar = false" class="lg:hidden text-gray-400 text-xl leading-none">×</button>
            </div>

            <nav class="px-3 space-y-1">
                <Link :href="route('tasks.index')" class="flex items-center gap-3 px-3 py-2 rounded-lg text-gray-600 dark:text-gray-300 text-sm hover:bg-gray-50 dark:hover:bg-gray-700">
                    <span>Dashboard</span>
                </Link>
                <Link :href="route('tasks.mine')" class="flex items-center justify-between px-3 py-2 rounded-lg bg-indigo-600 text-white text-sm font-medium">
                    <span>My Tasks</span>
                </Link>
                <a href="#" class="flex items-center gap-3 px-3 py-2 rounded-lg text-gray-600 dark:text-gray-300 text-sm hover:bg-gray-50 dark:hover:bg-gray-700">
                    <span>Profile</span>
                </a>
                <a href="#" class="flex items-center gap-3 px-3 py-2 rounded-lg text-gray-600 dark:text-gray-300 text-sm hover:bg-gray-50 dark:hover:bg-gray-700">
                    <span>Settings</span>
                </a>
            </nav>

            <div class="px-6 mt-8 mb-3">
                <p class="text-xs font-semibold text-gray-400 dark:text-gray-500 tracking-wide">PROJECTS</p>
            </div>
            <div class="px-3 space-y-1">
                <a v-for="p in projects" :key="p.name" href="#" class="flex items-center justify-between px-3 py-2 rounded-lg text-gray-600 dark:text-gray-300 text-sm hover:bg-gray-50 dark:hover:bg-gray-700">
                    <span class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full" :class="p.color"></span>
                        {{ p.name }}
                    </span>
                    <span class="text-xs text-gray-400 dark:text-gray-500">{{ p.count }}</span>
                </a>
            </div>

            <!-- Sidebar user + logout dropdown -->
            <div class="mt-auto border-t border-gray-200 dark:border-gray-700 p-4 relative">
                <button
                    @click="showSidebarMenu = !showSidebarMenu"
                    class="w-full flex items-center gap-3 text-left"
                >
                    <div class="w-9 h-9 rounded-full bg-indigo-100 dark:bg-indigo-500/20 flex items-center justify-center text-xs font-semibold text-indigo-600 dark:text-indigo-400 shrink-0">{{ initials(page.props.auth?.user?.name) }}</div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium text-gray-900 dark:text-gray-100 truncate">{{ page.props.auth?.user?.name ?? 'Guest' }}</p>
                        <p class="text-xs text-gray-400 dark:text-gray-500 truncate">{{ page.props.auth?.user?.email ?? '' }}</p>
                    </div>
                    <span class="text-gray-400 text-xs">⋯</span>
                </button>

                <div
                    v-if="showSidebarMenu"
                    class="absolute bottom-16 left-4 right-4 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg shadow-lg py-1 z-10"
                >
                    <Link
                        :href="route('profile.edit')"
                        class="block px-3 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700"
                    >
                        Profile
                    </Link>
                    <button
                        @click="logout"
                        class="w-full text-left px-3 py-2 text-sm text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-500/10"
                    >
                        Log out
                    </button>
                </div>
            </div>
        </aside>

        <!-- MAIN -->
        <div class="flex-1 flex flex-col min-w-0 lg:ml-0">

            <!-- Header -->
            <header class="flex items-center justify-between gap-2 px-3 sm:px-5 py-2 sm:py-2.5 border-b border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800">
                <div class="flex items-center gap-3 min-w-0 flex-1">
                    <button @click="showMobileSidebar = true" class="lg:hidden text-gray-500 dark:text-gray-400 shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <div class="min-w-0">
                        <Link :href="route('tasks.index')" class="text-xs text-gray-400 dark:text-gray-500 hover:text-gray-600 dark:hover:text-gray-300">← Back to tasks</Link>
                        <h1 class="text-base sm:text-lg font-bold text-gray-900 dark:text-gray-100 mt-0.5">Task Detail</h1>
                        <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 truncate">
                            {{ displayId(task.id) }} · {{ task.project?.name ?? 'No project' }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                    <!-- Theme toggle -->
                    <button
                        @click="toggleTheme"
                        class="w-9 h-9 rounded-full flex items-center justify-center text-gray-500 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 shrink-0"
                        :aria-label="isDark ? 'Switch to light mode' : 'Switch to dark mode'"
                    >
                        <svg v-if="isDark" xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.36 6.36l-.71-.71M6.34 6.34l-.71-.71m12.02 0l-.71.71M6.34 17.66l-.71.71M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                        <svg v-else xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                        </svg>
                    </button>

                    <!-- Header avatar + logout dropdown -->
                    <div class="relative shrink-0">
                        <button
                            @click="showHeaderMenu = !showHeaderMenu"
                            class="w-9 h-9 rounded-full bg-indigo-100 dark:bg-indigo-500/20 flex items-center justify-center text-xs font-semibold text-indigo-600 dark:text-indigo-400"
                        >
                            {{ initials(page.props.auth?.user?.name) }}
                        </button>

                        <div
                            v-if="showHeaderMenu"
                            class="absolute right-0 mt-2 w-44 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg shadow-lg py-1 z-10"
                        >
                            <div class="px-3 py-2 border-b border-gray-100 dark:border-gray-700">
                                <p class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ page.props.auth?.user?.name ?? 'Guest' }}</p>
                                <p class="text-xs text-gray-400 dark:text-gray-500">{{ page.props.auth?.user?.email ?? '' }}</p>
                            </div>
                            <Link
                                :href="route('profile.edit')"
                                class="block px-3 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700"
                            >
                                Profile
                            </Link>
                            <button
                                @click="logout"
                                class="w-full text-left px-3 py-2 text-sm text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-500/10"
                            >
                                Log out
                            </button>
                        </div>
                    </div>
                </div>
            </header>

            <main class="p-4 sm:p-8">
                <div class="grid grid-cols-1 lg:grid-cols-[1fr_320px] gap-6 items-start">

                    <!-- MAIN CARD -->
                    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 sm:p-6 min-w-0">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-xs font-medium bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-400 rounded-full px-2 py-1">
                                    {{ displayId(task.id) }}
                                </span>
                                <span
                                    v-if="task.project"
                                    class="text-xs font-medium rounded-full px-2 py-1"
                                    :class="projectStyles[task.project.color] ?? 'bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-400'"
                                >
                                    {{ task.project.name }}
                                </span>
                            </div>
                            <!-- সংশোধিত এডিট বাটন -->
                            <button
                                @click="openEditModal"
                                class="text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:text-indigo-700 dark:hover:text-indigo-300 flex items-center gap-1 shrink-0"
                            >
                                ✎ Edit
                            </button>
                        </div>

                        <h2 class="text-lg sm:text-xl font-bold text-gray-900 dark:text-gray-100 mt-3">{{ task.title }}</h2>

                        <div class="flex items-center gap-2 flex-wrap mt-3">
                            <span class="text-xs font-medium px-2 py-1 rounded-full" :class="statusStyles[task.status]">
                                {{ task.status }}
                            </span>
                            <span class="text-xs font-medium" :class="priorityStyles[task.priority]">● {{ task.priority }}</span>
                            <span
                                v-for="tag in task.tags ?? []"
                                :key="tag"
                                class="text-xs font-medium bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-400 rounded-full px-2 py-1"
                            >
                                {{ tag }}
                            </span>
                        </div>

                        <p class="text-sm text-gray-600 dark:text-gray-300 mt-4 leading-relaxed">
                            {{ task.description || 'No description provided.' }}
                        </p>

                        <!-- Tabs -->
                        <div class="flex items-center gap-5 mt-6 border-b border-gray-100 dark:border-gray-700">
                            <button
                                @click="activeTab = 'overview'"
                                class="text-sm font-medium pb-2 border-b-2 -mb-px"
                                :class="activeTab === 'overview' ? 'text-indigo-600 dark:text-indigo-400 border-indigo-600 dark:border-indigo-400' : 'text-gray-400 dark:text-gray-500 border-transparent'"
                            >
                                Overview
                            </button>
                            <button
                                @click="activeTab = 'activity'"
                                class="text-sm font-medium pb-2 border-b-2 -mb-px"
                                :class="activeTab === 'activity' ? 'text-indigo-600 dark:text-indigo-400 border-indigo-600 dark:border-indigo-400' : 'text-gray-400 dark:text-gray-500 border-transparent'"
                            >
                                Activity
                            </button>
                        </div>

                        <!-- Overview / comments -->
                        <div v-if="activeTab === 'overview'" class="mt-5">
                            <p class="text-xs font-semibold text-gray-400 dark:text-gray-500 tracking-wide mb-3">
                                COMMENTS ({{ task.comments.length }})
                            </p>

                            <div class="space-y-4">
                                <div v-for="c in task.comments" :key="c.id" class="flex items-start gap-3">
                                    <div
                                        class="w-7 h-7 rounded-full flex items-center justify-center text-[11px] font-semibold shrink-0"
                                        :class="avatarColor(c.author_name)"
                                    >
                                        {{ initials(c.author_name) }}
                                    </div>
                                    <div class="flex-1 bg-gray-50 dark:bg-gray-700/50 rounded-lg px-3 py-2 min-w-0">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ c.author_name }}</span>
                                            <div class="flex items-center gap-2 shrink-0">
                                                <span class="text-xs text-gray-400 dark:text-gray-500 whitespace-nowrap">{{ timeAgo(c.created_at) }}</span>
                                                <button @click="deleteComment(c)" class="text-xs text-gray-300 dark:text-gray-500 hover:text-red-500 dark:hover:text-red-400">✕</button>
                                            </div>
                                        </div>
                                        <p class="text-sm text-gray-600 dark:text-gray-300 mt-1 break-words">{{ c.body }}</p>
                                    </div>
                                </div>

                                <p v-if="task.comments.length === 0" class="text-sm text-gray-400 dark:text-gray-500 text-center py-4">
                                    No comments yet.
                                </p>
                            </div>

                            <form @submit.prevent="submitComment" class="flex items-start gap-3 mt-5">
                                <div class="w-7 h-7 rounded-full bg-indigo-100 dark:bg-indigo-500/20 flex items-center justify-center text-[11px] font-semibold text-indigo-600 dark:text-indigo-400 shrink-0">
                                    {{ initials(page.props.auth?.user?.name) }}
                                </div>
                                <div class="flex-1 flex flex-col sm:flex-row gap-2">
                                    <div class="flex-1">
                                        <input
                                            v-model="commentForm.body"
                                            type="text"
                                            placeholder="Add a comment..."
                                            class="w-full rounded-lg border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100 placeholder-gray-400 dark:placeholder-gray-500 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                                        />
                                        <p v-if="commentForm.errors.body" class="text-xs text-red-500 dark:text-red-400 mt-1">{{ commentForm.errors.body }}</p>
                                    </div>
                                    <button
                                        type="submit"
                                        :disabled="commentForm.processing || !commentForm.body.trim()"
                                        class="text-sm font-medium text-white bg-indigo-600 rounded-lg px-4 py-2 hover:bg-indigo-700 disabled:opacity-50 shrink-0"
                                    >
                                        Send
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- Activity (not tracked yet) -->
                        <div v-else class="mt-5 text-sm text-gray-400 dark:text-gray-500 text-center py-8">
                            Activity log isn't tracked yet.
                        </div>
                    </div>

                    <!-- SIDEBAR (task details / attachments) -->
                    <div class="space-y-4">
                        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
                            <p class="text-xs font-semibold text-gray-400 dark:text-gray-500 tracking-wide mb-4">DETAILS</p>
                            <div class="space-y-3 text-sm">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-gray-400 dark:text-gray-500 text-xs shrink-0">Assignee</span>
                                    <span v-if="task.assigned_to" class="flex items-center gap-1.5 min-w-0">
                                        <span class="w-5 h-5 rounded-full bg-indigo-100 dark:bg-indigo-500/20 flex items-center justify-center text-[9px] font-semibold text-indigo-600 dark:text-indigo-400 shrink-0">
                                            {{ initials(task.assigned_to) }}
                                        </span>
                                        <span class="text-gray-700 dark:text-gray-300 text-xs font-medium truncate">{{ task.assigned_to }}</span>
                                    </span>
                                    <span v-else class="text-gray-400 dark:text-gray-500 text-xs">Unassigned</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-400 dark:text-gray-500 text-xs">Due Date</span>
                                    <span class="text-gray-700 dark:text-gray-300 text-xs font-medium">
                                        📅 {{ task.due_date ? task.due_date.split('T')[0] : '—' }}
                                    </span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-400 dark:text-gray-500 text-xs">Project</span>
                                    <span
                                        v-if="task.project"
                                        class="text-xs font-medium rounded-full px-2 py-0.5"
                                        :class="projectStyles[task.project.color] ?? 'bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-400'"
                                    >
                                        {{ task.project.name }}
                                    </span>
                                    <span v-else class="text-gray-400 dark:text-gray-500 text-xs">—</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-400 dark:text-gray-500 text-xs">Created</span>
                                    <span class="text-gray-700 dark:text-gray-300 text-xs font-medium">{{ task.created_at.split('T')[0] }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-400 dark:text-gray-500 text-xs">Comments</span>
                                    <span class="text-gray-700 dark:text-gray-300 text-xs font-medium">💬 {{ task.comments.length }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-400 dark:text-gray-500 text-xs">Attachments</span>
                                    <span class="text-gray-700 dark:text-gray-300 text-xs font-medium">📎 {{ task.attachments.length }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
                            <p class="text-xs font-semibold text-gray-400 dark:text-gray-500 tracking-wide mb-4">ATTACHMENTS (10MB)</p>

                            <div class="space-y-2">
                                <div v-for="a in task.attachments" :key="a.id" class="flex items-center justify-between gap-2 text-sm">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="shrink-0">📎</span>
                                        <div class="min-w-0">
                                            <p class="text-gray-700 dark:text-gray-300 text-xs font-medium truncate">{{ a.original_filename }}</p>
                                            <p class="text-gray-400 dark:text-gray-500 text-[11px]">{{ a.human_size }}</p>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <a :href="a.url" target="_blank" class="text-gray-400 dark:text-gray-500 hover:text-indigo-600 dark:hover:text-indigo-400 text-xs">↗</a>
                                        <button @click="deleteAttachment(a)" class="text-gray-300 dark:text-gray-500 hover:text-red-500 dark:hover:text-red-400 text-xs">✕</button>
                                    </div>
                                </div>

                                <p v-if="task.attachments.length === 0" class="text-xs text-gray-400 dark:text-gray-500 text-center py-3">
                                    No attachments yet.
                                </p>
                            </div>

                            <input ref="fileInput" type="file" class="hidden" @change="onFileChange" />
                            <button
                                @click="pickFile"
                                :disabled="attachmentForm.processing"
                                class="w-full mt-3 text-xs font-medium text-gray-600 dark:text-gray-300 border border-dashed border-gray-300 dark:border-gray-600 rounded-lg py-2 hover:bg-gray-50 dark:hover:bg-gray-700 disabled:opacity-50"
                            >
                                {{ attachmentForm.processing ? 'Uploading…' : '⬆ Upload file' }}
                            </button>
                            <p v-if="attachmentForm.errors.file" class="text-xs text-red-500 dark:text-red-400 mt-1">{{ attachmentForm.errors.file }}</p>
                        </div>
                    </div>
                </div>
            </main>
        </div>

        <!-- EDIT MODAL (নতুন যোগ করা হয়েছে) -->
        <div v-if="showEditModal" class="fixed inset-0 z-[100] flex items-center justify-center p-4">
            <!-- Overlay -->
            <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" @click="closeEditModal"></div>
            
            <!-- Content -->
            <div class="relative bg-white dark:bg-gray-800 w-full max-w-lg rounded-2xl shadow-xl border border-gray-200 dark:border-gray-700 overflow-hidden transform transition-all">
                <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between bg-gray-50/50 dark:bg-gray-700/30">
                    <h3 class="text-base font-bold text-gray-900 dark:text-gray-100">Edit Task</h3>
                    <button @click="closeEditModal" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 text-xl">&times;</button>
                </div>

                <form @submit.prevent="submitUpdate" class="p-6 space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider mb-1.5">Task Title</label>
                        <input
                            v-model="editForm.title"
                            type="text"
                            class="w-full rounded-lg border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100 px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 outline-none"
                            required
                        />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider mb-1.5">Description</label>
                        <textarea
                            v-model="editForm.description"
                            rows="4"
                            class="w-full rounded-lg border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100 px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 outline-none"
                        ></textarea>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider mb-1.5">Status</label>
                            <select v-model="editForm.status" class="w-full rounded-lg border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100 px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 outline-none">
                                <option>Todo</option>
                                <option>In Progress</option>
                                <option>In Review</option>
                                <option>Done</option>
                                <option>Cancelled</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider mb-1.5">Priority</label>
                            <select v-model="editForm.priority" class="w-full rounded-lg border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100 px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 outline-none">
                                <option>Low</option>
                                <option>Medium</option>
                                <option>High</option>
                                <option>Urgent</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider mb-1.5">Due Date</label>
                        <input
                            v-model="editForm.due_date"
                            type="date"
                            class="w-full rounded-lg border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100 px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 outline-none"
                        />
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-700 mt-2">
                        <button
                            type="button"
                            @click="closeEditModal"
                            class="px-4 py-2 text-sm font-medium text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 rounded-lg transition-colors"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="editForm.processing"
                            class="px-6 py-2 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-sm transition-all disabled:opacity-50"
                        >
                            {{ editForm.processing ? 'Saving...' : 'Save Changes' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>