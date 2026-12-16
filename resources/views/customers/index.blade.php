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
   <table>
      <tr>
         <th>ID</th>
         <th>Name</th>
         <th>Address</th>
         <th>Category</th>
         <th>Detail</th>
      </tr>
      @forelse ($customers as $customer )
      <tr>
         <td>{{ $customer->id }}</td>
         <td>{{ $customer['name'] }}</td>
         <td>{{ $customer->address s}}</td>
         <td>{{ $customer['category']['name'] }}</td>
         <td> <a href="{{ route('customers.show', $customer->id) }}">
            Detail
         </a>
      </td>
      </tr>
      @empty
         <p>Data empty</p>
      @endforelse
     
   </table>

   {{-- @forelse ($customers as $customer)
      <p>{{ $customer['name'] }}</p>
   @empty
      <p>Date empty</p>
   @endforelse --}}

</body>
</html>