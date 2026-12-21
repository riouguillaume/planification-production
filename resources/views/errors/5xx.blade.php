@extends('errors.layout')

@section('code', $exception->getStatusCode())
@section('title', 'Erreur du serveur')
@section('message', 'Une erreur inattendue s\'est produite. Réessayez plus tard ; si le problème persiste, prévenez un administrateur.')
