<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Trash Customer</title>
</head>
<body>
   <h1>Trash Customer</h1>

   <a href="{{ route('customers.index') }}">Kembali ke daftar</a>

    @if (session('success'))
        <p>{{ session('success') }}</p>
    @endif

    <table>
        <thead>
            <tr>
                <th>No.</th>
                <th>Nama</th>
                <th>Kategori</th>
                <th>Dihapus pada</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($customers as $customer)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $customer->name }}</td>
                    <td>{{ $customer->category?->name ?? '-' }}</td>
                    <td>{{ $customer->deleted_at }}</td>
                    <td>
                        <form method="POST"
                            action="{{ route('customers.restore', ['id' => $customer->id]) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit">Pulihkan</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">Sampah kosong.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>