# Laravel Blade Fundamentals

**Laravel 12 · Tailwind CSS · PHP · Tanpa database**

## Tujuan pembelajaran

Memahami rendering data, directive, layout, partial, reusable component, props, slot, attribute bag, validasi form, dan CRUD sederhana berbasis session. Semua contoh kode menggunakan bahasa Inggris. Praktik menggunakan modul Product Management yang terpisah dari CRUD database.

## 1. Persiapan

Gunakan project Laravel 12 yang sudah tersedia atau buat project baru dengan `composer create-project laravel/laravel blade-lab "^12.0"`. Tidak perlu starter kit, model, migration, maupun database.

Ubah `.env`:

```env
SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
```

```bash
php artisan config:clear
npm install
composer run dev
```

Pastikan `resources/css/app.css` memuat Tailwind sesuai konfigurasi bawaan Laravel. Akses `http://localhost:8000`. Semua contoh route ditambahkan ke `routes/web.php`, yang sudah memiliki `use Illuminate\Support\Facades\Route;`.

## 2. Rendering data

Tambahkan route berikut:

```php
Route::get('/blade-lab', function () {
    $profile = [
        'name' => 'Alex Morgan',
        'age' => 25,
        'active' => true,
        'skills' => ['PHP', 'Laravel', 'JavaScript'],
    ];
    $message = '<strong>Hello World</strong>';
    return view('blade-lab.home', compact('profile', 'message'));
});
```

Buat `resources/views/blade-lab/home.blade.php`:

```blade
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blade Lab</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 p-8">
    <h1>{{ $profile['name'] }}</h1>
    <p>Age: {{ $profile['age'] }}</p>
    <p>{{ strtoupper($profile['name']) }}</p>
    <p>{{ $profile['active'] ? 'Active' : 'Inactive' }}</p>
    <p>{{ $profile['skills'][0] }}</p>
    <p>{{ $message }}</p>
    <p>{!! $message !!}</p>
    {{-- Blade comment --}}
    <pre>{{ json_encode($profile, JSON_PRETTY_PRINT) }}</pre>
</body>
</html>
```

`compact('profile', 'message')` membentuk array dengan nama variabel sebagai key. Blade menggunakan `{{ }}` untuk output yang di-escape. `{!! !!}` merender HTML mentah; jangan gunakan untuk input pengguna karena risiko XSS. Blade comment tidak dikirim ke browser.

Debugging: `@dump($profile)` menampilkan data dan melanjutkan rendering; `@dd($profile)` menghentikan eksekusi. Hapus debugging setelah selesai.

**Latihan:** Tambahkan field email, tampilkan jumlah skill dengan `count()`, dan tampilkan nama dalam huruf kapital.

## 3. Conditional rendering

Tambahkan contoh berikut di dalam body halaman lab:

```blade
@if ($profile['active'])
    <span>Active</span>
@else
    <span>Inactive</span>
@endif

@unless ($profile['active'])
    <p>Account disabled.</p>
@endunless

@switch(count($profile['skills']))
    @case(0)
        <p>Beginner</p>
        @break
    @case(1)
        <p>Learning</p>
        @break
    @default
        <p>Multiple skills</p>
@endswitch

@isset($profile['email'])
    <p>{{ $profile['email'] }}</p>
@endisset

@empty($profile['skills'])
    <p>No skills.</p>
@endempty
```

`@elseif` dapat digunakan untuk kondisi tambahan. `@unless` merupakan kebalikan `@if`. `@isset` mengecek nilai tersedia dan bukan null, sedangkan `@empty` mengecek nilai kosong menurut PHP.

**Latihan:** Ubah active menjadi false dan amati hasilnya.

## 4. Looping

```blade
@foreach ($profile['skills'] as $skill)
    <p>{{ $loop->iteration }}. {{ $skill }}</p>
@endforeach

@forelse ($profile['skills'] as $skill)
    <p>{{ $skill }}</p>
@empty
    <p>No skills found.</p>
@endforelse

@for ($i = 1; $i <= 3; $i++)
    <p>{{ $i }}</p>
@endfor
```

| Property `$loop` | Fungsi |
|---|---|
| index | Indeks mulai 0 |
| iteration | Nomor mulai 1 |
| first / last | Item pertama / terakhir |
| count | Jumlah item |
| remaining | Sisa iterasi |
| odd / even | Iterasi ganjil / genap |
| parent | Loop induk pada nested loop |

