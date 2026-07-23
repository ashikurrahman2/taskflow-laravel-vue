<script setup>
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { ref, watch, computed, onMounted } from 'vue';
import Swal from 'sweetalert2'; // SweetAlert2 ইম্পোর্ট করা হয়েছে

const props = defineProps({
    tasks: Object,
    filters: Object,
    users: Array,
    statuses: Array,
    priorities: Array,
});

const page = usePage();
const currentUser = computed(() => page.props.auth?.user);

function initials(name) {
    if (!name) return '?';
    return name.split(' ').map((w) => w[0]).join('').slice(0, 2).toUpperCase();
}

// Dark mode 
const isDark = ref(false);

function applyTheme(dark) {
    document.documentElement.classList.toggle('dark', dark);
}

function toggleTheme() {
    isDark.value = !isDark.value;
    localStorage.setItem('theme', isDark.value ? 'dark' : 'light');
    applyTheme(isDark.value);
}

onMounted(() => {
    const saved = localStorage.getItem('theme');
    isDark.value = saved
        ? saved === 'dark'
        : window.matchMedia('(prefers-color-scheme: dark)').matches;
    applyTheme(isDark.value);
});

const search = ref(props.filters?.search ?? '');
const statusFilter = ref(props.filters?.status ?? '');
const priorityFilter = ref(props.filters?.priority ?? '');

const showHeaderMenu = ref(false);
const showSidebarMenu = ref(false);
const showMobileSidebar = ref(false);
const showTaskModal = ref(false);
const editingTask = ref(null);

const logout = () => {
    router.post(route('logout'));
};

const projects = [
    { name: 'Platform', count: 12, color: 'bg-blue-500' },
    { name: 'Growth', count: 8, color: 'bg-purple-500' },
    { name: 'Infrastructure', count: 5, color: 'bg-green-500' },
    { name: 'Design', count: 3, color: 'bg-red-500' },
];


function normalizeStatus(s) {
    return (s ?? '').toString().trim().toLowerCase();
}

const stats = computed(() => {
    const total = props.tasks?.total ?? 0;
    const pageData = props.tasks?.data ?? [];

    const doneOnPage = pageData.filter((t) => normalizeStatus(t.status) === 'done').length;
    const inProgressOnPage = pageData.filter((t) => normalizeStatus(t.status) === 'in progress').length;
    const overdueOnPage = pageData.filter(
        (t) => t.due_date && new Date(t.due_date) < new Date() && normalizeStatus(t.status) !== 'done'
    ).length;

    return [
        { label: 'Total Tasks', value: total, color: 'indigo' },
        { label: 'Completed (page)', value: doneOnPage, color: 'green' },
        { label: 'In Progress (page)', value: inProgressOnPage, color: 'amber' },
        { label: 'Overdue (page)', value: overdueOnPage, color: 'red' },
    ];
});

const statusStyles = {
    'In Progress': 'bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400',
    'In Review': 'bg-purple-50 text-purple-600 dark:bg-purple-500/10 dark:text-purple-400',
    Todo: 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400',
    Done: 'bg-green-50 text-green-600 dark:bg-green-500/10 dark:text-green-400',
    Cancelled: 'bg-gray-100 text-gray-400 dark:bg-gray-800 dark:text-gray-500',
};

const priorityStyles = {
    High: 'text-orange-500 dark:text-orange-400',
    Urgent: 'text-red-500 dark:text-red-400',
    Medium: 'text-amber-500 dark:text-amber-400',
    Low: 'text-gray-400 dark:text-gray-500',
};

function applyFilters() {
    router.get(
        route('tasks.index'),
        {
            search: search.value || undefined,
            status: statusFilter.value || undefined,
            priority: priorityFilter.value || undefined,
            sort: props.filters?.sort,
            direction: props.filters?.direction,
        },
        { preserveState: true, preserveScroll: true, replace: true }
    );
}

let searchTimeout = null;
watch(search, () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(applyFilters, 350);
});
watch([statusFilter, priorityFilter], applyFilters);

function sortBy(column) {
    const direction =
        props.filters?.sort === column && props.filters?.direction === 'asc' ? 'desc' : 'asc';

    router.get(
        route('tasks.index'),
        { ...props.filters, sort: column, direction },
        { preserveState: true, preserveScroll: true, replace: true }
    );
}

function goToPage(url) {
    if (!url) return;
    router.get(url, {}, { preserveState: true, preserveScroll: true });
}

