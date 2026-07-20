<script setup>
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref, watch, computed } from 'vue';

// ------------------------------------------------------------------
// Props coming from TaskController@index (Inertia::render('Dashboard', [...]))
// ------------------------------------------------------------------
const props = defineProps({
    tasks: Object,      // paginator: { data: [...], links, from, to, total, ... }
    filters: Object,    // { status, priority, search, sort, direction }
    users: Array,       // [{ id, name }, ...]
    statuses: Array,    // Task::STATUSES
    priorities: Array,  // Task::PRIORITIES
});

const search = ref(props.filters?.search ?? '');
const statusFilter = ref(props.filters?.status ?? '');
const priorityFilter = ref(props.filters?.priority ?? '');

const showHeaderMenu = ref(false);
const showSidebarMenu = ref(false);
const showMobileSidebar = ref(false);
const showTaskModal = ref(false);
const editingTask = ref(null); // null = creating, otherwise the task being edited

const logout = () => {
    router.post(route('logout'));
};

// ------------------------------------------------------------------
// Static sidebar/demo content — NOT wired to a backend table yet.
// If you want real numbers here, add a `projects` table + a
// `stats` payload from the controller and swap these out.
// ------------------------------------------------------------------
const projects = [
    { name: 'Platform', count: 12, color: 'bg-blue-500' },
    { name: 'Growth', count: 8, color: 'bg-purple-500' },
    { name: 'Infrastructure', count: 5, color: 'bg-green-500' },
    { name: 'Design', count: 3, color: 'bg-red-500' },
];

// Derived from the CURRENT PAGE of tasks only (paginator gives us `total`
// for the grand total, but per-status counts need every row, not just the
// current page). Good enough for an "at a glance" card; for exact figures,
// compute counts in the controller and pass them as props instead.
const stats = computed(() => {
    const total = props.tasks?.total ?? 0;
    const pageData = props.tasks?.data ?? [];
    const doneOnPage = pageData.filter((t) => t.status === 'Done').length;
    const inProgressOnPage = pageData.filter((t) => t.status === 'In Progress').length;
    const overdueOnPage = pageData.filter(
        (t) => t.due_date && new Date(t.due_date) < new Date() && t.status !== 'Done'
    ).length;

    return [
        { label: 'Total Tasks', value: total, color: 'indigo' },
        { label: 'Completed (page)', value: doneOnPage, color: 'green' },
        { label: 'In Progress (page)', value: inProgressOnPage, color: 'amber' },
        { label: 'Overdue (page)', value: overdueOnPage, color: 'red' },
    ];
});

// ------------------------------------------------------------------
// UI-only display config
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

// ------------------------------------------------------------------
// Filtering / sorting / searching -> pushes to the server via Inertia
// so the `tasks` prop always reflects the real, current query.
// ------------------------------------------------------------------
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
    searchTimeout = setTimeout(applyFilters, 350); // debounce typing
});
watch([statusFilter, priorityFilter], applyFilters);

function sortBy(column) {
    const direction =
        props.filters?.sort === column && props.filters?.direction === 'asc' ? 'desc' : 'asc';

    router.get(
        route('tasks.index'),
        {
            ...props.filters,
            sort: column,
            direction,
        },
        { preserveState: true, preserveScroll: true, replace: true }
    );
}

function goToPage(url) {
    if (!url) return;
    router.get(url, {}, { preserveState: true, preserveScroll: true });
}

// ------------------------------------------------------------------
// Row click -> navigate to the task's own detail page
// ------------------------------------------------------------------
function viewTask(task) {
    router.get(route('tasks.show', task.id));
}

// ------------------------------------------------------------------
// Create / Edit form (one form + one modal handles both)
// ------------------------------------------------------------------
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

function deleteTask(task) {
    if (!confirm(`Delete "${task.title}"?`)) return;
    router.delete(route('tasks.destroy', task.id), { preserveScroll: true });
}
</script>