`@continue` dan `@break` dapat digunakan di dalam loop, termasuk bentuk kondisional `@continue($skill === 'PHP')`.

**Latihan:** Tampilkan skill dalam tabel dan gunakan `@class(['bg-slate-100' => $loop->even])` pada baris.

## 5. Template inheritance

Buat `resources/views/layouts/lab.blade.php`:

```blade
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Blade Lab')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="bg-slate-100 text-slate-900">
    @include('blade-lab.partials.navbar')
    <main class="mx-auto max-w-5xl p-6">
        @yield('content')
    </main>
    @include('blade-lab.partials.footer')
    @stack('scripts')
</body>
</html>
```

Buat `resources/views/blade-lab/partials/navbar.blade.php`:

```blade
<nav class="bg-slate-900 p-4 text-white">
    <a href="{{ url('/blade-lab') }}">Blade Lab</a>
    <a class="ml-4" href="{{ url('/blade-lab/about') }}">About</a>
</nav>
```

Buat `resources/views/blade-lab/partials/footer.blade.php`:

```blade
<footer class="p-6 text-center text-slate-500">
    Copyright {{ date('Y') }} {{ $brand ?? 'Blade Lab' }}
</footer>
```

Refactor `home.blade.php`: pindahkan isi body latihan sebelumnya ke section content (jangan menyalin tag html/head/body).

```blade
@extends('layouts.lab')
@section('title', 'Home')
@section('content')
    <h1 class="text-2xl font-bold">Hello, {{ $profile['name'] }}</h1>
    @foreach ($profile['skills'] as $skill)
        <p>{{ $skill }}</p>
    @endforeach
@endsection
```

Tambahkan route `Route::view('/blade-lab/about', 'blade-lab.about');` dan buat `resources/views/blade-lab/about.blade.php`:

```blade
@extends('layouts.lab')
@section('title', 'About')
@section('content')
    <h1>About Blade Lab</h1>
@endsection
@push('scripts')
    <script>console.log('About page');</script>
@endpush
```

`@extends` memilih parent layout, `@yield` menyediakan placeholder, `@section` mengisi placeholder. Inline section tidak membutuhkan `@endsection`; block section membutuhkan penutup. `@push` menambahkan konten ke `@stack` dengan nama yang sama; `@prepend` menambah di awal stack.

## 6. Partials

`@include('blade-lab.partials.footer', ['brand' => 'Product Lab'])` mengirim data tambahan ke partial. Partial juga mewarisi data view induk.

| Directive | Fungsi |
|---|---|
| @include | Sisipkan view |
| @includeIf | Sisipkan jika view tersedia |
| @includeWhen | Sisipkan jika kondisi true |
| @includeUnless | Sisipkan jika kondisi false |
| @includeFirst | Pilih view pertama yang tersedia |

**Latihan:** Buat partial sidebar dan gunakan di dua halaman.

## 7. Component-based layout dan slot

Alternatif template inheritance adalah anonymous component. Buat `resources/views/components/lab-layout.blade.php` (atau `php artisan make:component LabLayout --view`).

```blade
@props(['title' => 'Product Lab'])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 text-slate-900">
    <nav class="bg-slate-900 p-4 text-white">Product Lab</nav>
    <main class="mx-auto max-w-5xl space-y-4 p-6">
        @isset($header)
            <header>{{ $header }}</header>
        @endisset
        @if (session('success'))
            <x-lab-alert>{{ session('success') }}</x-lab-alert>
        @endif
        {{ $slot }}
    </main>
    @include('blade-lab.partials.footer')
</body>
</html>
```

`$slot` adalah isi default component. Named slot memungkinkan beberapa area konten. `@props` mendefinisikan parameter dan default value. Layout ini menggunakan alert yang dibuat pada langkah berikutnya.

## 8. Reusable anonymous components

Buat file berikut dalam `resources/views/components/`.

### lab-card.blade.php

```blade
<div {{ $attributes->class(['rounded-lg bg-white p-6 shadow']) }}>
    @isset($header)
        <div class="mb-4 border-b pb-3">{{ $header }}</div>
    @endisset
    {{ $slot }}
</div>
```

### lab-button.blade.php

```blade
@props(['type' => 'button', 'variant' => 'primary'])
@php
    $color = match ($variant) {
        'danger' => 'bg-red-600 text-white',
        'secondary' => 'bg-slate-200 text-slate-900',
        default => 'bg-blue-600 text-white',
    };
@endphp
<button {{ $attributes->class(['rounded px-4 py-2', $color])->merge(['type' => $type]) }}>
    {{ $slot }}
</button>
```

