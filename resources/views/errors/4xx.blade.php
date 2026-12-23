{{-- Erros sem página própria no Laravel, como o 405 de quem digita /trips/1 no endereço. --}}
@extends('errors::minimal')

@section('title', 'Não foi possível abrir esta página')
@section('code', $exception->getStatusCode())
@section('message', 'Não foi possível abrir esta página')