<template>
    <Head title="Dashboard" />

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
                <a href="#" class="flex items-center gap-3 px-3 py-2 rounded-lg bg-indigo-600 text-white text-sm font-medium">
                    <span>Dashboard</span>
                </a>
                <a href="#" class="flex items-center justify-between px-3 py-2 rounded-lg text-gray-600 text-sm hover:bg-gray-50">
                    <span>My Tasks</span>
                </a>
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
            <header class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between px-4 sm:px-8 py-4 sm:py-5 border-b border-gray-200 bg-white">
                <div class="flex items-center gap-3">
                    <button @click="showMobileSidebar = true" class="lg:hidden text-gray-500 shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg font-bold text-gray-900">Dashboard</h1>
                        <p class="text-xs sm:text-sm text-gray-500 truncate">Good morning, Alex — here's what's happening</p>
                    </div>
                </div>

                <div class="flex items-center gap-2 sm:gap-3">
                    <button
                        @click="openCreateModal"
                        class="hidden sm:flex items-center gap-1 bg-indigo-600 text-white text-sm font-medium px-4 py-2 rounded-lg hover:bg-indigo-700 whitespace-nowrap"
                    >
                        + New Task
                    </button>
                    <button
                        @click="openCreateModal"
                        class="sm:hidden flex items-center justify-center bg-indigo-600 text-white w-9 h-9 rounded-lg shrink-0"
                    >
                        +
                    </button>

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

            <main class="p-4 sm:p-8 space-y-6">

                <!-- Stat cards -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                    <div v-for="s in stats" :key="s.label" class="bg-white rounded-xl border border-gray-200 p-4 sm:p-5">
                        <div class="flex items-center justify-between mb-3">
                            <div class="w-9 h-9 rounded-lg flex items-center justify-center"
                                 :class="{
                                    'bg-indigo-50': s.color === 'indigo',
                                    'bg-green-50': s.color === 'green',
                                    'bg-amber-50': s.color === 'amber',
                                    'bg-red-50': s.color === 'red',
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
                        <p class="text-xl sm:text-2xl font-bold text-gray-900">{{ s.value }}</p>
                        <p class="text-xs text-gray-500">{{ s.label }}</p>
                    </div>
                </div>

                <!-- Table card -->
                <div class="bg-white rounded-xl border border-gray-200">
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 p-4 border-b border-gray-100">
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Search tasks..."
                            class="flex-1 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                        />
                        <div class="flex gap-2">
                            <select
                                v-model="statusFilter"
                                class="flex-1 sm:flex-none rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-600"
                            >
                                <option value="">All statuses</option>
                                <option v-for="s in props.statuses" :key="s" :value="s">{{ s }}</option>
                            </select>
                            <select
                                v-model="priorityFilter"
                                class="flex-1 sm:flex-none rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-600"
                            >
                                <option value="">All priorities</option>
                                <option v-for="p in props.priorities" :key="p" :value="p">{{ p }}</option>
                            </select>
                        </div>
                        <span class="text-xs text-gray-400 whitespace-nowrap self-start sm:self-auto">
                            {{ props.tasks.total }} tasks
                        </span>
                    </div>

                    <!-- Desktop / tablet table -->
                    <div class="hidden md:block overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="text-left text-xs text-gray-400 border-b border-gray-100">
                                    <th class="px-4 py-3 font-medium w-8">
                                        <input type="checkbox" class="rounded border-gray-300" />
                                    </th>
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
                                    v-for="t in props.tasks.data"
                                    :key="t.id"
                                    @click="viewTask(t)"
                                    class="border-b border-gray-50 hover:bg-gray-50/60 cursor-pointer"
                                >
                                    <td class="px-4 py-3"><input type="checkbox" class="rounded border-gray-300" @click.stop /></td>
                                    <td class="px-2 py-3 text-gray-400 text-xs">{{ t.id }}</td>
                                    <td class="px-2 py-3">
                                        <p class="font-medium text-gray-900">{{ t.title }}</p>
                                    </td>
                                    <td class="px-2 py-3">
                                        <select
                                            :value="t.status"
                                            @change="updateStatus(t, $event.target.value)"
                                            @click.stop
                                            class="text-xs font-medium px-2 py-1 rounded-full whitespace-nowrap border-0 cursor-pointer"
                                            :class="statusStyles[t.status]"
                                        >
                                            <option v-for="s in props.statuses" :key="s" :value="s">{{ s }}</option>
                                        </select>
                                    </td>
                                    <td class="px-2 py-3">
                                        <span
                                            class="text-xs font-medium whitespace-nowrap"
                                            :class="priorityStyles[t.priority]"
                                        >
                                            ● {{ t.priority }}
                                        </span>
                                    </td>
                                    <td class="px-2 py-3">
                                        <div class="flex items-center gap-2" v-if="t.assigned_to">
                                            <div
                                                class="w-6 h-6 rounded-full bg-indigo-100 flex items-center justify-center text-[10px] font-semibold text-indigo-600 shrink-0"
                                            >
                                                {{ t.assigned_to.charAt(0) }}
                                            </div>
                                            <span class="text-gray-600 text-xs">{{ t.assigned_to }}</span>
                                        </div>
                                        <span v-else class="text-gray-400 text-xs">Unassigned</span>
                                    </td>
                                    <td class="px-2 py-3 text-gray-500 text-xs whitespace-nowrap">
                                        📅 {{ t.due_date ? t.due_date.split('T')[0] : '—' }}
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <button class="text-indigo-500 hover:text-indigo-700 mr-2" @click.stop="editTask(t)">✎</button>
                                        <button class="text-red-500 hover:text-red-700" @click.stop="deleteTask(t)">🗑</button>
                                    </td>
                                </tr>

                                <tr v-if="props.tasks.data.length === 0">
                                    <td colspan="8" class="text-center text-gray-400 text-sm py-10">No tasks found.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile card list -->
                    <div class="md:hidden divide-y divide-gray-50">
                        <div
                            v-for="t in props.tasks.data"
                            :key="t.id"
                            @click="viewTask(t)"
                            class="p-4 cursor-pointer"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-start gap-2 min-w-0">
                                    <input type="checkbox" class="rounded border-gray-300 mt-1 shrink-0" @click.stop />
                                    <div class="min-w-0">
                                        <p class="text-[11px] text-gray-400">#{{ t.id }}</p>
                                        <p class="font-medium text-gray-900 text-sm">{{ t.title }}</p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <button class="text-indigo-500" @click.stop="editTask(t)">✎</button>
                                    <button class="text-red-500" @click.stop="deleteTask(t)">🗑</button>
                                </div>
                            </div>

                            <div class="flex items-center justify-between mt-3 pl-6">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-medium px-2 py-1 rounded-full" :class="statusStyles[t.status]">
                                        {{ t.status }}
                                    </span>
                                    <span class="text-xs font-medium" :class="priorityStyles[t.priority]">
                                        ● {{ t.priority }}
                                    </span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <div
                                        v-if="t.assigned_to"
                                        class="w-6 h-6 rounded-full bg-indigo-100 flex items-center justify-center text-[10px] font-semibold text-indigo-600"
                                    >
                                        {{ t.assigned_to.charAt(0) }}
                                    </div>
                                    <span class="text-gray-500 text-xs">
                                        📅 {{ t.due_date ? t.due_date.split('T')[0] : '—' }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div v-if="props.tasks.data.length === 0" class="text-center text-gray-400 text-sm py-10">
                            No tasks found.
                        </div>
                    </div>

                    <!-- Pagination -->
                    <div class="flex flex-col sm:flex-row items-center justify-between gap-3 px-4 py-3 border-t border-gray-100 text-xs text-gray-500">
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
                                    : 'border-gray-200 text-gray-600 hover:bg-gray-50 disabled:opacity-40'"
                            ></button>
                        </div>
                    </div>
                </div>
            </main>
        </div>

        <!-- CREATE / EDIT TASK MODAL -->
        <div
            v-if="showTaskModal"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
        >
            <!-- Backdrop -->
            <div
                @click="closeTaskModal"
                class="fixed inset-0 bg-black/40"
            ></div>

            <!-- Modal card -->
            <div class="relative bg-white rounded-xl border border-gray-200 shadow-xl w-full max-w-lg max-h-[90vh] flex flex-col">

                <!-- Header -->
                <div class="flex items-start justify-between px-6 py-5 border-b border-gray-100">
                    <div>
                        <h2 class="text-base font-bold text-gray-900">
                            {{ editingTask ? 'Edit Task' : 'Create New Task' }}
                        </h2>
                        <p class="text-xs text-gray-500 mt-0.5">
                            {{ editingTask ? 'Update the details below' : 'Add a new task to your project' }}
                        </p>
                    </div>
                    <button
                        @click="closeTaskModal"
                        class="w-7 h-7 rounded-full bg-gray-100 text-gray-500 hover:bg-gray-200 flex items-center justify-center text-sm shrink-0"
                    >
                        ×
                    </button>
                </div>

                <!-- Body -->
                <form id="task-form" @submit.prevent="submitTask" class="px-6 py-5 space-y-4 overflow-y-auto">

                    <!-- Task Title -->
                    <div>
                        <label for="title" class="block text-xs font-semibold text-gray-700 mb-1.5">Task Title</label>
                        <input
                            id="title"
                            v-model="form.title"
                            type="text"
                            placeholder="e.g. Redesign the onboarding flow"
                            class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                        />
                        <p v-if="form.errors.title" class="text-xs text-red-500 mt-1">{{ form.errors.title }}</p>
                    </div>

                    <!-- Description -->
                    <div>
                        <label for="description" class="block text-xs font-semibold text-gray-700 mb-1.5">Description</label>
                        <textarea
                            id="description"
                            v-model="form.description"
                            rows="3"
                            placeholder="Add a detailed description of this task..."
                            class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500 resize-none"
                        ></textarea>
                        <p v-if="form.errors.description" class="text-xs text-red-500 mt-1">{{ form.errors.description }}</p>
                    </div>

                    <!-- Status / Priority -->
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="status" class="block text-xs font-semibold text-gray-700 mb-1.5">Status</label>
                            <select
                                id="status"
                                v-model="form.status"
                                class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-700 focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option v-for="opt in props.statuses" :key="opt" :value="opt">{{ opt }}</option>
                            </select>
                        </div>
                        <div>
                            <label for="priority" class="block text-xs font-semibold text-gray-700 mb-1.5">Priority</label>
                            <select
                                id="priority"
                                v-model="form.priority"
                                class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-700 focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option v-for="opt in props.priorities" :key="opt" :value="opt">{{ opt }}</option>
                            </select>
                        </div>
                    </div>

                    <!-- Assignee / Due Date -->
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="assigned_to" class="block text-xs font-semibold text-gray-700 mb-1.5">Assignee</label>
                            <select
                                id="assigned_to"
                                v-model="form.assigned_to"
                                class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-700 focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">Unassigned</option>
                                <option v-for="u in props.users" :key="u.id" :value="u.name">{{ u.name }}</option>
                            </select>
                            <p v-if="form.errors.assigned_to" class="text-xs text-red-500 mt-1">{{ form.errors.assigned_to }}</p>
                        </div>
                        <div>
                            <label for="due_date" class="block text-xs font-semibold text-gray-700 mb-1.5">Due Date</label>
                            <input
                                id="due_date"
                                v-model="form.due_date"
                                type="date"
                                class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-700 focus:border-indigo-500 focus:ring-indigo-500"
                            />
                            <p v-if="form.errors.due_date" class="text-xs text-red-500 mt-1">{{ form.errors.due_date }}</p>
                        </div>
                    </div>
                </form>

                <!-- Footer -->
                <div class="flex items-center justify-between px-6 py-4 border-t border-gray-100 bg-gray-50/50 rounded-b-xl">
                    <button
                        @click="closeTaskModal"
                        type="button"
                        class="text-sm font-medium text-gray-600 hover:text-gray-800 px-4 py-2"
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