### lab-alert.blade.php

```blade
@props(['variant' => 'success'])
<div role="status" {{ $attributes->class([
    'rounded p-4',
    'bg-green-100 text-green-800' => $variant === 'success',
    'bg-red-100 text-red-800' => $variant === 'error',
]) }}>
    {{ $slot }}
</div>
```

### lab-input.blade.php

```blade
@props(['name', 'label', 'type' => 'text', 'value' => ''])
<div>
    <label for="{{ $name }}" class="mb-1 block font-medium">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
        value="{{ old($name, $value) }}"
        {{ $attributes->class(['w-full rounded border p-2', 'border-red-500' => $errors->has($name)]) }}>
    @error($name)
        <p class="text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
```

### Praktik component

Tambahkan `Route::view('/blade-lab/components', 'blade-lab.components');` dan buat `resources/views/blade-lab/components.blade.php`:

```blade
<x-lab-layout title="Components">
    <x-slot:header><h1 class="text-2xl font-bold">Component Lab</h1></x-slot:header>
    <x-lab-card class="max-w-xl">
        <x-slot:header>Reusable UI</x-slot:header>
        <x-lab-alert>Success message</x-lab-alert>
        <x-lab-input name="name" label="Product Name" required />
        <x-lab-button class="mt-4">Save</x-lab-button>
        <x-lab-button variant="danger">Delete</x-lab-button>
    </x-lab-card>
</x-lab-layout>
```

Akses `/blade-lab/components`. Atribut tanpa titik dua adalah string; `:value="$product['name']"` mengevaluasi ekspresi PHP. `$attributes` menampung atribut yang bukan props. `class()` menggabungkan CSS class; `merge()` menggabungkan default attributes. `required`, `disabled`, `id`, dan class dapat diteruskan ke elemen HTML.

## 9. Class-based component

Gunakan jika component membutuhkan logic PHP yang lebih terstruktur.

```bash
php artisan make:component PriceLabel
```

`app/View/Components/PriceLabel.php`:

```php
<?php
namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class PriceLabel extends Component
{
    public function __construct(public int $amount) {}

    public function formatted(): string
    {
        return 'Rp ' . number_format($this->amount, 0, ',', '.');
    }

    public function render(): View
    {
        return view('components.price-label');
    }
}
```

`resources/views/components/price-label.blade.php`:

```blade
<span {{ $attributes->class(['font-semibold']) }}>{{ $formatted() }}</span>
```

Gunakan `<x-price-label :amount="150000" />` pada halaman component. Public property dan public method tersedia dalam template component.

## 10. Form dan directive pendukung

| Syntax | Fungsi |
|---|---|
| @csrf | Token perlindungan CSRF untuk form mutasi |
| @method('PUT') | Method spoofing karena HTML form hanya mendukung GET/POST |
| @error('name') | Menampilkan pesan validasi field |
| old('name', $default) | Mengembalikan input sebelumnya atau default |
| @selected($condition) | Atribut selected pada option |
| @checked($condition) | Atribut checked pada checkbox |
| @disabled($condition) | Atribut disabled |
| @required($condition) | Atribut required |
| @readonly($condition) | Atribut readonly |
| @class([...]) | Class kondisional |
| @style([...]) | Inline style kondisional |

Validasi tetap harus dilakukan di server, bukan hanya melalui atribut HTML.

## 11. Mini project: CRUD Product Management tanpa database

Gunakan session sebagai penyimpanan sementara per browser. Data bertahan antar-request dalam session yang sama, tetapi bukan penyimpanan permanen atau multi-user. Tidak ada Eloquent maupun migration.

### 11.1 Controller

```bash
php artisan make:controller LabProductController
```

Isi `app/Http/Controllers/LabProductController.php`:

