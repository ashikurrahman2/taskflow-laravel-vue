<script setup>
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    task: Object,
});

const page = usePage();
const activeTab = ref('overview');

// ------------------------------------------------------------------
// Sidebar / header state (mirrors Dashboard.vue)
// ------------------------------------------------------------------
const showHeaderMenu = ref(false);
const showSidebarMenu = ref(false);
const showMobileSidebar = ref(false);

const logout = () => {
    router.post(route('logout'));
};

// Static sidebar/demo content — same as Dashboard.vue.
// If you want this wired to real data, move it into a shared
// layout component instead of duplicating it per page.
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
    'In Progress': 'bg-blue-50 text-blue-600',
    'In Review': 'bg-purple-50 text-purple-600',
    Todo: 'bg-gray-100 text-gray-500',
    Done: 'bg-green-50 text-green-600',
    Cancelled: 'bg-gray-100 text-gray-400',
};

const priorityStyles = {
    High: 'text-orange-500',
    Urgent: 'text-red-500',
    Medium: 'text-amber-500',
    Low: 'text-gray-400',
};

const projectStyles = {
    indigo: 'bg-indigo-50 text-indigo-600',
    purple: 'bg-purple-50 text-purple-600',
    green: 'bg-green-50 text-green-600',
    red: 'bg-red-50 text-red-600',
    blue: 'bg-blue-50 text-blue-600',
    amber: 'bg-amber-50 text-amber-600',
};

