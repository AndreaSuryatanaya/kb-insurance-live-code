<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <meta http-equiv="X-UA-Compatible" content="ie=edge">
   <title>Tambah Customer</title>
</head>
<body>
   <h1>Add Customer</h1>

   <form method="POST" action="{{ route('customers.store') }}">
   @csrf

   <div>
      <label for="name">Name</label>
      <input id="name" name="name" value="{{ old('name') }}">
      @error('name')
         <p>{{ $message }}</p>
      @enderror
   </div>

         <div>
            <label for="age">Age</label>
            <input id="age" name="age" type="number" value="{{ old('age') }}">
            @error('age') <p>{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="address">Address</label>
            <input id="address" name="address" value="{{ old('address') }}">
            @error('address') <p>{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}">
            @error('email') <p>{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="category_id">Category</label>
            <select name="category_id" id="category_id">
               <option value="">No Category</option>
               @foreach ($categories as $category)
                  <option value="{{ $category->id }}"
                     @selected(old('category_id') == $category->id)>
                     {{ $category->name }}
                  </option>
               @endforeach
            </select>
            @error('category_id')
                <p>{{ $message }}</p>
            @enderror
        </div>

        <button type="submit">Save</button>
        <a href="{{ route('customers.index') }}">Kembali</a>
</form>
</body>
</html>