```php
<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

class LabProductController extends Controller
{
    private function products(): array
    {
        return session('lab_products', [
            'demo-1' => ['id' => 'demo-1', 'name' => 'Keyboard', 'price' => 250000, 'category' => 'Accessories'],
            'demo-2' => ['id' => 'demo-2', 'name' => 'Monitor', 'price' => 1500000, 'category' => 'Electronics'],
        ]);
    }

    private function find(string $id): array
    {
        $products = $this->products();
        abort_unless(isset($products[$id]), 404);
        return $products[$id];
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'price' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'category' => ['required', 'in:Accessories,Electronics,Other'],
        ]);
    }

    public function index()
    {
        $products = $this->products();
        return view('blade-lab.products.index', compact('products'));
    }

    public function create()
    {
        return view('blade-lab.products.create');
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $id = (string) Str::uuid();
        $products = $this->products();
        $products[$id] = ['id' => $id, ...$data];
        session(['lab_products' => $products]);
        return redirect()->route('lab-products.index')->with('success', 'Product created.');
    }

    public function edit(string $product)
    {
        $product = $this->find($product);
        return view('blade-lab.products.edit', compact('product'));
    }

    public function update(Request $request, string $product)
    {
        $this->find($product);
        $data = $this->validated($request);
        $products = $this->products();
        $products[$product] = ['id' => $product, ...$data];
        session(['lab_products' => $products]);
        return redirect()->route('lab-products.index')->with('success', 'Product updated.');
    }

    public function destroy(string $product)
    {
        $this->find($product);
        $products = $this->products();
        unset($products[$product]);
        session(['lab_products' => $products]);
        return redirect()->route('lab-products.index')->with('success', 'Product deleted.');
    }
}
```

### 11.2 Routing

Tambahkan import controller dan resource route di `routes/web.php`:

```php
use App\Http\Controllers\LabProductController;

Route::resource('lab-products', LabProductController::class)
    ->parameters(['lab-products' => 'product'])
    ->except(['show']);
```

```bash
php artisan route:list --path=lab-products
```

| Method | URI | Action |
|---|---|---|
| GET | /lab-products | index |
| GET | /lab-products/create | create |
| POST | /lab-products | store |
| GET | /lab-products/{product}/edit | edit |
| PUT/PATCH | /lab-products/{product} | update |
| DELETE | /lab-products/{product} | destroy |

Parameter product adalah string ID, bukan model binding Eloquent.

### 11.3 READ

Buat `resources/views/blade-lab/products/index.blade.php`:

```blade
<x-lab-layout title="Products">
    <x-slot:header>
        <div class="flex items-center justify-between">
            <h1 class="text-2xl font-bold">Products</h1>
            <a class="rounded bg-blue-600 px-4 py-2 text-white" href="{{ route('lab-products.create') }}">Add Product</a>
        </div>
    </x-slot:header>
    <x-lab-card class="overflow-x-auto">
        <table class="w-full text-left">
            <thead><tr class="border-b"><th class="p-2">No.</th><th>Name</th><th>Price</th><th>Category</th><th>Actions</th></tr></thead>
            <tbody>
                @forelse ($products as $product)
                    <tr @class(['border-b', 'bg-slate-50' => $loop->even])>
                        <td class="p-2">{{ $loop->iteration }}</td>
                        <td>{{ $product['name'] }}</td>
                        <td><x-price-label :amount="(int) $product['price']" /></td>
                        <td>{{ $product['category'] }}</td>
                        <td class="flex gap-2 p-2">
                            <a class="rounded bg-amber-400 px-3 py-2" href="{{ route('lab-products.edit', $product['id']) }}">Edit</a>
                            <form method="POST" action="{{ route('lab-products.destroy', $product['id']) }}" onsubmit="return confirm('Delete this product?')">
                                @csrf
                                @method('DELETE')
                                <x-lab-button type="submit" variant="danger">Delete</x-lab-button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-6 text-center">No products found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-lab-card>
</x-lab-layout>
```

### 11.4 Reusable form partial

Buat `resources/views/blade-lab/products/form.blade.php`:

```blade
<x-lab-input name="name" label="Product Name" :value="$product['name'] ?? ''" required />
<x-lab-input name="price" label="Price" type="number" :value="$product['price'] ?? ''" min="0" step="1" required />
<div>
    <label for="category" class="block font-medium">Category</label>
    <select id="category" name="category" class="w-full rounded border p-2" required>
        <option value="">Select category</option>
        @foreach (['Accessories', 'Electronics', 'Other'] as $category)
            <option value="{{ $category }}" @selected(old('category', $product['category'] ?? '') === $category)>{{ $category }}</option>
        @endforeach
    </select>
    @error('category')
        <p class="text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
<x-lab-button type="submit">{{ $submitLabel }}</x-lab-button>
<a class="ml-2 underline" href="{{ route('lab-products.index') }}">Cancel</a>
```

### 11.5 CREATE

`resources/views/blade-lab/products/create.blade.php`:

