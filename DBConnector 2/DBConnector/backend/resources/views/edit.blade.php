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
      <div class="navbar justify-content-center">
        <ul class="nav nav-tabs">
          <li class="active p-2"><a data-toggle="tab" href="#info">Connection Information</a></li>
          <li class="p-2"><a data-toggle="tab" href="#rights">Right Management</a></li>
        </ul>
      </div>

      <div class="tab-content">
        <div id="info" class="tab-pane active">
          <form action="{{ route('dbconnector.edit', ['connection' => $connection]) }}" method="post" enctype="multipart/form-data">
            @csrf
            {{ method_field('PUT') }}
            <br>
            <div class="form-group">
              <label for="name" class="font-weight-bold d-inline">Database Name</label>
              <input type="text" class="form-control" id="name" name="name" aria-describedby="nameHelp" value="{{ old('name', $connection->db_name)}}">
              <small id="nameHelp" class="form-text text-muted">Please the changed name of the database.</small>
            </div>
            <div class="form-group">
              <label for="ip" class="font-weight-bold d-inline">IP</label>
              <input type="text" class="form-control" id="ip" name="ip" aria-describedby="ipHelp" value="{{ old('ip', $connection->ip)}}">
              <small id="ipHelp" class="form-text text-muted">Please enter a new valid IPv4 address.</small>
            </div>
            <div class="form-group">
              <label for="port" class="font-weight-bold d-inline">Port</label>
              <input type="number" class="form-control" id="port" name="port" aria-describedby="portHelp" value="{{ old('port', $connection->port)}}">
              <small id="portHelp" class="form-text text-muted">Please enter the new port the database is using to communicate.</small>
            </div>
            <div class="form-group">
              <label for="username" class="font-weight-bold d-inline">Database Username</label>
              <input type="text" class="form-control" id="username" name="username" aria-describedby="usernameHelp" value="{{ old('username', $connection->db_user)}}">
              <small id="usernameHelp" class="form-text text-muted">Please enter the new name of the user you wish to authenticate on the database.</small>
            </div>
            <div class="form-group">
              <label for="oldPassword" class="font-weight-bold d-inline">Old Password</label>
              <input type="password" class="form-control" id="oldPassword" name="oldPassword" aria-describedby="passwordHelp" placeholder="Leave empty, if you do not wish to change your password." onchange="setPasswordFieldsRequired()">
              <small id="passwordHelp" class="form-text text-muted">Please enter the old password of the database user if you wish to change it.</small>
            </div>
            <div id="newPasswordDiv" class="form-group" hidden>
              <label id="newPasswordLabel" for="newPassword" class="font-weight-bold d-inline">New Password</label>
              <input type="password" class="form-control" id="newPassword" name="newPassword" aria-describedby="newPasswordHelp">
              <small id="newPasswordHelp" class="form-text text-muted">Please enter the new password of the database user.</small>
            </div>
            <div id="passwordRepeatDiv" class="form-group" hidden>
              <label id="newPassword2Label" for="newPassword2" class="font-weight-bold d-inline">New Password</label>
              <small class="form-text text-muted d-inline">(Repeat)</small>
              <i id="passwordMismatch" class="form-text text-danger d-inline"></i>
              <input type="password" class="form-control" id="newPassword2" name="newPassword2" aria-describedby="newPasswordHelp2" onchange="validatePasswordRepeat()">
              <small id="newPasswordHelp2" class="form-text text-muted">Please re-enter the new password of the database user.</small>
            </div>
            <div class="form-group">
              <label for="description" class="font-weight-bold d-inline">Description</label>
              <textarea class="form-control" id="description" name="description" rows="3" aria-describedby="descriptionHelp">{{ $connection->description }}</textarea>
              <small id="descriptionHelp" class="form-text text-muted">Enter a new description for your database connection here.</small>
            </div>
            <button type="submit" class="btn btn-primary mb-4">Submit</button>
          </form>
        </div>
        <div id="rights" class="tab-pane fade">
          <table class="table bg-white border-0">
            <th>Right Designation</th>
            <th>Right Description</th>
            <th>Actions</th>
              @foreach($rights as $right)
                <tr class="border-top">
                  <td class="border-0">{{ $right->name }}</td>
                  <td class="border-0">{{ $right->description }}</td>
                  @php
                  $collapseId = 'collapse' . $right->id;
                  @endphp
                  <td class="border-0"><a class="fas fa-chevron-down" role="button" data-toggle="collapse" href="#{{ $collapseId }}" role="button" aria-expanded="false" aria-controls="{{ $collapseId }}"></a></td>
                  <br>
                  <tr>
                    <td class="border-0" colspan="100%">
                      <div id="{{ $collapseId }}" class="collapse card border-0">
                        <setRights class="row">
                        <div class="card card-body col-sm w-50 border-0">
                          Grant right to users
                            @if(isset($nonManagers) || isset($queryCandidates))
                            <form action="{{ route('dbconnector.grant', ['connection' => $connection, 'connectionRight' => $right]) }}" method="post">
                              @csrf
                              <div class="form-group border-0" colspan="100%">
                                <select name="users[]" id="users" class="form-control col-12" multiple>
                                  @if($right->slug == 'connection.manage')
                                    @foreach($nonManagers as $user)
                                      <option value="{{$user->id}}">{{ $user->name }}</option>
                                    @endforeach
                                  @endif
                                  @if($right->slug == 'connection.query')
                                    @foreach($queryCandidates as $user)
                                      <option value="{{$user->id}}">{{ $user->name }}</option>
                                    @endforeach
                                  @endif
                                </select>
                              </div>
                              <button type="submit" class="btn btn-primary">Submit</button>
                            </form>
                            @endif
                        </div>
                        <div class="card card-body col-sm w-50 border-0">
                          Revoke right from users
                            @if(isset($managers) || isset($queryRightHolders))
                            <form action="{{ route('dbconnector.revoke', ['connection' => $connection, 'connectionRight' => $right]) }}" method="post">
                              @csrf
                              {{ method_field('PUT') }}
                              <div class="form-group border-0" colspan="100%">
                                <select name="users[]" id="users" class="form-control col-12" multiple>
                                  @if($right->slug == 'connection.manage')
                                    @foreach($managers as $user)
                                      <option value="{{$user->id}}">{{ $user->name }}</option>
                                    @endforeach
                                  @endif
                                  @if($right->slug == 'connection.query')
                                    @foreach($queryRightHolders as $user)
                                      <option value="{{$user->id}}">{{ $user->name }}</option>
                                    @endforeach
                                  @endif
                                </select>
                              </div>
                              <button type="submit" class="btn btn-primary">Submit</button>
                            </form>
                            @endif
                        </div>
                      </setRights>
                      </div>
                    </td>
                  </tr>
                </tr>

              @endforeach
        </table>
        </div>
      </div>
      </div>
    @endif
  @endif
  @if(app()->getLocale() == 'de')
  <div class="container bg-light">
    @if(isset($error))
      <div class="alert alert-danger row mt-4">
        <h4 class="text-center col">{{ $error }}</h4>
      </div>
    @endif

    @if(isset($connection))
      <!-- Display errors during creation of new database connection -->
      <form action="{{ route('dbconnector.edit', ['id' => $connection->id]) }}" method="post" enctype="multipart/form-data">
        @csrf
        {{ method_field('PUT') }}
        <br>
        <div class="form-group">
          <label for="name" class="font-weight-bold d-inline">Name der Datenbank</label>
          <input type="text" class="form-control" id="name" name="name" aria-describedby="nameHelp" value="{{ old('name', $connection->db_name)}}">
          <small id="nameHelp" class="form-text text-muted">Bitte geben Sie den neuen Namen der Datenbank ein.</small>
        </div>
        <div class="form-group">
          <label for="ip" class="font-weight-bold d-inline">IP</label>
          <input type="text" class="form-control" id="ip" name="ip" aria-describedby="ipHelp" value="{{ old('ip', $connection->ip)}}">
          <small id="ipHelp" class="form-text text-muted">Bitte geben Sie eine neue valide IPv4 Adresse ein.</small>
        </div>
        <div class="form-group">
          <label for="port" class="font-weight-bold d-inline">Port</label>
          <input type="number" class="form-control" id="port" name="port" aria-describedby="portHelp" value="{{ old('port', $connection->port)}}">
          <small id="portHelp" class="form-text text-muted">Bitte geben Sie den neuen Port an, den die Datenbank zur Kommunikation verwendet.</small>
        </div>
        <div class="form-group">
          <label for="username" class="font-weight-bold d-inline">Name des Datenbanknutzers</label>
          <input type="text" class="form-control" id="username" name="username" aria-describedby="usernameHelp" value="{{ old('username', $connection->db_user)}}">
          <small id="usernameHelp" class="form-text text-muted">Bitte geben Sie den neuen Namen des Benutzers ein, der in der Datenbank authentifiziert werden soll.</small>
        </div>
        <div class="form-group">
          <label for="oldPassword" class="font-weight-bold d-inline">Altes Passwort</label>
          <input type="password" class="form-control" id="oldPassword" name="oldPassword" aria-describedby="passwordHelp" placeholder="Lassen Sie dieses Feld leer, um das alte Passwort zu behalten." onchange="setPasswordFieldsRequired()">
          <small id="passwordHelp" class="form-text text-muted">Wenn Sie das Passwort ändern möchten, geben Sie hier das alte Passwort des Datenbanknutzers ein.</small>
        </div>
        <div id="newPasswordDiv" class="form-group" hidden>
          <label id="newPasswordLabel" for="newPassword" class="font-weight-bold d-inline">Neues Passwort</label>
          <input type="password" class="form-control" id="newPassword" name="newPassword" aria-describedby="newPasswordHelp">
          <small id="newPasswordHelp" class="form-text text-muted">Geben Sie bitte das neue Passwort des Datenbanknutzers ein.</small>
        </div>
        <div id="passwordRepeatDiv" class="form-group" hidden>
          <label id="newPassword2Label" for="newPassword2" class="font-weight-bold d-inline">Neues Passwort</label>
          <small class="form-text text-muted d-inline">(Wiederholung)</small>
          <i id="passwordMismatch" class="form-text text-danger d-inline"></i>
          <input type="password" class="form-control" id="newPassword2" name="newPassword2" aria-describedby="newPasswordHelp2" onchange="validatePasswordRepeat()">
          <small id="newPasswordHelp2" class="form-text text-muted">Bitte geben Sie das neue Passwort erneut ein.</small>
        </div>
        <div class="form-group">
          <label for="description" class="font-weight-bold d-inline">Beschreibung</label>
          <textarea class="form-control" id="description" name="description" rows="3" aria-describedby="descriptionHelp">{{ $connection->description }}</textarea>
          <small id="descriptionHelp" class="form-text text-muted">Geben Sie hier eine neue Beschreibung ein.</small>
        </div>
        <button type="submit" class="btn btn-primary mb-4">Absenden</button>
      </form>
    </div>
  @endif
