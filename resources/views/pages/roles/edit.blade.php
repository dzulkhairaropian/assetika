@extends('layouts.app', ['title' => 'Edit Role'])

@section('content')
    @include('pages.roles.form', ['role' => $role])
@endsection