```blade
<x-lab-layout title="Add Product">
    <x-slot:header><h1 class="text-2xl font-bold">Add Product</h1></x-slot:header>
    <x-lab-card>
        <form class="space-y-4" method="POST" action="{{ route('lab-products.store') }}">
            @csrf
            @include('blade-lab.products.form', ['product' => [], 'submitLabel' => 'Save Product'])
        </form>
    </x-lab-card>
</x-lab-layout>
```

### 11.6 UPDATE

`resources/views/blade-lab/products/edit.blade.php`:

```blade
<x-lab-layout title="Edit Product">
    <x-slot:header><h1 class="text-2xl font-bold">Edit Product</h1></x-slot:header>
    <x-lab-card>
        <form class="space-y-4" method="POST" action="{{ route('lab-products.update', $product['id']) }}">
            @csrf
            @method('PUT')
            @include('blade-lab.products.form', ['product' => $product, 'submitLabel' => 'Update Product'])
        </form>
    </x-lab-card>
</x-lab-layout>
```

### 11.7 DELETE dan flash message

Form delete sudah dibuat pada halaman index. Konfirmasi JavaScript mencegah penghapusan tidak sengaja; bukan mekanisme keamanan server. Controller menghapus item dari array session dan redirect dengan flash message. Layout menampilkan pesan melalui `<x-lab-alert>`.

Alur CRUD: browser → route → controller → session → redirect/view → Blade → HTML. Pada validasi gagal, Laravel mengembalikan pengguna ke form beserta errors dan old input.

## 12. Fitur tambahan Blade

```blade
@php($total = count($profile['skills']))
<p>{{ $total }}</p>
@once
    <p>Rendered once per rendering cycle.</p>
@endonce
@verbatim
    <p>{{ clientSideVariable }}</p>
@endverbatim
@env('local')
    <p>Local environment</p>
@endenv
```

Gunakan `{{ Illuminate\Support\Js::from($profile) }}` untuk menyisipkan data PHP ke JavaScript secara aman dalam konteks script. `@auth`, `@guest`, `@can` dan `@cannot` tersedia untuk autentikasi dan otorisasi, tetapi tidak dipraktikkan karena modul ini tidak menggunakan login. Directive tersebut tidak menggantikan pemeriksaan akses di server.

Dynamic component: `<x-dynamic-component :component="$componentName" />`, dengan nama component berasal dari pilihan yang dikendalikan aplikasi.

## 13. Pengujian manual

Buka `/blade-lab`, `/blade-lab/about`, `/blade-lab/components`, lalu `/lab-products`.

- [ ] Layout dan navbar tampil konsisten.
- [ ] Props, default slot, named slot dan custom class berfungsi.
- [ ] Dua produk dummy muncul pada awal session.
- [ ] Create menambah produk dan menampilkan flash message.
- [ ] Harga negatif ditolak oleh validasi server.
- [ ] Input valid tetap tersedia setelah validasi gagal.
- [ ] Edit menampilkan data lama dan menyimpan perubahan.
- [ ] Cancel pada konfirmasi delete tidak menghapus data.
- [ ] Delete menghapus produk; hapus semua untuk menguji empty state.
- [ ] Refresh halaman mempertahankan data session.
- [ ] ID tidak ditemukan menghasilkan 404.

## 14. Troubleshooting

| Masalah | Solusi |
|---|---|
| Database connection error | Pastikan session/cache memakai file, queue sync, lalu config:clear |
| Vite manifest not found | Jalankan npm install dan composer run dev, atau npm run build |
| View not found | Cocokkan path file dan dot notation view |
| Component not found | Periksa folder components dan nama kebab-case |
| Undefined variable | Periksa compact(), props, dan data yang diteruskan |
| Route not defined | Periksa php artisan route:list |
| 419 Page Expired | Periksa @csrf, cookie dan session |
| 405 Method Not Allowed | Periksa HTTP method dan @method |
| Perubahan view tidak terlihat | Jalankan php artisan view:clear |

## 15. Tantangan akhir

Refactor link navigasi menjadi reusable component, buat component badge kategori, tambahkan checkbox status produk beserta validasi server, dan buat filter kategori menggunakan query string. Setelah seluruh latihan berhasil, baru lanjutkan ke Eloquent dan database dengan mempertahankan komponen Blade yang sudah dibuat.

Referensi: https://laravel.com/docs/12.x/blade · https://laravel.com/docs/12.x/controllers · https://laravel.com/docs/12.x/validation · https://laravel.com/docs/12.x/session
