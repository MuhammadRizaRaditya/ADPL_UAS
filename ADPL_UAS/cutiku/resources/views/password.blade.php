@extends('layouts.app')@section('isi')
<h2>Ubah Password</h2>
@if($wajib)<div class="msg warn">Anda wajib mengganti password sementara sebelum melanjutkan.</div>@endif
<form class="card" method="POST" action="/password">@csrf
<div><label for="pl">Password lama</label><input id="pl" type="password" name="password_lama" autocomplete="current-password"></div>
<div><label for="pb">Password baru</label><input id="pb" type="password" name="password_baru" autocomplete="new-password"></div>
<div><label for="pk">Konfirmasi password baru</label><input id="pk" type="password" name="password_baru_confirmation" autocomplete="new-password"></div>
<p><button class="btn" type="submit">Simpan password</button></p>
</form>
@endsection
