<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <meta http-equiv="X-UA-Compatible" content="ie=edge">
   <title>Document</title>
</head>
<body>
   <h1>Home page</h1>
   {{-- @ VS {{  }} --}}

   {{-- {{ $data }} --}}
   <p>Name : {{ $profile['name'] }}</p>
   <p>Age : {{ $profile['age'] }}</p>
   
   @if ($profile['is_active'])
      <p>Active</p>
   @else
      <p>Inactive</p>
   @endif

   {{-- <p>Active :
      {{ $profile['is_active'] }}
   </p> --}}

   @foreach ( $profile['hobby'] as $hob)
      <p>{{ $hob }}</p>
   @endforeach

   {{-- with empty --}}
   @forelse ( $profile['hobby'] as $hob2 )
      <p>{{ $hob2 }}</p>
   @empty
      <p>No hobby</p>
   @endforelse


</body>
</html>