<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $buku->exists ? 'Ubah Buku' : 'Tambah Buku' }}</title>
</head>
<body>
    <h1>{{ $buku->exists ? 'Ubah Buku' : 'Tambah Buku' }}</h1>

    <form method="POST" action="{{ $buku->exists ? route('buku.update', $buku) : route('buku.store') }}">
        @csrf
        @if ($buku->exists)
            @method('PUT')
        @endif

        <p>
            <label for="kode">Kode</label>
            <input id="kode" name="kode" value="{{ old('kode', $buku->kode) }}">
            @error('kode')
                <span>{{ $message }}</span>
            @enderror
        </p>

        <p>
            <label for="judul">Judul</label>
            <input id="judul" name="judul" value="{{ old('judul', $buku->judul) }}">
            @error('judul')
                <span>{{ $message }}</span>
            @enderror
        </p>

        <p>
            <label for="kategori_id">Kategori</label>
            <select id="kategori_id" name="kategori_id">
                <option value="">Pilih kategori</option>
                @foreach ($kategoris as $kategori)
                    <option
                        value="{{ $kategori->id }}"
                        @selected((int) old('kategori_id', $buku->kategori_id) === $kategori->id)
                    >
                        {{ $kategori->nama }}
                    </option>
                @endforeach
            </select>
            @error('kategori_id')
                <span>{{ $message }}</span>
            @enderror
        </p>

        <button type="submit">Simpan</button>
    </form>

    <p><a href="{{ route('buku.index') }}">Kembali</a></p>
</body>
</html>
