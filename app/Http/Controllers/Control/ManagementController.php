<?php

namespace App\Http\Controllers\Control;

use App\Http\Controllers\Controller;
use App\Models\FieldTask;
use App\Models\Invoice;
use App\Models\Message;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\User;
use App\Models\VerificationOrder;
use Illuminate\Support\Facades\Schema;

class ManagementController extends Controller
{
    public function organizations()
    {
        $organizations = Schema::hasTable('organizations')
            ? Organization::with('owner')->latest()->paginate(50)
            : collect();

        return view('control.organizations.index', compact('organizations'));
    }

    public function permissions()
    {
        $permissions = Schema::hasTable('permissions')
            ? Permission::latest()->paginate(50)
            : collect();

        return view('control.permissions.index', compact('permissions'));
    }

    public function fieldTasks()
    {
        $tasks = Schema::hasTable('field_tasks')
            ? FieldTask::with(['organization', 'project', 'assignee'])->latest()->paginate(50)
            : collect();

        return view('control.field-tasks.index', compact('tasks'));
    }

    public function messages()
    {
        $messages = Schema::hasTable('messages')
            ? Message::with(['sender', 'recipient'])->latest()->paginate(50)
            : collect();

        return view('control.messages.index', compact('messages'));
    }

    public function message(Message $message)
    {
        return view('control.messages.show', compact('message'));
    }

    public function invoices()
    {
        $invoices = Schema::hasTable('invoices')
            ? Invoice::with(['user', 'order'])->latest()->paginate(50)
            : collect();

        return view('control.invoices.index', compact('invoices'));
    }

    public function invoice(Invoice $invoice)
    {
        return view('control.invoices.show', compact('invoice'));
    }

    public function users()
    {
        $users = Schema::hasTable('users')
            ? User::latest()->paginate(50)
            : collect();

        return view('control.users.index', compact('users'));
    }

    public function orders()
    {
        $orders = Schema::hasTable('verification_orders')
            ? VerificationOrder::with(['user', 'service', 'assignedStaff'])->latest()->paginate(50)
            : collect();

        return view('control.orders.index', compact('orders'));
    }
}
