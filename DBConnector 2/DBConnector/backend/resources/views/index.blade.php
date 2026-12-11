@extends('layouts.app')

@section('content')
  @if(app()->getLocale() == 'en')
    <div class="container">
      <!-- Display initialization error if database table is missing -->
        @if(isset($error))
          <div class="alert alert-danger row mt-4">
            <h4 class="text-center col">{{ $error }}</h4>
          </div>
        @endif
    </div>
    <div class="container">
      <div class="card">
        <h5 class="card-header font-weight-bold"> Connections
          <a href="{{ route('dbconnector.create.view')}}" class="btn btn-sm btn-success float-right" title="Connect New Data Source">
            <i class="fas fa-plus"></i>
          </a>
        </h5>
        <div class="card-body p-0 table-responsive align-center">
          <table class="table bg-white">
            <thead>
              <tr class="bg-muted">
                <th scope="col">ID</th>
                <th scope="col">Name</th>
                <th scope="col">Description</th>
                <th scope="col">Last Accessed</th>
                <th scope="col">Actions</th>
              </tr>
            </thead>
            <tbody>
              @if(isset($manage))
                @foreach($manage->sortByDesc('last_accessed') as $connection)
                <tr>
                  <th scope="row">{{ $connection->id }}</th>
                  <td>{{ $connection->db_name }}</td>
                  <td>{{ $connection->description }}</td>
                  <td>
                    @if(isset($connection->last_accessed))
                      {{ Carbon\Carbon::parse($connection->last_accessed)->format("d.m.Y h:i:s") }}
                    @endif
                  </td>
                  <td>
                    <a href="{{ route('dbconnector.connect', ['connection' => $connection]) }}" class="btn btn-sm btn-info float-left mr-2" title="Connect">
                      <i class="fas fa-sign-in-alt"></i>
                    </a>
                    <a href="{{ route('dbconnector.edit.view', ['connection' => $connection]) }}" class="btn btn-sm btn-warning float-left mr-2" title="Edit">
                      <i class="fas fa-edit"></i>
                    </a>
                    @php
                      $modalID = "deleteContractModal" . $connection->id;
                    @endphp
                    <a class="btn btn-sm btn-danger text-light float-left mr-2" data-toggle="modal" data-target="#{{ $modalID }}" title="Delete">
                      <i class="fas fa-trash"></i>
                    </a>
                    <div id="{{ $modalID }}" class="modal" tabindex="-1" role="dialog">
                      <div class="modal-dialog" role="document">
                        <div class="modal-content">
                          <div class="modal-header bg-danger">
                            <h5 class="modal-title text-light">Delete</h5>
                            <button type="button" class="close text-light" data-dismiss="modal" aria-label="Close">
                              <span aria-hidden="true">&times;</span>
                            </button>
                          </div>
                          <div class="modal-body">
                            Are you sure you want to delete this connection?
                          </div>
                          <div class="modal-footer">
                            <form action="{{ route('dbconnector.delete', ['connection' => $connection]) }}" method="post">
                              @csrf
                              @method('DELETE')
                              <button type="submit" class="btn btn-sm btn-danger">Submit</button>
                            </form>
                          </div>
                          </div>
                        </div>
                      </div>
                  </td>
                </tr>
                @endforeach
              @endif
              @if(isset($query))
                @foreach($query->sortByDesc('last_accessed') as $connection)
                <tr>
                  <th scope="row">{{ $connection->id }}</th>
                  <td>{{ $connection->db_name }}</td>
                  <td>{{ $connection->description }}</td>
                  <td>
                    @if(isset($connection->last_accessed))
                      {{ Carbon\Carbon::parse($connection->last_accessed)->format("d.m.Y h:i:s") }}
                    @endif
                  </td>
                  <td>
                    <a href="{{ route('dbconnector.connect', ['connection' => $connection]) }}" class="btn btn-sm btn-info float-left mr-2" title="Connect">
                      <i class="fas fa-sign-in-alt"></i>
                    </a>
                  </td>
                </tr>
                @endforeach
              @endif
            </tbody>
          </table>
        </div>
      </div>
    </div>
  @endif
  @if(app()->getLocale() == 'de')
    <div class="container">
      <!-- Display initialization error if database table is missing -->
        @if(isset($error))
          <div class="alert alert-danger row">
            <h4 class="text-center col">{{ $error }}</h4>
          </div>
        @endif
      <div class="card">
        <h5 class="card-header font-weight-bold"> Verbindungen
          <a a href="{{ route('dbconnector.create.view')}}" class="btn btn-sm btn-success float-right" title="Neue Datenbank verbinden">
            <i class="fas fa-plus"></i>
          </a>
        </h5>
        <div class="card-body p-0 table-responsive align-center">
          <table class="table bg-white">
            <thead>
              <tr class="bg-muted">
                <th scope="col">ID</th>
                <th scope="col">Name</th>
                <th scope="col">Beschreibung</th>
                <th scope="col">Aktionen</th>
              </tr>
            </thead>
            <tbody>
              @if(isset($connections))
                @foreach($connections as $connection)
                <tr>
                  <th scope="row">{{ $connection->id }}</th>
                  <td>{{ $connection->db_name }}</td>
                  <td>{{ $connection->description }}</td>
                  <td>
                    <a class="btn btn-sm btn-info float-left mr-2" title="Verbinden">
                      <i class="fas fa-sign-in-alt"></i>
                    </a>
                    <a href="{{ route('dbconnector.edit.view', ['connection' => $connection]) }}" class="btn btn-sm btn-warning float-left mr-2" title="Bearbeiten">
                      <i class="fas fa-edit"></i>
                    </a>
                    @php
                      $modalID = "deleteContractModal" . $connection->id;
                    @endphp
                    <a class="btn btn-sm btn-danger text-light float-left mr-2" data-toggle="modal" data-target="#{{ $modalID }}" title="Löschen">
                      <i class="fas fa-trash"></i>
                    </a>
                    <div id="{{ $modalID }}" class="modal" tabindex="-1" role="dialog">
                      <div class="modal-dialog" role="document">
                        <div class="modal-content">
                          <div class="modal-header bg-danger">
                            <h5 class="modal-title text-light">Löschen</h5>
                            <button type="button" class="close text-light" data-dismiss="modal" aria-label="Close">
                              <span aria-hidden="true">&times;</span>
                            </button>
                          </div>
                          <div class="modal-body">
                            Sind Sie sicher, dass Sie diese Verbindung löschen möchten?
                          </div>
                          <div class="modal-footer">
                            <form action="{{ route('dbconnector.delete', ['connection' => $connection]) }}" method="post">
                              @csrf
                              @method('DELETE')
                              <button type="submit" class="btn btn-sm btn-danger">Absenden</button>
                            </form>
                          </div>
                          </div>
                        </div>
                      </div>
                  </td>
                </tr>
                @endforeach
              @endif
            </tbody>
          </table>
        </div>
      </div>
    </div>
  @endif
@endsection
