@extends('errors.layout')

@section('code', $exception->getStatusCode())
@section('title', 'Requête impossible')
@section('message', 'La requête n\'a pas pu aboutir. Revenez en arrière puis réessayez.')
