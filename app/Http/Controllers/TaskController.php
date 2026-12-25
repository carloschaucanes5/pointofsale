<?php

namespace App\Http\Controllers;

use App\Models\Config;
use App\Models\TaskResponse;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;

use App\Http\Requests\CustomerFormRequest;
use App\Models\Task;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;


class TaskController extends Controller
{
    public function __construct()
    {
    }


public function index(Request $request)
{
    $statusTask = $request->get('statusTask');
    $startDate = $request->get('startDate');
    $endDate = $request->get('endDate');
    $userTask = $request->get('userTask');

    if (!$startDate && !$endDate) {
        $startDate = Carbon::now()->startOfMonth()->format('Y-m-d');
        $endDate = Carbon::now()->endOfMonth()->format('Y-m-d');
    }

    $estados = explode(',', Config::where('key', '=', 'status_task')->first()->value);

    $users = User::where('status', '=', 1)->get();

    $users_id = auth()->user()->id;

    $query = trim($request->get('searchText'));

    $tasks = DB::table('task as ta')
        ->leftJoin('users as ua', 'ua.id', '=', 'ta.assigner_id')
        ->leftJoin('users as us', 'us.id', '=', 'ta.assignee_id')

        ->whereBetween('ta.created_at', [
            Carbon::parse($startDate)->startOfDay(),
            Carbon::parse($endDate)->endOfDay()
        ])

        // Tareas donde participa el usuario autenticado
        ->where(function ($q) use ($users_id) {
            $q->where('ta.assigner_id', '=', $users_id)
              ->orWhere('ta.assignee_id', '=', $users_id);
        })

        // Filtro por estado
        ->when($statusTask, function ($q) use ($statusTask) {
            $q->where('ta.status', 'LIKE', '%' . $statusTask . '%');
        })

        // Filtro por usuario asignador o responsable
        ->when($userTask, function ($q) use ($userTask) {
            $q->where(function ($subQuery) use ($userTask) {
                $subQuery->where('ta.assigner_id', '=', $userTask)
                         ->orWhere('ta.assignee_id', '=', $userTask);
            });
        })

        ->select(
            'ta.assignee_id as users_id',
            'ua.name as assigner_name',
            'ta.id as task_id',
            'ta.name as task_name',
            'ta.detail',
            'ta.start_at',
            'ta.updated_at',
            'ta.created_at',
            'ta.status',
            'ta.end_at',
            'us.name as assignee_name'
        )
        ->orderBy('ta.created_at', 'desc')
        ->paginate(7)
        ->appends([
            'statusTask' => $statusTask,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'userTask' => $userTask
        ]);

    return view('user.task.index', [
        'tasks' => $tasks,
        'searchText' => $query,
        'users_id' => $users_id,
        'users' => $users,
        'estados' => $estados,
        'startDate' => $startDate,
        'endDate' => $endDate,
        'statusTask' => $statusTask,
        'userTask' => $userTask
    ]);
}


    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $fechaInicial = now()->startOfMonth()->format('Y-m-d');
        $fechaFinal = now()->endOfMonth()->format('Y-m-d');
        $users = DB::table('users as us')
            ->select("id", "name", "role")
            ->where('us.status', "=", 1)
            ->get();

        $tasks = DB::table('config')
            ->select('key', 'value')
            ->where('key', '=', 'tasks_users')
            ->first()->value;