@endif
@endsection
<script>
function setPasswordFieldsRequired() {
  if(document.getElementById("oldPassword").value != "" ){
    document.getElementById("newPasswordDiv").hidden = false;
    document.getElementById("passwordRepeatDiv").hidden = false;
    document.getElementById("newPassword").required = true;
    document.getElementById("newPassword2").required = true;
  }
  else if(document.getElementById("oldPassword").value == "" ){
    document.getElementById("newPasswordDiv").hidden = true;
    document.getElementById("passwordRepeatDiv").hidden = true;
    document.getElementById("newPassword").required = false;
    document.getElementById("newPassword2").required = false;
  }
}
function validatePasswordRepeat(){
  newPassword = document.getElementById("newPassword").value;
  passwordRepeat = document.getElementById("newPassword2").value;
  if(newPassword != passwordRepeat) {
    document.getElementById("newPassword2").value = "";
    document.getElementById("passwordMismatch").textContent = "Entered passwords do not match.";
  }
  else {
    document.getElementById("passwordMismatch").textContent = "";
  }
}

function setPasswordFieldsRequiredDE() {
  if(document.getElementById("oldPassword").value != "" ){
    document.getElementById("newPasswordDiv").hidden = false;
    document.getElementById("passwordRepeatDiv").hidden = false;
    document.getElementById("newPassword").required = true;
    document.getElementById("newPassword2").required = true;
  }
  else if(document.getElementById("oldPassword").value == "" ){
    document.getElementById("newPasswordDiv").hidden = true;
    document.getElementById("passwordRepeatDiv").hidden = true;
    document.getElementById("newPassword").required = false;
    document.getElementById("newPassword2").required = false;
  }
}
function validatePasswordRepeatDE(){
  newPassword = document.getElementById("newPassword").value;
  passwordRepeat = document.getElementById("newPassword2").value;
  if(newPassword != passwordRepeat) {
    document.getElementById("newPassword2").value = "";
    if({{ app()->getLocale() == 'en' }}) {
      document.getElementById("passwordMismatch").textContent = "Entered passwords do not match.";
    }
    else{
      document.getElementById("passwordMismatch").textContent = "Passwörter stimmen nicht überein.";
    }
  }
  else {
    document.getElementById("passwordMismatch").textContent = "";
  }
}
</script>
