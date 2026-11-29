@extends('album.layout')

@section('title', 'A sealed letter ♥')
@section('body-class', 'night')

@section('content')
    <main class="lock night">
        <div class="stars"></div>
        <canvas class="snow" data-snow aria-hidden="true"></canvas>

        <div class="lock__card">
            <p class="lock__hello">Hi, love</p>
            <p class="lock__note">This envelope is sealed. Only you know the secret word.</p>

            <div class="envelope is-closed float" aria-hidden="true">
                <span class="envelope__back"></span>
                <span class="envelope__letter"></span>
                <span class="envelope__front"></span>
                <span class="envelope__flap"></span>
                <span class="seal">♥</span>
            </div>

            <form class="lock__form @error('password') shake @enderror" method="post" action="{{ route('album.unlock') }}">
                @csrf
                <label class="sr-only" for="email">Email</label>
                <input class="field" id="email" name="email" type="email" placeholder="your email" value="{{ old('email') }}"
                       autocomplete="username" required maxlength="200" @unless (old('email')) autofocus @endunless>
                <label class="sr-only" for="password">Password</label>
                <input class="field" id="password" name="password" type="password" placeholder="our secret word"
                       autocomplete="current-password" required maxlength="200" @if (old('email')) autofocus @endif>
                <button class="btn" type="submit">Open it ♥</button>
                @error('password')
                    <p class="error" role="alert">{{ $message }}</p>
                @enderror
            </form>
        </div>
    </main>
@endsection
