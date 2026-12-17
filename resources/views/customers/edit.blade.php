<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <meta http-equiv="X-UA-Compatible" content="ie=edge">
   <title>Edit Customer</title>
</head>
<body>
    <h1>Edit Customer</h1>

    <form method="POST" action="{{ route('customers.update', $customer->id) }}">
      @csrf
      @method('PUT')

      <div>
         <label for="name">Name</label>
         <input id="name" name="name" value="{{ old('name', $customer->name) }}">
         @error('name')
            <p>{{ $message }}</p>
         @enderror
      </div>

       <div>
            <label for="age">Umur</label>
            <input id="age" name="age" type="number"
                value="{{ old('age', $customer->age) }}">
            @error('age') <p>{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="address">Alamat</label>
            <input id="address" name="address"
                value="{{ old('address', $customer->address) }}">
            @error('address') <p>{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="email">Email</label>
            <input id="email" name="email" type="email"
                value="{{ old('email', $customer->email) }}">
            @error('email') <p>{{ $message }}</p> @enderror
        </div>

        <div>
         <label for="category_id">Category</label>
         <select name="category_id" id="category_id">
            <option value="">Empty Category</option>
            @foreach ($categories as $category )
               <option value="{{ $category->id }}"
                  @selected((string) old('category_id', $customer->category_id) === (string) $category->id)>
                  {{ $category->name }}
               </option>
            @endforeach
         </select>
         @error('category_id')
            <p>{{ $message }}</p>
         @enderror
        </div>

        <button type="submit">Edit</button>
        <a href="{{ route('customers.index') }}">Kembali</a>
    </form>
</body>
</html>