const avatarColors = [
    'bg-indigo-100 text-indigo-600',
    'bg-green-100 text-green-600',
    'bg-purple-100 text-purple-600',
    'bg-amber-100 text-amber-600',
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

    <div class="min-h-screen flex bg-gray-50">

        <!-- Mobile overlay -->
        <div
            v-if="showMobileSidebar"
            @click="showMobileSidebar = false"
            class="fixed inset-0 bg-black/40 z-30 lg:hidden"
        ></div>

        <!-- SIDEBAR -->
        <aside
            class="w-64 bg-white border-r border-gray-200 flex flex-col fixed inset-y-0 left-0 z-40 transform transition-transform duration-200 lg:static lg:translate-x-0"
            :class="showMobileSidebar ? 'translate-x-0' : '-translate-x-full'"
        >
            <div class="flex items-center justify-between px-6 py-5">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-indigo-600 flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-white" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M13 2L3 14h7v8l10-12h-7z" />
                        </svg>
                    </div>
                    <span class="font-semibold text-gray-900">TaskFlow</span>
                </div>
                <button @click="showMobileSidebar = false" class="lg:hidden text-gray-400 text-xl leading-none">×</button>
            </div>

            <nav class="px-3 space-y-1">
                <Link :href="route('tasks.index')" class="flex items-center gap-3 px-3 py-2 rounded-lg text-gray-600 text-sm hover:bg-gray-50">
                    <span>Dashboard</span>
                </Link>
                <Link :href="route('tasks.mine')" class="flex items-center justify-between px-3 py-2 rounded-lg bg-indigo-600 text-white text-sm font-medium">
                    <span>My Tasks</span>
                </Link>
                <a href="#" class="flex items-center gap-3 px-3 py-2 rounded-lg text-gray-600 text-sm hover:bg-gray-50">
                    <span>Profile</span>
                </a>
                <a href="#" class="flex items-center gap-3 px-3 py-2 rounded-lg text-gray-600 text-sm hover:bg-gray-50">
                    <span>Settings</span>
                </a>
            </nav>

            <div class="px-6 mt-8 mb-3">
                <p class="text-xs font-semibold text-gray-400 tracking-wide">PROJECTS</p>
            </div>
            <div class="px-3 space-y-1">
                <a v-for="p in projects" :key="p.name" href="#" class="flex items-center justify-between px-3 py-2 rounded-lg text-gray-600 text-sm hover:bg-gray-50">
                    <span class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full" :class="p.color"></span>
                        {{ p.name }}
                    </span>
                    <span class="text-xs text-gray-400">{{ p.count }}</span>
                </a>
            </div>

            <!-- Sidebar user + logout dropdown -->
            <div class="mt-auto border-t border-gray-200 p-4 relative">
                <button
                    @click="showSidebarMenu = !showSidebarMenu"
                    class="w-full flex items-center gap-3 text-left"
                >
                    <div class="w-9 h-9 rounded-full bg-indigo-100 flex items-center justify-center text-xs font-semibold text-indigo-600 shrink-0">AM</div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium text-gray-900 truncate">Alex Morgan</p>
                        <p class="text-xs text-gray-400 truncate">alex@taskflow.io</p>
                    </div>
                    <span class="text-gray-400 text-xs">⋯</span>
                </button>

                <div
                    v-if="showSidebarMenu"
                    class="absolute bottom-16 left-4 right-4 bg-white border border-gray-200 rounded-lg shadow-lg py-1 z-10"
                >
                    <Link
                        :href="route('profile.edit')"
                        class="block px-3 py-2 text-sm text-gray-700 hover:bg-gray-50"
                    >
                        Profile
                    </Link>
                    <button
                        @click="logout"
                        class="w-full text-left px-3 py-2 text-sm text-red-600 hover:bg-red-50"
                    >
                        Log out
                    </button>
                </div>
            </div>
        </aside>

        <!-- MAIN -->
        <div class="flex-1 flex flex-col min-w-0 lg:ml-0">

            <!-- Header -->
            <header class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between px-3 sm:px-5 py-2 sm:py-2.5 border-b border-gray-200 bg-white">
                <div class="flex items-center gap-3">
                    <button @click="showMobileSidebar = true" class="lg:hidden text-gray-500 shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <div class="min-w-0">
                        <Link :href="route('tasks.index')" class="text-xs text-gray-400 hover:text-gray-600">← Back to tasks</Link>
                        <h1 class="text-base sm:text-lg font-bold text-gray-900 mt-0.5">Task Detail</h1>
                        <p class="text-xs sm:text-sm text-gray-500 truncate">
                            {{ displayId(task.id) }} · {{ task.project?.name ?? 'No project' }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 sm:gap-3">
                    <!-- Header avatar + logout dropdown -->
                    <div class="relative shrink-0">
                        <button
                            @click="showHeaderMenu = !showHeaderMenu"
                            class="w-9 h-9 rounded-full bg-indigo-100 flex items-center justify-center text-xs font-semibold text-indigo-600"
                        >
                            AM
                        </button>

                        <div
                            v-if="showHeaderMenu"
                            class="absolute right-0 mt-2 w-44 bg-white border border-gray-200 rounded-lg shadow-lg py-1 z-10"
                        >
                            <div class="px-3 py-2 border-b border-gray-100">
                                <p class="text-sm font-medium text-gray-900">Alex Morgan</p>
                                <p class="text-xs text-gray-400">alex@taskflow.io</p>
                            </div>
                            <Link
                                :href="route('profile.edit')"
                                class="block px-3 py-2 text-sm text-gray-700 hover:bg-gray-50"
                            >
                                Profile
                            </Link>
                            <button
                                @click="logout"
                                class="w-full text-left px-3 py-2 text-sm text-red-600 hover:bg-red-50"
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
                    <div class="bg-white rounded-xl border border-gray-200 p-5 sm:p-6 min-w-0">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-xs font-medium bg-gray-100 text-gray-500 rounded-full px-2 py-1">
                                    {{ displayId(task.id) }}
                                </span>
                                <span
                                    v-if="task.project"
                                    class="text-xs font-medium rounded-full px-2 py-1"
                                    :class="projectStyles[task.project.color] ?? 'bg-gray-100 text-gray-500'"
                                >
                                    {{ task.project.name }}
                                </span>
                            </div>
                            <button
                                @click="router.get(route('tasks.index'), { edit: task.id })"
                                class="text-xs font-medium text-indigo-600 hover:text-indigo-700 flex items-center gap-1 shrink-0"
                            >
                                ✎ Edit
                            </button>
                        </div>

                        <h2 class="text-lg sm:text-xl font-bold text-gray-900 mt-3">{{ task.title }}</h2>

                        <div class="flex items-center gap-2 flex-wrap mt-3">
                            <span class="text-xs font-medium px-2 py-1 rounded-full" :class="statusStyles[task.status]">
                                {{ task.status }}
                            </span>
                            <span class="text-xs font-medium" :class="priorityStyles[task.priority]">● {{ task.priority }}</span>
                            <span
                                v-for="tag in task.tags ?? []"
                                :key="tag"
                                class="text-xs font-medium bg-gray-100 text-gray-500 rounded-full px-2 py-1"
                            >
                                {{ tag }}
                            </span>
                        </div>

                        <p class="text-sm text-gray-600 mt-4 leading-relaxed">
                            {{ task.description || 'No description provided.' }}
                        </p>

                        <!-- Tabs -->
                        <div class="flex items-center gap-5 mt-6 border-b border-gray-100">
                            <button
                                @click="activeTab = 'overview'"
                                class="text-sm font-medium pb-2 border-b-2 -mb-px"
                                :class="activeTab === 'overview' ? 'text-indigo-600 border-indigo-600' : 'text-gray-400 border-transparent'"
                            >
                                Overview
                            </button>
                            <button
                                @click="activeTab = 'activity'"
                                class="text-sm font-medium pb-2 border-b-2 -mb-px"
                                :class="activeTab === 'activity' ? 'text-indigo-600 border-indigo-600' : 'text-gray-400 border-transparent'"
                            >
                                Activity
                            </button>
                        </div>

                        <!-- Overview / comments -->
                        <div v-if="activeTab === 'overview'" class="mt-5">
                            <p class="text-xs font-semibold text-gray-400 tracking-wide mb-3">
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
                                    <div class="flex-1 bg-gray-50 rounded-lg px-3 py-2 min-w-0">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-sm font-medium text-gray-900">{{ c.author_name }}</span>
                                            <div class="flex items-center gap-2 shrink-0">
                                                <span class="text-xs text-gray-400 whitespace-nowrap">{{ timeAgo(c.created_at) }}</span>
                                                <button @click="deleteComment(c)" class="text-xs text-gray-300 hover:text-red-500">✕</button>
                                            </div>
                                        </div>
                                        <p class="text-sm text-gray-600 mt-1 break-words">{{ c.body }}</p>
                                    </div>
                                </div>

                                <p v-if="task.comments.length === 0" class="text-sm text-gray-400 text-center py-4">
                                    No comments yet.
                                </p>
                            </div>

                            <form @submit.prevent="submitComment" class="flex items-start gap-3 mt-5">
                                <div class="w-7 h-7 rounded-full bg-indigo-100 flex items-center justify-center text-[11px] font-semibold text-indigo-600 shrink-0">
                                    {{ initials(page.props.auth?.user?.name) }}
                                </div>
                                <div class="flex-1 flex flex-col sm:flex-row gap-2">
                                    <div class="flex-1">
                                        <input
                                            v-model="commentForm.body"
                                            type="text"
                                            placeholder="Add a comment..."
                                            class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                                        />
                                        <p v-if="commentForm.errors.body" class="text-xs text-red-500 mt-1">{{ commentForm.errors.body }}</p>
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
                        <div v-else class="mt-5 text-sm text-gray-400 text-center py-8">
                            Activity log isn't tracked yet.
                        </div>
                    </div>

                    <!-- SIDEBAR (task details / attachments) -->
                    <div class="space-y-4">
                        <div class="bg-white rounded-xl border border-gray-200 p-5">
                            <p class="text-xs font-semibold text-gray-400 tracking-wide mb-4">DETAILS</p>
                            <div class="space-y-3 text-sm">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-gray-400 text-xs shrink-0">Assignee</span>
                                    <span v-if="task.assigned_to" class="flex items-center gap-1.5 min-w-0">
                                        <span class="w-5 h-5 rounded-full bg-indigo-100 flex items-center justify-center text-[9px] font-semibold text-indigo-600 shrink-0">
                                            {{ initials(task.assigned_to) }}
                                        </span>
                                        <span class="text-gray-700 text-xs font-medium truncate">{{ task.assigned_to }}</span>
                                    </span>
                                    <span v-else class="text-gray-400 text-xs">Unassigned</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-400 text-xs">Due Date</span>
                                    <span class="text-gray-700 text-xs font-medium">
                                        📅 {{ task.due_date ? task.due_date.split('T')[0] : '—' }}
                                    </span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-400 text-xs">Project</span>
                                    <span
                                        v-if="task.project"
                                        class="text-xs font-medium rounded-full px-2 py-0.5"
                                        :class="projectStyles[task.project.color] ?? 'bg-gray-100 text-gray-500'"
                                    >
                                        {{ task.project.name }}
                                    </span>
                                    <span v-else class="text-gray-400 text-xs">—</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-400 text-xs">Created</span>
                                    <span class="text-gray-700 text-xs font-medium">{{ task.created_at.split('T')[0] }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-400 text-xs">Comments</span>
                                    <span class="text-gray-700 text-xs font-medium">💬 {{ task.comments.length }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-400 text-xs">Attachments</span>
                                    <span class="text-gray-700 text-xs font-medium">📎 {{ task.attachments.length }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="bg-white rounded-xl border border-gray-200 p-5">
                            <p class="text-xs font-semibold text-gray-400 tracking-wide mb-4">ATTACHMENTS (10MB)</p>

                            <div class="space-y-2">
                                <div v-for="a in task.attachments" :key="a.id" class="flex items-center justify-between gap-2 text-sm">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="shrink-0">📎</span>
                                        <div class="min-w-0">
                                            <p class="text-gray-700 text-xs font-medium truncate">{{ a.original_filename }}</p>
                                            <p class="text-gray-400 text-[11px]">{{ a.human_size }}</p>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <a :href="a.url" target="_blank" class="text-gray-400 hover:text-indigo-600 text-xs">↗</a>
                                        <button @click="deleteAttachment(a)" class="text-gray-300 hover:text-red-500 text-xs">✕</button>
                                    </div>
                                </div>

                                <p v-if="task.attachments.length === 0" class="text-xs text-gray-400 text-center py-3">
                                    No attachments yet.
                                </p>
                            </div>

                            <input ref="fileInput" type="file" class="hidden" @change="onFileChange" />
                            <button
                                @click="pickFile"
                                :disabled="attachmentForm.processing"
                                class="w-full mt-3 text-xs font-medium text-gray-600 border border-dashed border-gray-300 rounded-lg py-2 hover:bg-gray-50 disabled:opacity-50"
                            >
                                {{ attachmentForm.processing ? 'Uploading…' : '⬆ Upload file' }}
                            </button>
                            <p v-if="attachmentForm.errors.file" class="text-xs text-red-500 mt-1">{{ attachmentForm.errors.file }}</p>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
</template>