        $status = DB::table('config')
            ->select('key', 'value')
            ->where('key', '=', 'status_task')
            ->first()->value;
        return view("user.task.create", ['status' => explode(",", $status), 'users' => $users, 'tasks' => explode(",", $tasks), 'fechaInicial' => $fechaInicial, 'fechaFinal' => $fechaFinal]);
    }

    /**
     * Store a newly created resource in storage.
     */


    public function store(Request $request)
    {
        try {

            // Validación de los campos
            $request->validate([
                'assignee_id' => 'required|exists:users,id',
                'name' => 'required|string|max:255',
                'start_at' => 'required|date',
                'end_at' => 'required|date|after_or_equal:start_at',
                'detail' => 'required|string|max:1000',
            ], [
                'assignee_id.required' => 'Debes seleccionar un usuario.',
                'assignee_id.exists' => 'El usuario seleccionado no existe.',

                'name.required' => 'Debes seleccionar una tarea.',
                'name.string' => 'La tarea debe ser válida.',
                'name.max' => 'El nombre de la tarea es demasiado largo.',

                'start_at.required' => 'La fecha de inicio es obligatoria.',
                'start_at.date' => 'La fecha de inicio no es válida.',

                'end_at.required' => 'La fecha final es obligatoria.',
                'end_at.date' => 'La fecha final no es válida.',
                'end_at.after_or_equal' =>
                    'La fecha final debe ser igual o posterior a la fecha de inicio.',

                'detail.required' => 'El detalle de la tarea es obligatorio.',
                'detail.string' => 'El detalle debe ser texto.',
                'detail.max' => 'El detalle no puede superar los 1000 caracteres.',
            ]);

            // Validación adicional
            if (auth()->id() == $request->assignee_id) {

                return back()
                    ->withErrors([
                        'general' => 'No puedes asignarte esta tarea a ti mismo.'
                    ])
                    ->withInput();
            }

            // Crear tarea
            $task = new Task();

            $task->name = $request->name;
            $task->status = 'ASIGNADA';
            $task->assigner_id = auth()->id();
            $task->assignee_id = $request->assignee_id;
            $task->start_at = $request->start_at;
            $task->end_at = $request->end_at;
            $task->detail = $request->detail;

            $task->save();

            return redirect()
                ->route('user.task.index')
                ->with('success', 'Tarea creada correctamente.');

        } catch (\Exception $e) {

            // Guardar el error real en el log
            Log::error('Error al crear tarea: ' . $e->getMessage());

            // Mostrar un mensaje amigable
            return back()
                ->withErrors([
                    'general' => 'Ocurrió un error al crear la tarea.'
                ])
                ->withInput();
        }
    }


    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        return view('sale.customer.show', ['customer' => Customer::findOrFail($id)]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $users = DB::table('users as us')
            ->select("id", "name", "role")
            ->where('us.status', "=", 1)
            ->get();

        $tasks = DB::table('config')
            ->select('key', 'value')
            ->where('key', '=', 'tasks_users')
            ->first()->value;

        $status = DB::table('config')
            ->select('key', 'value')
            ->where('key', '=', 'status_task')
            ->first()->value;

        $task = Task::findOrFail($id);

        $responses = DB::table('task_responses as tr')
            ->join('users as us', 'us.id', '=', 'tr.user_id')
            ->where('task_id', $id)
            ->select('tr.id', 'us.name as username', 'tr.response', 'tr.attachment_path', 'tr.created_at')
            ->orderByDesc('tr.created_at')
            ->get();

        return view("user.task.edit", ["users" => $users, "tasks" => explode(",", $tasks), "status" => explode(",", $status), "task" => $task, "responses" => $responses]);
    }

    /**
     * Update the specified resource in storage.
     */ 

    public function update(Request $request, $id)
    {
        try {
            $request->validate([
                'status' => 'required'
            ]);

            $task = Task::findOrFail($id);

            // Si el estado es APROBADA, solo puede aprobar quien asignó la tarea
            if ($request->status == 'APROBADA') {

                if (auth()->id() != $task->assigner_id) {
                    return back()->with(
                        'error',
                        'Solo el usuario que asignó esta tarea puede aprobarla. Por favor, espera a que dicho usuario realice la revisión.'
                    );
                }
                
                $count_responses = TaskResponse::where('task_id','=',$id)->get()->count();
                if($count_responses > 0){
                    $task->status = $request->status;
                    $task->save();
                    return back()->with(
                        'success',
                        'La tarea fue aprobada correctamente.'
                    );
                }else{
                        return back()->with(
                        'error',
                        'La tarea no es posible aprobar porque no se ha recibido ninguna respuesta por parte del responsable'
                    ); 
                }

            }

            // Para los demás estados, solo puede actualizar el responsable
            if (auth()->id() == $task->assignee_id) {

                $task->status = $request->status;
                $task->save();

                return back()->with(
                    'success',
                    'El estado de la tarea se ha actualizado correctamente.'
                );
            }

            return back()->with(
                'error',
                'Solo el usuario responsable de esta tarea puede actualizar su estado.'
            );

        } catch (\Exception $e) {

            Log::error('Error al actualizar tarea: ' . $e->getMessage());

            return back()
                ->withErrors([
                    'general' => 'Ocurrió un error al actualizar la tarea.'
                ])
                ->withInput();
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $customer = Customer::findOrFail($id);
        $customer->status = 0;
        $customer->update();
        return Redirect::to("sale/customer")->with("success", "Cliente eliminado correctamente");
    }
}
