@extends('layouts.app')

@section('content')
  @if(app()->getLocale() == 'en')
  <div class="container bg-light">
    @if(isset($error))
      <div class="alert alert-danger row mt-4">
        <h4 class="text-center col">{{ $error }}</h4>
      </div>
    @endif
    @if(isset($connection))
      <div>
        <br>
        <table class="table bg-white">
          <h5 class="font-weight-bold">Connection Info</h5>
          <tbody>
            <tr>
              <th scope="row"></th>
              <td class="font-weight-bold">Connection</td>
              <td class="font-weight-bold">IP</td>
              <td class="font-weight-bold">Port</td>
              <td class="font-weight-bold">User</td>
            </tr>
            <tr>
              <th scope="row"></th>
              <td>{{ $connection->db_name }}</td>
              <td>{{ $connection->ip }}</td>
              <td>{{ $connection->port }}</td>
              <td>{{ $connection->db_user }}</td>
            </tr>
          </tbody>
        </table>
      </div>
      <br>
      <br>
      @if(isset($tables) && !empty($tables))
        <h5 class="font-weight-bold">Table Schema</h5>
        <div class="row bg-white p-2">
          @foreach($tables as $table)
            <div class="col-3">
              <div class="card">
                <div class="card-header bg-info">
                  <b>{{ $table['table_name'] }}</b>
                </div>
                <ul class="list-group list-group-flush pre-scrollable h-25">
                  @foreach($columns[$table['table_name']] as $tableInfo)
                    @foreach($tableInfo as $column)
                      <li class="list-group-item">{{ $column }}</li>
                    @endforeach
                  @endforeach
                </ul>
              </div>
            </div>
          @endforeach
        </div>
      @endif
      <form action="{{ route('dbconnector.query', ['connection' => $connection]) }}" method="post" enctype="multipart/form-data">
        @csrf
        <br>
        <div class="form-group">
          <label for="description" class="font-weight-bold">Query</label>
          @if(isset($query))
            <textarea class="form-control" id="query" name="query" rows="3" aria-describedby="queryHelp" required>{{ $query }}</textarea>
            @else
            <textarea class="form-control" id="query" name="query" rows="3" aria-describedby="queryHelp" required></textarea>
          @endif
          <small id="queryHelp" class="form-text text-muted">Enter a database query. Connected user only has read permission, INSERT, UPDATE or DELETE statements will not be successful.</small>
        </div>
        <button type="submit" class="btn btn-primary mb-4">Submit</button>
      </form>
    @endif
  </div>
  <br>
  @isset($result)
    <div class="container bg-light">
      <br>
      <br>
        <table class="table bg-white">
          <div class="row">
            <h5 class="font-weight-bold col">Result:</h5>
            <div class="col-1">
              <button type="submit" form="csvExport" class="btn btn-sm btn-info" title="Export as CSV">
                <i class="fas fa-file-export"></i>
              </button>
            </div>
          </div>
          <tbody>
          @if(gettype($result != 'string'))
            @foreach ($result as $key => $value)
              <table class="table bg-white">
              @if(gettype($value) == 'array')
                @foreach($value as $key => $resultValue)
                  <tr>
                    <td><b>{{ $key }}</b>: {{ $resultValue }}</td>
                  </tr>
                @endforeach
              @else
              {{ $value }}
              @endif
            @endforeach
          </table>
          @endif
          </tbody>
        </table>
        <small id="queryHelp" class="form-text text-muted">The results of your query will be displayed here.</small>
        <br>
        @if(isset($query))
          <form id="csvExport" action="{{ route('dbconnector.csv', ['connection' => $connection]) }}" method="post" enctype="multipart/form-data" class="mb-3">
            @csrf
            <input type="text" id="csvQuery" name="query" value="{{ $query }}" hidden>
            </input>
          </form>
        @endif
      </div>
      <br>
    </div>
  @endisset
  @endif
@endsection
