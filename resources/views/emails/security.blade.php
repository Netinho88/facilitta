@extends('emails.layout')

@section('content')
  <p>Olá {{ $user->name ?? '' }},</p>
  <p>Seu código de autenticação é:</p>
  <div style="margin:12px 0"><span class="code">{{ $code }}</span></div>
  <p>Este código expira em 5 minutos.</p>
  <p>Se não foi você, ignore este email.</p>
  <p><a class="btn" href="#">Entrar na plataforma</a></p>
@endsection
