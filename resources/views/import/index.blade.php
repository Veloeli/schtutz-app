@extends('layouts.app')

@section('content')
<div class="container mt-4">
    <h1>Import SQL File</h1>

    <form action="/import" method="POST" enctype="multipart/form-data" class="mt-4">
        @csrf

        <div class="mb-3">
            <label for="sql_file" class="form-label">Choose SQL file</label>
            <input type="file" name="sql_file" id="sql_file" class="form-control" required>
        </div>

        <button class="btn btn-primary">Start Import</button>
    </form>
</div>
@endsection