function viewTask(task) {
    router.get(route('tasks.show', task.id));
}

const form = useForm({
    title: '',
    description: '',
    status: 'Todo',
    priority: 'Medium',
    assigned_to: '',
    due_date: '',
});

function openCreateModal() {
    editingTask.value = null;
    form.reset();
    form.clearErrors();
    form.status = 'Todo';
    form.priority = 'Medium';
    showTaskModal.value = true;
}

function editTask(task) {
    editingTask.value = task;
    form.clearErrors();
    form.title = task.title;
    form.description = task.description ?? '';
    form.status = task.status;
    form.priority = task.priority;
    form.assigned_to = task.assigned_to ?? '';
    form.due_date = task.due_date ? task.due_date.split('T')[0] : '';
    showTaskModal.value = true;
}

function closeTaskModal() {
    showTaskModal.value = false;
    editingTask.value = null;
    form.reset();
    form.clearErrors();
}

function submitTask() {
    if (editingTask.value) {
        form.put(route('tasks.update', editingTask.value.id), {
            preserveScroll: true,
            onSuccess: () => closeTaskModal(),
        });
    } else {
        form.post(route('tasks.store'), {
            preserveScroll: true,
            onSuccess: () => closeTaskModal(),
        });
    }
}

function updateStatus(task, status) {
    router.patch(
        route('tasks.updateStatus', task.id),
        { status },
        { preserveScroll: true, preserveState: true }
    );
}

