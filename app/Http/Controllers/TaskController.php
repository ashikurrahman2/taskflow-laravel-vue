<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TaskController extends Controller
{
    public function index(Request $request)
    {
        $sort = in_array($request->input('sort'), ['title', 'status', 'priority', 'due_date', 'created_at'])
            ? $request->input('sort')
            : 'due_date';
        $direction = $request->input('direction') === 'desc' ? 'desc' : 'asc';

        $tasks = Task::query()
            ->where('user_id', $request->user()->id) 
            ->status($request->input('status'))
            ->priority($request->input('priority'))
            ->when($request->input('search'), fn ($q, $search) => $q->where('title', 'like', "%{$search}%"))
            ->orderBy($sort, $direction)
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Dashboard', [
            'tasks' => $tasks,
            'filters' => $request->only(['status', 'priority', 'search', 'sort', 'direction']),
            'users' => User::select('id', 'name')->get(),
            'statuses' => Task::STATUSES,
            'priorities' => Task::PRIORITIES,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['required', 'in:' . implode(',', Task::STATUSES)],
            'priority' => ['required', 'in:' . implode(',', Task::PRIORITIES)],
            'due_date' => ['nullable', 'date'],
            'assigned_to' => ['nullable', 'string', 'max:255'],
        ]);

        $request->user()->tasks()->create($data); 

        return back()->with('success', 'Task created.');
    }

    public function mine(Request $request)
    {
        $task = Task::where('user_id', $request->user()->id)
            ->where('assigned_to', $request->user()->name)
            ->orderBy('due_date')
            ->first();

        if (! $task) {
            $task = Task::where('user_id', $request->user()->id)
                ->orderBy('created_at')
                ->first();
        }

        if (! $task) {
            return redirect()->route('tasks.index')->with('error', 'No tasks yet.');
        }

        return redirect()->route('tasks.show', $task);
    }

    public function show(Request $request, Task $task)
    {
        abort_unless($task->user_id === $request->user()->id, 403);

        $task->load(['project', 'comments', 'attachments']);

        return Inertia::render('TaskDetail', [
            'task' => $task,
        ]);
    }

    public function update(Request $request, Task $task)
    {
        abort_unless($task->user_id === $request->user()->id, 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['required', 'in:' . implode(',', Task::STATUSES)],
            'priority' => ['required', 'in:' . implode(',', Task::PRIORITIES)],
            'due_date' => ['nullable', 'date'],
            'assigned_to' => ['nullable', 'string', 'max:255'],
        ]);

        $task->update($data);

        return back()->with('success', 'Task updated.');
    }

    public function updateStatus(Request $request, Task $task)
    {
        abort_unless($task->user_id === $request->user()->id, 403);

        $data = $request->validate([
            'status' => ['required', 'in:' . implode(',', Task::STATUSES)],
        ]);

        $task->update($data);

        return back()->with('success', 'Status updated.');
    }

    public function destroy(Request $request, Task $task)
    {
        abort_unless($task->user_id === $request->user()->id, 403);

        $task->delete();

        return back()->with('success', 'Task deleted.');
    }
}