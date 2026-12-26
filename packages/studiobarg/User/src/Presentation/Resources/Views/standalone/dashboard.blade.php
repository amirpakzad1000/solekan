@extends('User::standalone.layout')
@section('content')
    <h1>{{ __('My account') }}</h1>
    <p>{{ auth()->user()->name }}</p>
    <form method="post" action="{{ route('logout') }}">@csrf<button>{{ __('Log out') }}</button></form>
@endsection
