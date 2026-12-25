@extends('layouts.admin')

@section('title', 'Index')

@section('content')

    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h4 class="m-0">TAREAS POR USUARIO</h4>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="#">Inicio</a></li>
                        <li class="breadcrumb-item active"><a href="#">Tareas</a></li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
    <section class="section">
        <div class="row" id="table-hover-row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <div class="col-xl-12">
                            <form action="{{route('user.task.index')}}" method="get">
                                <div class="row">
                                    <div class="col-md-2">
                                        <select class="form-control" name="statusTask">
                                            <option value="">estado</option>
                                            @foreach ($estados as $sta )
                                                @if ($sta == $statusTask)
                                                    <option value="{{ $sta }}" selected>{{$sta}}</option>
                                                    @else
                                                    <option value="{{ $sta }}">{{$sta}}</option>
                                                @endif
                                                
                                            @endforeach
                                        </select>                                        
                                    </div>
                                    <div class="col-md-3">
                                        <select class="form-control" name="userTask">
                                            <option value="">Usuario</option>
                                            @foreach ($users as $use )
                                                @if ($use->id == $userTask)
                                                    <option value="{{ $use->id }}" selected>{{$use->name}}</option>
                                                    @else
                                                    <option value="{{ $use->id }}">{{$use->name}}</option>
                                                @endif                                
                                            @endforeach
                                        </select>                                        
                                    </div>
                                    <div class="col-md-2">
                                        <input name="startDate" type="date" class="form-control" value="{{\Carbon\Carbon::parse($startDate)->format('Y-m-d')}}" />
                                    </div>
                                    <div class="col-md-2">
                                        <input name="endDate" type="date" class="form-control" value="{{\Carbon\Carbon::parse($endDate)->format('Y-m-d')}}"/>
                                    </div>
                                    <div class="col-md-1">
                                        <button class="btn btn-outline-secondary" type="submit" id="button-addon2">Buscar</button>
                                    </div>
                                    <div class="col-md-1">
                                            <a href="{{route('user.task.create')}}" class="btn btn-success">Nueva</a>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="card-content">
            <div class="card-body">
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0 table-sm small">
                    <thead>
                        <tr>
                            <th>Opciones</th>
                            <th>Creada</th>
                            <th>Asigna</th>
                            <th>Responsable</th>
                            <th>Tarea</th>
                            <th>Estado</th>
                            <th>F. Inicio</th>
                            <th>F. Fin</th>
                            <th>Detalle</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forEach($tasks as $task)
                            <tr>
                                <td>
                                    <a href="{{route('user.task.edit',$task->task_id)}}" class="btn btn-warning btn-sm"><i class="bi bi-pen"></i></a>
                                    <!--button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#modal-delete-{{$task->task_id}}"><i class="bi bi-trash"></i></button-->
                                </td>
                                <td>{{ date('d/m/Y', strtotime($task->created_at)) }}</td>
                                <td>{{$task->assigner_name}}</td>
                                <td>{{$task->assignee_name}}</td>
                                <td>{{$task->task_name}}</td>
                                <td>
                                    @if($task->status == 'ASIGNADA')
                                        <span class="badge rounded-pill bg-warning text-dark">
                                            ASIGNADA
                                        </span>
                                    @elseif($task->status == 'PROCESANDO')
                                        <span class="badge rounded-pill bg-info text-dark">
                                            PROCESANDO
                                        </span>
                                    @elseif($task->status == 'TERMINADA')
                                        <span class="badge rounded-pill bg-success">
                                            TERMINADA
                                        </span>
                                    @elseif($task->status == 'CANCELADA')
                                        <span class="badge rounded-pill bg-danger">
                                            CANCELADA
                                        </span>
                                    @else
                                        <span class="badge rounded-pill bg-secondary">
                                            {{ $task->status }}
                                        </span>
                                    @endif
                                </td>
                                <td>{{ date('d/m/Y', strtotime($task->start_at)) }}</td>
                                <td>{{ date('d/m/Y', strtotime($task->end_at)) }}</td>
                                <td>{{$task->detail}}</td>
                            </tr>

                        @endforeach
                    </tbody>
                </table>
                {{$tasks->links('pagination::bootstrap-5')}}
            </div>
        </div>
    </section>
@endsection