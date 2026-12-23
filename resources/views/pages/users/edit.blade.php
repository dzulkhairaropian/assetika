@extends('layouts.app', ['title' => 'Edit User'])

@section('content')
    @include('pages.users.form', ['account' => $user])
@endsection
