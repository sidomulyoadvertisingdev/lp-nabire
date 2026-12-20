@extends('admin.layout')
@section('title', 'Masuk')
@section('main')
<article class="card login">
    <h1>Masuk ke panel</h1>
    <form class="stack" method="post">
        @csrf
        <label>Email <input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus></label>
        <label>Kata sandi <input type="password" name="password" autocomplete="current-password" required></label>
        <button class="primary">Masuk</button>
    </form>
</article>
@endsection
