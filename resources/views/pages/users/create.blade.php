@extends('layouts.app', ['title' => 'Add User'])

@section('content')
    @include('pages.users.form', ['account' => null])
@endsection
