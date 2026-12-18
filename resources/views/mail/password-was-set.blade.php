@extends('mail.layout', ['title' => 'Your password was set', 'preheader' => 'Your Praxcamp password was updated.'])

@section('content')
    <h1 style="margin:0 0 12px;font-size:26px;line-height:1.2;letter-spacing:-0.4px;color:#171715;">Your password was set</h1>
    <p style="margin:0 0 14px;color:#3f3d38;">You can now sign in with your email and password as well as Google.</p>
    <p style="margin:0;color:#3f3d38;">If you did not do this, contact support immediately and change your password.</p>
@endsection
