@extends('layouts.app', ['title' => 'Add Role'])

@section('content')
    @include('pages.roles.form', ['role' => null])
@endsection