// DeleteTask with SweetAlert2
function deleteTask(task) {
    Swal.fire({
        title: 'Are you sure?',
        text: `You want to delete "${task.title}"?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444', // Red-500
        cancelButtonColor: '#6366f1',  // Indigo-500
        confirmButtonText: 'Yes, delete it!',
        background: isDark.value ? '#1f2937' : '#ffffff',
        color: isDark.value ? '#f3f4f6' : '#111827',
    }).then((result) => {
        if (result.isConfirmed) {
            router.delete(route('tasks.destroy', task.id), {
                preserveScroll: true,
                onSuccess: () => {
                    Swal.fire({
                        title: 'Deleted!',
                        text: 'Task has been deleted.',
                        icon: 'success',
                        timer: 1500,
                        showConfirmButton: false,
                        background: isDark.value ? '#1f2937' : '#ffffff',
                        color: isDark.value ? '#f3f4f6' : '#111827',
                    });
                }
            });
        }
    });
}
</script>

<template>
    <Head title="Dashboard" />

    <div class="min-h-screen flex bg-gray-50 dark:bg-gray-950 transition-colors">

        <!-- Mobile overlay -->
        <div
            v-if="showMobileSidebar"
            @click="showMobileSidebar = false"
            class="fixed inset-0 bg-black/40 z-30 lg:hidden"
        ></div>

        <!-- SIDEBAR -->
        <aside
            class="w-64 bg-white dark:bg-gray-900 border-r border-gray-200 dark:border-gray-800 flex flex-col fixed inset-y-0 left-0 z-40 transform transition-transform duration-200 lg:static lg:translate-x-0"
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
                <button @click="showMobileSidebar = false" class="lg:hidden text-gray-400 dark:text-gray-500 text-xl leading-none">×</button>
            </div>

            <nav class="px-3 space-y-1">
                <a href="#" class="flex items-center gap-3 px-3 py-2 rounded-lg bg-indigo-600 text-white text-sm font-medium">
                    <span>Dashboard</span>
                </a>
                <a href="#" class="flex items-center justify-between px-3 py-2 rounded-lg text-gray-600 dark:text-gray-400 text-sm hover:bg-gray-50 dark:hover:bg-gray-800">
                    <span>My Tasks</span>
                </a>
                <a href="#" class="flex items-center gap-3 px-3 py-2 rounded-lg text-gray-600 dark:text-gray-400 text-sm hover:bg-gray-50 dark:hover:bg-gray-800">
                    <span>Profile</span>
                </a>
                <a href="#" class="flex items-center gap-3 px-3 py-2 rounded-lg text-gray-600 dark:text-gray-400 text-sm hover:bg-gray-50 dark:hover:bg-gray-800">
                    <span>Settings</span>
                </a>
            </nav>

            <div class="px-6 mt-8 mb-3">
                <p class="text-xs font-semibold text-gray-400 dark:text-gray-500 tracking-wide">PROJECTS</p>
            </div>
            <div class="px-3 space-y-1">
                <a v-for="p in projects" :key="p.name" href="#" class="flex items-center justify-between px-3 py-2 rounded-lg text-gray-600 dark:text-gray-400 text-sm hover:bg-gray-50 dark:hover:bg-gray-800">
                    <span class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full" :class="p.color"></span>
                        {{ p.name }}
                    </span>
                    <span class="text-xs text-gray-400 dark:text-gray-500">{{ p.count }}</span>
                </a>
            </div>

            <!-- Sidebar user + logout dropdown -->
            <div class="mt-auto border-t border-gray-200 dark:border-gray-800 p-4 relative">
                <button
                    @click="showSidebarMenu = !showSidebarMenu"
                    class="w-full flex items-center gap-3 text-left"
                >
                    <div class="w-9 h-9 rounded-full bg-indigo-100 dark:bg-indigo-500/20 flex items-center justify-center text-xs font-semibold text-indigo-600 dark:text-indigo-400 shrink-0">{{ initials(currentUser?.name) }}</div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium text-gray-900 dark:text-gray-100 truncate">{{ currentUser?.name }}</p>
                        <p class="text-xs text-gray-400 dark:text-gray-500 truncate">{{ currentUser?.email }}</p>
                    </div>
                    <span class="text-gray-400 dark:text-gray-500 text-xs">⋯</span>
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
            <header class="flex items-center justify-between px-4 sm:px-8 py-3 sm:py-5 border-b border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900">
                <!-- Left Section: Menu button + Title -->
                <div class="flex items-center gap-2 sm:gap-3 min-w-0">
                    <button @click="showMobileSidebar = true" class="lg:hidden text-gray-500 dark:text-gray-400 shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg font-bold text-gray-900 dark:text-gray-100 truncate">Dashboard</h1>
                        <!-- মোবাইলে সাবটাইটেল হাইড করা হয়েছে জায়গা বাঁচানোর জন্য, বড় স্ক্রিনে দেখা যাবে -->
                        <p class="hidden xs:block text-[10px] sm:text-sm text-gray-500 dark:text-gray-400 truncate">
                            Good morning, {{ currentUser?.name?.split(' ')[0] }}
                        </p>
                    </div>
                </div>

                <!-- Right Section: Icons + Actions -->
                <div class="flex items-center gap-1.5 sm:gap-3 shrink-0">
                    <!-- Dark mode toggle -->
                    <button
                        @click="toggleTheme"
                        class="w-8 h-8 sm:w-9 sm:h-9 rounded-lg flex items-center justify-center text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 shrink-0"
                    >
                        <svg v-if="isDark" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 sm:w-5 sm:h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                        <svg v-else xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 sm:w-5 sm:h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                        </svg>
                    </button>

                    <!-- New Task Button -->
                    <button
                        @click="openCreateModal"
                        class="hidden sm:flex items-center gap-1 bg-indigo-600 text-white text-sm font-medium px-4 py-2 rounded-lg hover:bg-indigo-700 whitespace-nowrap"
                    >
                        + New Task
                    </button>
                    <button
                        @click="openCreateModal"
                        class="sm:hidden flex items-center justify-center bg-indigo-600 text-white w-8 h-8 rounded-lg shrink-0 text-lg font-bold"
                    >
                        +
                    </button>

                    <!-- Header avatar + logout dropdown -->
                    <div class="relative shrink-0 ml-1">
                        <button
                            @click="showHeaderMenu = !showHeaderMenu"
                            class="w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-indigo-100 dark:bg-indigo-500/20 flex items-center justify-center text-[10px] sm:text-xs font-semibold text-indigo-600 dark:text-indigo-400 border border-indigo-200 dark:border-indigo-800/50"
                        >
                            {{ initials(currentUser?.name) }}
                        </button>

                        <!-- Dropdown Menu -->
                        <div
                            v-if="showHeaderMenu"
                            class="absolute right-0 mt-2 w-44 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg shadow-lg py-1 z-50"
                        >
                            <div class="px-3 py-2 border-b border-gray-100 dark:border-gray-700">
                                <p class="text-sm font-medium text-gray-900 dark:text-gray-100 truncate">{{ currentUser?.name }}</p>
                                <p class="text-xs text-gray-400 dark:text-gray-500 truncate">{{ currentUser?.email }}</p>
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

            <main class="p-4 sm:p-8 space-y-6">

                <!-- Stat cards -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                    <div v-for="s in stats" :key="s.label" class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4 sm:p-5">
                        <div class="flex items-center justify-between mb-3">
                            <div class="w-9 h-9 rounded-lg flex items-center justify-center"
                                 :class="{
                                    'bg-indigo-50 dark:bg-indigo-500/10': s.color === 'indigo',
                                    'bg-green-50 dark:bg-green-500/10': s.color === 'green',
                                    'bg-amber-50 dark:bg-amber-500/10': s.color === 'amber',
                                    'bg-red-50 dark:bg-red-500/10': s.color === 'red',
                                 }">
                                <span class="w-2.5 h-2.5 rounded-full"
                                      :class="{
                                        'bg-indigo-500': s.color === 'indigo',
                                        'bg-green-500': s.color === 'green',
                                        'bg-amber-500': s.color === 'amber',
                                        'bg-red-500': s.color === 'red',
                                      }"></span>
                            </div>
                        </div>
                        <p class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-gray-100">{{ s.value }}</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ s.label }}</p>
                    </div>
                </div>

                <!-- Table card -->
                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800">
                    <!-- Search & Filter Header -->
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 p-4 border-b border-gray-100 dark:border-gray-800">
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Search tasks..."
                            class="flex-1 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-gray-100 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                        />
                        <div class="flex gap-2">
                            <select v-model="statusFilter" class="flex-1 sm:flex-none rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 px-3 py-2 text-sm text-gray-600 dark:text-gray-300">
                                <option value="">All statuses</option>
                                <option v-for="s in props.statuses" :key="s" :value="s">{{ s }}</option>
                            </select>
                            <select v-model="priorityFilter" class="flex-1 sm:flex-none rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 px-3 py-2 text-sm text-gray-600 dark:text-gray-300">
                                <option value="">All priorities</option>
                                <option v-for="p in props.priorities" :key="p" :value="p">{{ p }}</option>
                            </select>
                        </div>
                        <span class="text-xs text-gray-400 dark:text-gray-500 whitespace-nowrap self-start sm:self-auto">
                            {{ props.tasks.total }} tasks
                        </span>
                    </div>

                    <!-- Table Wrapper -->
                    <div class="overflow-hidden">
                        
                        <!-- 1. DESKTOP VIEW -->
                        <div class="hidden md:block overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead>
                                    <tr class="text-left text-xs text-gray-400 dark:text-gray-500 border-b border-gray-100 dark:border-gray-800">
                                        <th class="px-4 py-3 font-medium w-8"><input type="checkbox" class="rounded border-gray-300 dark:border-gray-600" /></th>
                                        <th class="px-2 py-3 font-medium">ID</th>
                                        <th class="px-2 py-3 font-medium cursor-pointer" @click="sortBy('title')">TASK</th>
                                        <th class="px-2 py-3 font-medium cursor-pointer" @click="sortBy('status')">STATUS</th>
                                        <th class="px-2 py-3 font-medium cursor-pointer" @click="sortBy('priority')">PRIORITY</th>
                                        <th class="px-2 py-3 font-medium">ASSIGNEE</th>
                                        <th class="px-2 py-3 font-medium cursor-pointer" @click="sortBy('due_date')">DUE DATE</th>
                                        <th class="px-4 py-3 font-medium text-right">ACTIONS</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="(t, index) in props.tasks.data"
                                        :key="t.id"
                                        @click="viewTask(t)"
                                        class="border-b border-gray-50 dark:border-gray-800/60 hover:bg-gray-50/60 dark:hover:bg-gray-800/40 cursor-pointer"
                                    >
                                        <td class="px-4 py-3"><input type="checkbox" class="rounded border-gray-300 dark:border-gray-600" @click.stop /></td>
                                        <td class="px-2 py-3 text-gray-400 dark:text-gray-500 text-xs">
                                            {{ (props.tasks.current_page - 1) * props.tasks.per_page + index + 1 }}
                                        </td>
                                        <td class="px-2 py-3">
                                            <p class="font-medium text-gray-900 dark:text-gray-100">{{ t.title }}</p>
                                        </td>
                                        <td class="px-2 py-3 text-xs font-medium">
                                            <span @click.stop class="px-2 py-1 rounded-full whitespace-nowrap" :class="statusStyles[t.status]">
                                                {{ t.status }}
                                            </span>
                                        </td>
                                        <td class="px-2 py-3">
                                            <span class="text-xs font-medium whitespace-nowrap" :class="priorityStyles[t.priority]">
                                                ● {{ t.priority }}
                                            </span>
                                        </td>
                                        <td class="px-2 py-3">
                                            <div class="flex items-center gap-2" v-if="t.assigned_to">
                                                <div class="w-6 h-6 rounded-full bg-indigo-100 dark:bg-indigo-500/20 flex items-center justify-center text-[10px] font-semibold text-indigo-600 dark:text-indigo-400 shrink-0">
                                                    {{ t.assigned_to.charAt(0) }}
                                                </div>
                                                <span class="text-gray-600 dark:text-gray-400 text-xs truncate max-w-[100px]">{{ t.assigned_to }}</span>
                                            </div>
                                        </td>
                                        <td class="px-2 py-3 text-gray-500 dark:text-gray-400 text-xs whitespace-nowrap">
                                            📅 {{ t.due_date ? t.due_date.split('T')[0] : '—' }}
                                        </td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap">
                                            <button class="text-indigo-500 hover:text-indigo-700 mr-2" @click.stop="editTask(t)">✎</button>
                                            <button class="text-red-500 hover:text-red-700" @click.stop="deleteTask(t)">🗑</button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- 2. SINGLE MOBILE VIEW (md:hidden) -->
                        <div class="md:hidden divide-y divide-gray-100 dark:divide-gray-800">
                            <div 
                                v-for="(t, index) in props.tasks.data" 
                                :key="'mob-'+t.id" 
                                @click="viewTask(t)"
                                class="p-4 bg-white dark:bg-gray-900 active:bg-gray-50 dark:active:bg-gray-800/60"
                            >
                                <div class="flex justify-between items-start mb-2">
                                    <div class="flex items-center gap-2">
                                        <input type="checkbox" class="rounded border-gray-300 dark:border-gray-600" @click.stop />
                                        <span class="text-gray-400 text-[10px] uppercase tracking-wider">
                                            #{{ (props.tasks.current_page - 1) * props.tasks.per_page + index + 1 }}
                                        </span>
                                    </div>
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full" :class="statusStyles[t.status]">
                                        {{ t.status }}
                                    </span>
                                </div>

                                <h4 class="font-bold text-gray-900 dark:text-gray-100 mb-3">{{ t.title }}</h4>

                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <div class="flex items-center gap-4">
                                        <div class="flex items-center gap-1.5" v-if="t.assigned_to">
                                            <div class="w-5 h-5 rounded-full bg-indigo-100 dark:bg-indigo-500/20 flex items-center justify-center text-[9px] font-bold text-indigo-600 dark:text-indigo-400">
                                                {{ t.assigned_to.charAt(0) }}
                                            </div>
                                            <span class="text-gray-500 dark:text-gray-400 text-[11px]">{{ t.assigned_to }}</span>
                                        </div>
                                        <span class="text-[11px] font-medium" :class="priorityStyles[t.priority]">
                                            ● {{ t.priority }}
                                        </span>
                                    </div>
                                    <span class="text-gray-400 dark:text-gray-500 text-[11px]">
                                        📅 {{ t.due_date ? t.due_date.split('T')[0] : '—' }}
                                    </span>
                                </div>

                                <div class="flex justify-end gap-6 mt-4 pt-3 border-t border-gray-50 dark:border-gray-800/60">
                                    <button class="text-indigo-500 text-sm flex items-center gap-1" @click.stop="editTask(t)">
                                        ✎ <span class="text-xs">Edit</span>
                                    </button>
                                    <button class="text-red-500 text-sm flex items-center gap-1" @click.stop="deleteTask(t)">
                                        🗑 <span class="text-xs">Delete</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Empty State -->
                        <div v-if="props.tasks.data.length === 0" class="text-center text-gray-400 dark:text-gray-500 text-sm py-10">
                            No tasks found.
                        </div>
                    </div>

                    <!-- Pagination -->
                    <div class="flex flex-col sm:flex-row items-center justify-between gap-3 px-4 py-3 border-t border-gray-100 dark:border-gray-800 text-xs text-gray-500 dark:text-gray-400">
                        <span>
                            Showing {{ props.tasks.from ?? 0 }}–{{ props.tasks.to ?? 0 }} of {{ props.tasks.total }} tasks
                        </span>
                        <div class="flex flex-wrap gap-1">
                            <button
                                v-for="link in props.tasks.links"
                                :key="link.label"
                                v-html="link.label"
                                @click="goToPage(link.url)"
                                :disabled="!link.url"
                                class="px-3 py-1 rounded-md border"
                                :class="link.active
                                    ? 'bg-indigo-600 text-white border-indigo-600'
                                    : 'border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800 disabled:opacity-40'"
                            ></button>
                        </div>
                    </div>
                </div>
            </main>
        </div>

        <!-- CREATE / EDIT TASK MODAL -->
        <div v-if="showTaskModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div @click="closeTaskModal" class="fixed inset-0 bg-black/40"></div>

            <div class="relative bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-xl w-full max-w-lg max-h-[90vh] flex flex-col">

                <div class="flex items-start justify-between px-6 py-5 border-b border-gray-100 dark:border-gray-800">
                    <div>
                        <h2 class="text-base font-bold text-gray-900 dark:text-gray-100">
                            {{ editingTask ? 'Edit Task' : 'Create New Task' }}
                        </h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                            {{ editingTask ? 'Update the details below' : 'Add a new task to your project' }}
                        </p>
                    </div>
                    <button
                        @click="closeTaskModal"
                        class="w-7 h-7 rounded-full bg-gray-100 dark:bg-gray-800 text-gray-500 dark:text-gray-400 hover:bg-gray-200 dark:hover:bg-gray-700 flex items-center justify-center text-sm shrink-0"
                    >
                        ×
                    </button>
                </div>

                <form id="task-form" @submit.prevent="submitTask" class="px-6 py-5 space-y-4 overflow-y-auto">
                    <div>
                        <label for="title" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Task Title</label>
                        <input
                            id="title"
                            v-model="form.title"
                            type="text"
                            placeholder="e.g. Redesign the onboarding flow"
                            class="w-full rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-gray-100 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                        />
                        <p v-if="form.errors.title" class="text-xs text-red-500 dark:text-red-400 mt-1">{{ form.errors.title }}</p>
                    </div>

                    <div>
                        <label for="description" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Description</label>
                        <textarea
                            id="description"
                            v-model="form.description"
                            rows="3"
                            placeholder="Add a detailed description of this task..."
                            class="w-full rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-gray-100 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500 resize-none"
                        ></textarea>
                        <p v-if="form.errors.description" class="text-xs text-red-500 dark:text-red-400 mt-1">{{ form.errors.description }}</p>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="status" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Status</label>
                            <select
                                id="status"
                                v-model="form.status"
                                class="w-full rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 px-3 py-2 text-sm text-gray-700 dark:text-gray-200 focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option v-for="opt in props.statuses" :key="opt" :value="opt">{{ opt }}</option>
                            </select>
                        </div>
                        <div>
                            <label for="priority" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Priority</label>
                            <select
                                id="priority"
                                v-model="form.priority"
                                class="w-full rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 px-3 py-2 text-sm text-gray-700 dark:text-gray-200 focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option v-for="opt in props.priorities" :key="opt" :value="opt">{{ opt }}</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="assigned_to" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Assignee</label>
                            <select
                                id="assigned_to"
                                v-model="form.assigned_to"
                                class="w-full rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 px-3 py-2 text-sm text-gray-700 dark:text-gray-200 focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">Unassigned</option>
                                <option v-for="u in props.users" :key="u.id" :value="u.name">{{ u.name }}</option>
                            </select>
                            <p v-if="form.errors.assigned_to" class="text-xs text-red-500 dark:text-red-400 mt-1">{{ form.errors.assigned_to }}</p>
                        </div>
                        <div>
                            <label for="due_date" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Due Date</label>
                            <input
                                id="due_date"
                                v-model="form.due_date"
                                type="date"
                                class="w-full rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 px-3 py-2 text-sm text-gray-700 dark:text-gray-200 focus:border-indigo-500 focus:ring-indigo-500"
                            />
                            <p v-if="form.errors.due_date" class="text-xs text-red-500 dark:text-red-400 mt-1">{{ form.errors.due_date }}</p>
                        </div>
                    </div>
                </form>

                <div class="flex items-center justify-between px-6 py-4 border-t border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 rounded-b-xl">
                    <button
                        @click="closeTaskModal"
                        type="button"
                        class="text-sm font-medium text-gray-600 dark:text-gray-300 hover:text-gray-800 dark:hover:text-gray-100 px-4 py-2"
                    >
                        Cancel
                    </button>
                    <button
                        form="task-form"
                        type="submit"
                        :disabled="form.processing"
                        class="flex items-center gap-1 bg-indigo-600 text-white text-sm font-medium px-4 py-2 rounded-lg hover:bg-indigo-700 disabled:opacity-60"
                    >
                        {{ editingTask ? 'Save Changes' : '+ Create Task' }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>