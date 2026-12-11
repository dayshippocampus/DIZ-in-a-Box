@extends('layouts.app')

@section('content')
  @if(app()->getLocale() == 'en')
    <div class="container bg-light">
      @if(isset($error))
        <div class="alert alert-danger row mt-4">
          <h4 class="text-center col">{{ $error }}</h4>
        </div>
      @endif
      <!-- Display errors during creation of new database connection -->
      <form action="{{ route('dbconnector.create') }}" method="post" enctype="multipart/form-data">
        @csrf
        <br>
        <div class="form-group">
          <label for="name" class="font-weight-bold d-inline">Database Name</label>
          <input type="text" class="form-control" id="name" name="name" aria-describedby="nameHelp" placeholder="Name" required>
          <small id="nameHelp" class="form-text text-muted">Please the name of the database.</small>
        </div>
        <div class="form-group">
          <label for="ip" class="font-weight-bold d-inline">IP</label>
          <input type="text" class="form-control" id="ip" name="ip" aria-describedby="ipHelp" placeholder="0.0.0.0" required>
          <small id="ipHelp" class="form-text text-muted">Please enter a valid IPv4 address.</small>
        </div>
        <div class="form-group">
          <label for="port" class="font-weight-bold d-inline">Port</label>
          <input type="number" class="form-control" id="port" name="port" aria-describedby="portHelp" placeholder="0000" required>
          <small id="portHelp" class="form-text text-muted">Please enter the port the database is using to communicate.</small>
        </div>
        <div class="form-group">
          <label for="username" class="font-weight-bold d-inline">Database Username</label>
          <input type="text" class="form-control" id="username" name="username" aria-describedby="usernameHelp" required>
          <small id="usernameHelp" class="form-text text-muted">Please enter the name of the user you wish to authenticate on the database.</small>
        </div>
        <div class="form-group">
          <label for="password" class="font-weight-bold d-inline">Password</label>
          <input type="password" class="form-control" id="password" name="password" aria-describedby="passwordHelp" required>
          <small id="passwordHelp" class="form-text text-muted">Please enter the password of the database user.</small>
        </div>
        <div class="form-group">
          <label for="password2" class="font-weight-bold d-inline">Password</label>
          <small class="form-text text-muted d-inline">(Repeat)</small>
          <i id="passwordMismatch" class="form-text text-danger d-inline"></i>
          <input type="password" class="form-control" id="password2" name="password2" aria-describedby="passwordHelp2" onchange="validatePasswordRepeat()" required>
          <small id="passwordHelp2" class="form-text text-muted">Please re-enter the password of the database user.</small>
        </div>
        <div class="form-group">
          <label for="description" class="font-weight-bold d-inline">Description</label>
          <small class="form-text text-muted d-inline">(Optional)</small>
          <textarea class="form-control" id="description" name="description" rows="3" aria-describedby="descriptionHelp"></textarea>
          <small id="descriptionHelp" class="form-text text-muted">Enter a description for your database connection here.</small>
        </div>
        <button type="submit" class="btn btn-primary mb-4">Submit</button>
      </form>
    </div>
  @endif
  @if(app()->getLocale() == 'de')
    <div class="container bg-light">
      @if(isset($error))
        <div class="alert alert-danger row">
          <h4 class="text-center col">Die eingegebene IP Adresse ist keine valide IPv4 Adresse.</h4>
        </div>
      @endif
      <form action="{{ route('dbconnector.create') }}" method="post" enctype="multipart/form-data">
        @csrf
        <br>
        <div class="form-group">
          <label for="name" class="font-weight-bold d-inline">Name der Datenbank</label>
          <input type="text" class="form-control" id="name" name="name" aria-describedby="nameHelp" placeholder="Name" required>
          <small id="nameHelp" class="form-text text-muted">Bitte geben Sie den Namen der Datenbank ein.</small>
        </div>
        <div class="form-group">
          <label for="ip" class="font-weight-bold d-inline">IP</label>
          <input type="text" class="form-control" id="ip" name="ip" aria-describedby="ipHelp" placeholder="0.0.0.0" required>
          <small id="ipHelp" class="form-text text-muted">Bitte geben Sie eine valide IPv4 Adresse ein.</small>
        </div>
        <div class="form-group">
          <label for="port" class="font-weight-bold d-inline">Port</label>
          <input type="number" class="form-control" id="port" name="port" aria-describedby="portHelp" placeholder="0000" required>
          <small id="portHelp" class="form-text text-muted">Bitte geben Sie den Port an, den die Datenbank zur Kommunikation verwendet.</small>
        </div>
        <div class="form-group">
          <label for="username" class="font-weight-bold d-inline">Name des Datenbanknutzers</label>
          <input type="text" class="form-control" id="username" name="username" aria-describedby="usernameHelp" required>
          <small id="usernameHelp" class="form-text text-muted">Bitte geben Sie den Namen des Benutzers ein, der in der Datenbank authentifiziert werden soll.</small>
        </div>
        <div class="form-group">
          <label for="passwordDE" class="font-weight-bold d-inline">Passwort</label>
          <input type="password" class="form-control" id="passwordDE" name="password" aria-describedby="passwordHelp" required>
          <small id="passwordHelp" class="form-text text-muted">Bitte geben Sie das Passwort des Datenbanknutzers ein.</small>
        </div>
        <div class="form-group">
          <label for="password2DE" class="font-weight-bold d-inline">Password</label>
          <small class="form-text text-muted d-inline">(Wiederholung)</small>
          <i id="passwordMismatchDE" class="form-text text-danger d-inline"></i>
          <input type="password" class="form-control" id="password2DE" name="password2" aria-describedby="passwordHelp2" onchange="validatePasswordRepeatDE()" required>
          <small id="passwordHelp2" class="form-text text-muted">Bitte geben Sie das Passwort erneut ein.</small>
        </div>
        <div class="form-group">
          <label for="description" class="font-weight-bold d-inline">Beschreibung</label>
          <small class="form-text text-muted d-inline">(Optional)</small>
          <i id="passwordMismatchDE" class="form-text text-danger d-inline"></i>
          <textarea class="form-control" id="description" name="description" rows="3" aria-describedby="descriptionHelp"></textarea>
          <small id="descriptionHelp" class="form-text text-muted">Geben Sie hier eine optionale Beschreibung der Datenbankverbindung ein.</small>
        </div>
        <button type="submit" class="btn btn-primary mb-4">Absenden</button>
      </form>
    </div>
  @endif
@endsection
<script>
function validatePasswordRepeat(){
    newPassword = document.getElementById("password").value;
    passwordRepeat = document.getElementById("password2").value;
    if(newPassword != passwordRepeat) {
      document.getElementById("password2").value = "";
      document.getElementById("passwordMismatch").textContent = "Entered passwords do not match.";
    }
    else {
      document.getElementById("passwordMismatch").textContent = "";
    }
  }

  function validatePasswordRepeatDE(){
      newPassword = document.getElementById("passwordDE").value;
      passwordRepeat = document.getElementById("password2DE").value;
      if(newPassword != passwordRepeat) {
        document.getElementById("password2DE").value = "";
        document.getElementById("passwordMismatchDE").textContent = "Passwörter stimmen nicht überein.";
      }
      else {
        document.getElementById("passwordMismatchDE").textContent = "";
      }
}
</script>
