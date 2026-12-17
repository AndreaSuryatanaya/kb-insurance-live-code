<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <meta http-equiv="X-UA-Compatible" content="ie=edge">
   <title>Document</title>
</head>
<body>
   <h1>Customer page</h1>

   <a href="{{ route('customers.create') }}">Add Customer</a>

   <form method="GET" action="{{ route('customers.index') }}">
    <input
        type="text"
        name="search"
        value="{{ request('search') }}"
        placeholder="Cari nama atau email"
    >

    <select name="category_id">
        <option value="">Semua kategori</option>
        @foreach ($categories as $category)
            <option value="{{ $category->id }}"
                @selected((string) request('category_id') === (string) $category->id)>
                {{ $category->name }}
            </option>
        @endforeach
    </select>

    <button type="submit">Cari</button>
    <a href="{{ route('customers.index') }}">Reset</a>
</form>

   @if (session('success'))
      <p>{{ session('success') }}</p>
   @endif

   <table>
      <tr>
         <th>ID</th>
         <th>Name</th>
         <th>Address</th>
         <th>Category</th>
         <th>Detail</th>
         <th>Action</th>
      </tr>
      @forelse ($customers as $customer )
      <tr>
         <td>{{ $customers->firstItem() + $loop->index }}</td>
         <td>{{ $customer->name }}</td>
         <td>{{ $customer->address}}</td>
         <td>{{ $customer->category?->name ?? '-' }}</td>
         <td> 
            <a href="{{ route('customers.show', $customer->id) }}">
            Detail
            </a>
         </td>
         <td style="display: flex; gap:10px">
            <a href="{{ route('customers.edit', ['id' => $customer->id]) }}">
               Edit
            </a>

            <form method="POST" action="{{ route('customers.destroy', ['id' => $customer->id]) }}">
               @csrf
               @method('DELETE')
               <button type="submit"> Delete </button>
            </form>
         </td>
      </tr>
      @empty
         <p>Data empty</p>
      @endforelse
     
   </table>

   <div>
    @if ($customers->previousPageUrl())
        <a href="{{ $customers->previousPageUrl() }}">← Sebelumnya</a>
    @endif

    <span>Halaman {{ $customers->currentPage() }} dari {{ $customers->lastPage() }}</span>

    @if ($customers->nextPageUrl())
        <a href="{{ $customers->nextPageUrl() }}">Berikutnya →</a>
    @endif
</div>

   {{-- @forelse ($customers as $customer)
      <p>{{ $customer['name'] }}</p>
   @empty
      <p>Date empty</p>
   @endforelse --}}

   <a href="{{ route('customers.trash') }}">Lihat sampah</a>
</body>
</html>