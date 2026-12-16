# Hari 2 — CRUD Lengkap, Arsitektur Kode, Autentikasi & Otorisasi

**Durasi:** 4 jam 30 menit (270 menit).  
**Studi kasus:** pengelolaan Customer dan Category pada proyek Laravel yang sudah dibuat di hari pertama.  
**Cara menggunakan:** ikuti urutan bab. Semua perintah dan perubahan kode di dokumen ini adalah instruksi praktik; pembuatan dokumen tidak menjalankan migrasi atau mengubah aplikasi.

## 1. Tujuan, batas lingkup, dan persiapan pengajar

Setelah sesi, peserta dapat membuat, membaca, mengubah, mencari, memfilter, menghapus sementara, dan memulihkan Customer; memisahkan akses data dan logika aplikasi; serta membatasi operasi berdasarkan pengguna yang login dan role-nya.

Customer menjadi modul CRUD utama. Category digunakan sebagai master pilihan; CRUD Category menjadi tugas lanjutan. Tidak ada kepemilikan Customer per pengguna dalam skema awal, sehingga akses pada materi ini berlaku terhadap seluruh Customer. Sistem produksi yang membutuhkan pembatasan per cabang/pemilik perlu aturan tambahan.

Materi cukup padat: gunakan contoh kode sebagai bahan pendamping, ketik bersama bagian inti, dan demonstrasikan reset password/email verification. Pengajar perlu mencoba instalasi dependensi dan menyiapkan akun uji sebelum kelas agar waktu kelas tidak habis untuk unduhan.

| Waktu relatif | Menit | Kegiatan |
|---|---:|---|
| 00:00–00:10 | 10 | Cek proyek dan perbaikan awal |
| 00:10–01:25 | 75 | Materi 5: CRUD, validasi, search, soft delete |
| 01:25–02:10 | 45 | Materi 6: Service, Repository, DI, SOLID |
| 02:10–02:20 | 10 | Istirahat |
| 02:20–03:10 | 50 | Materi 7: Breeze dan session |
| 03:10–04:10 | 60 | Materi 8: middleware, Gate, Policy, multi-role |
| 04:10–04:30 | 20 | Pengujian akses, AI review, diskusi |
| **Total** | **270** | **4 jam 30 menit** |

### Kondisi awal yang ditemukan pada proyek

- `composer.json`: Laravel `^12.0`, PHP `^8.2`; Breeze belum tercantum.
- `CustomerController`: `index` dan `show` sudah ada; aksi tulis masih kosong.
- Customer mempunyai `name`, `age`, `address`, `email`, dan `category_id` nullable.
- Customer `belongsTo` Category; Category `hasMany` Customer.
- Kolom email Customer belum memiliki indeks unique.
- Route daftar menggunakan `customer.index`, sedangkan detail memakai `customers.show`.
- Route `/login` masih mengarah ke `HomeController::login`.
- View daftar mengandung typo `{{ $customer->address s}}`.
- Base `Controller` kosong dan tidak memiliki trait `AuthorizesRequests`. Contoh menggunakan `Gate::authorize()` agar cocok dengan proyek.
- Ada file SQLite, tetapi koneksi aktif harus diperiksa sendiri dari konfigurasi lokal. Jangan menyimpulkan koneksi aktif hanya dari keberadaan file.

### Persiapan sebelum kelas

1. Buat salinan proyek dan database latihan. Folder yang diperiksa belum merupakan Git repository; jangan mengasumsikan tersedia rollback Git.
2. Pastikan PHP, Composer, Node/npm, serta MySQL tersedia. Catat versi yang digunakan pengajar.
3. Jika menggunakan MySQL, buat database kosong `kb_insurance_training`, lalu atur `.env` lokal:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=kb_insurance_training
DB_USERNAME=isi_user_lokal
DB_PASSWORD=isi_password_lokal
```

4. Jalankan berikut pada salinan latihan:

```bash
composer install
npm install
php artisan config:clear
php artisan migrate:status
php artisan migrate
php artisan route:list
php artisan serve
```

Jalankan `npm run dev` pada terminal kedua. Pindah dari SQLite ke MySQL tidak otomatis memindahkan data. Pada database baru, jalankan `php artisan db:seed` satu kali. Seeder Customer awal memakai insert biasa dan mengasumsikan ID category 1, 2, 3, sehingga jangan mengulangnya tanpa memeriksa data. Hindari `migrate:fresh` pada database berisi data yang ingin disimpan.

**Checkpoint:** peserta dapat membuka daftar Customer dan menjelaskan relasinya dengan Category.

## 2. Materi 5 — Validasi Form & CRUD Lengkap (75 menit)

Pembagian: 10 menit perbaikan dan migration, 15 menit validasi, 25 menit controller/form, 15 menit search/restore/error, 10 menit praktik dan review.

### Langkah 5.1 — Rapikan fondasi

Perbaiki typo menjadi `{{ $customer->address }}`. Untuk kategori nullable, gunakan `{{ $customer->category?->name ?? '-' }}`. Selanjutnya kita mengganti view daftar dengan contoh lengkap di bawah.

Di `routes/web.php`, hapus dua route Customer lama dan tambahkan:

```php
// Pertahankan import CustomerController yang sudah ada.
Route::patch('/customers/{customer}/restore', [CustomerController::class, 'restore'])
    ->name('customers.restore');
Route::resource('customers', CustomerController::class);
```

Gunakan nama `customers.index` secara konsisten pada semua tautan. Resource route membuat tujuh aksi: index, create, store, show, edit, update, destroy. `{customer}` harus cocok dengan parameter `Customer $customer` untuk route model binding.

Pada tahap ini route belum dilindungi login: jalankan hanya di lingkungan latihan lokal. Pembatasan ditambahkan pada Materi 7 dan 8.

### Langkah 5.2 — Soft delete

```bash
php artisan make:migration add_deleted_at_to_customers_table --table=customers
```

Isi method migration baru (pertahankan import bawaan):

```php
public function up(): void
{
    Schema::table('customers', function (Blueprint $table) {
        $table->softDeletes();
    });
}

public function down(): void
{
    Schema::table('customers', function (Blueprint $table) {
        $table->dropSoftDeletes();
    });
}
```

Di `app/Models/Customer.php`, tambahkan import dan trait tanpa menghapus properti/relasi lama:

```php
use Illuminate\Database\Eloquent\SoftDeletes;

// Di dalam class Customer:
use SoftDeletes;
```

```bash
php artisan migrate
```

`delete()` sekarang mengisi `deleted_at`. Query biasa menyembunyikan baris itu; `onlyTrashed()` mengambil data terhapus; `restore()` mengosongkan `deleted_at`. Kita tidak menyediakan `forceDelete()` dalam modul ini.

### Langkah 5.3 — Form Request dan custom rule

Aturan latihan: nama wajib, umur 17–100, alamat wajib, email valid, dan kategori opsional tetapi harus ada jika dipilih. Nama tidak boleh memuat angka. Ini asumsi latihan, bukan aturan universal untuk nama pelanggan.

```bash
php artisan make:request StoreCustomerRequest
php artisan make:request UpdateCustomerRequest
php artisan make:rule CustomerName
```

Isi `app/Rules/CustomerName.php`:

```php
<?php
namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class CustomerName implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && preg_match('/\p{N}/u', $value)) {
            $fail('Nama customer tidak boleh mengandung angka.');
        }
    }
}
```

Isi `app/Http/Requests/StoreCustomerRequest.php`:

```php
<?php
namespace App\Http\Requests;

use App\Rules\CustomerName;
use Illuminate\Foundation\Http\FormRequest;

class StoreCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Pada Materi 8, Policy diperiksa di controller.
    }

    public function rules(): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:255', new CustomerName],
            'age' => ['required', 'integer', 'between:17,100'],
            'address' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama customer wajib diisi.',
            'age.between' => 'Umur harus berada antara 17 dan 100 tahun.',
            'email.email' => 'Format email tidak valid.',
            'category_id.exists' => 'Kategori yang dipilih tidak tersedia.',
        ];
    }
}
```

Isi `app/Http/Requests/UpdateCustomerRequest.php`:

```php
<?php
namespace App\Http\Requests;

class UpdateCustomerRequest extends StoreCustomerRequest
{
    // Aturan create dan update saat ini sama.
}
```

Jelaskan `required`, `nullable`, `string`, `integer`, `max`, `between`, `exists`, serta `bail`. Form Request menjalankan validasi sebelum controller; form web yang gagal diarahkan kembali dengan error dan input lama. Controller hanya menyimpan `$request->validated()`.

**Diskusi unique (opsional, tidak dipakai dalam implementasi inti):** bila bisnis mengharuskan email Customer unik, audit duplikasi dahulu, tambahkan unique index database dan rule `Rule::unique('customers', 'email')`. Saat update gunakan `->ignore($this->route('customer'))`; jangan memakai ID dari input pengguna untuk `ignore`. Tentukan apakah email pada record soft delete tetap dicadangkan. Contoh paling sederhana mencadangkannya; jangan menambahkan `withoutTrashed()` jika indeks database tetap mengharuskan unik pada semua baris.

### Langkah 5.4 — Lengkapi controller

Ganti isi `app/Http/Controllers/CustomerController.php` dengan versi tahap CRUD berikut:

```php
<?php
namespace App\Http\Controllers;

use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\UpdateCustomerRequest;
use App\Models\Category;
use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'status' => ['nullable', 'in:active,trash'],
        ]);
        $query = Customer::with('category:id,name')->latest();
        if (($filters['status'] ?? 'active') === 'trash') {
            $query->onlyTrashed();
        }
        if ($search = ($filters['search'] ?? null)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }
        if ($category = ($filters['category_id'] ?? null)) {
            $query->where('category_id', $category);
        }
        $customers = $query->paginate(10)->withQueryString();
        $categories = Category::orderBy('name')->get();
        return view('customers.index', compact('customers', 'categories'));
    }

    public function create()
    {
        $customer = new Customer;
        $categories = Category::orderBy('name')->get();
        return view('customers.create', compact('customer', 'categories'));
    }

    public function store(StoreCustomerRequest $request)
    {
        Customer::create($request->validated());
        return to_route('customers.index')->with('success', 'Customer ditambahkan.');
    }

    public function show(Customer $customer)
    {
        $customer->load('category');
        return view('customers.detail', compact('customer'));
    }

    public function edit(Customer $customer)
    {
        $categories = Category::orderBy('name')->get();
        return view('customers.edit', compact('customer', 'categories'));
    }

    public function update(UpdateCustomerRequest $request, Customer $customer)
    {
        $customer->update($request->validated());
        return to_route('customers.index')->with('success', 'Customer diperbarui.');
    }

    public function destroy(Customer $customer)
    {
        $customer->delete();
        return to_route('customers.index')->with('success', 'Customer dihapus sementara.');
    }

    public function restore(string $customer)
    {
        $record = Customer::onlyTrashed()->findOrFail($customer);
        $record->restore();
        return to_route('customers.index', ['status' => 'trash'])
            ->with('success', 'Customer dipulihkan.');
    }
}
```

Pengelompokan pencarian menggunakan closure menjaga kondisi `(name cocok OR email cocok) AND category cocok`. Eager loading `with()` menghindari query kategori berulang. `withQueryString()` mempertahankan filter ketika berpindah halaman. Binding normal tidak menemukan record terhapus, sehingga restore melakukan pencarian eksplisit dengan `onlyTrashed()`.

### Langkah 5.5 — Buat form yang dipakai bersama

Buat `resources/views/customers/_form.blade.php`:

```blade
@csrf
@foreach (['name' => 'Nama', 'age' => 'Umur', 'address' => 'Alamat', 'email' => 'Email'] as $field => $label)
    <div>
        <label for="{{ $field }}">{{ $label }}</label>
        <input id="{{ $field }}" name="{{ $field }}"
            type="{{ $field === 'age' ? 'number' : ($field === 'email' ? 'email' : 'text') }}"
            value="{{ old($field, $customer->$field) }}" required>
        @error($field) <p role="alert">{{ $message }}</p> @enderror
    </div>
@endforeach
<div>
    <label for="category_id">Kategori</label>
    <select id="category_id" name="category_id">
        <option value="">Tanpa kategori</option>
        @foreach ($categories as $category)
            <option value="{{ $category->id }}"
                @selected((string) old('category_id', $customer->category_id) === (string) $category->id)>
                {{ $category->name }}
            </option>
        @endforeach
    </select>
    @error('category_id') <p role="alert">{{ $message }}</p> @enderror
</div>
<button type="submit">Simpan</button>
<a href="{{ route('customers.index') }}">Kembali</a>
```

Buat `resources/views/customers/create.blade.php`:

```blade
<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><title>Tambah Customer</title></head>
<body>
<h1>Tambah Customer</h1>
<form method="POST" action="{{ route('customers.store') }}">
    @include('customers._form')
</form>
</body></html>
```

Buat `resources/views/customers/edit.blade.php`:

```blade
<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><title>Edit Customer</title></head>
<body>
<h1>Edit Customer</h1>
<form method="POST" action="{{ route('customers.update', $customer) }}">
    @method('PUT')
    @include('customers._form')
</form>
</body></html>
```

Ganti `resources/views/customers/index.blade.php`:

```blade
<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><title>Customer</title></head>
<body>
<h1>Customer</h1>
@if (session('success')) <p role="status">{{ session('success') }}</p> @endif
@if ($errors->any())
    <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
@endif
<a href="{{ route('customers.create') }}">Tambah customer</a>
<form method="GET" action="{{ route('customers.index') }}">
    <input name="search" value="{{ request('search') }}" placeholder="Cari nama/email" aria-label="Cari nama atau email">
    <select name="category_id" aria-label="Kategori">
        <option value="">Semua kategori</option>
        @foreach ($categories as $category)
            <option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>
                {{ $category->name }}
            </option>
        @endforeach
    </select>
    <select name="status" aria-label="Status">
        <option value="active" @selected(request('status', 'active') === 'active')>Aktif</option>
        <option value="trash" @selected(request('status') === 'trash')>Sampah</option>
    </select>
    <button>Cari</button>
    <a href="{{ route('customers.index') }}">Reset</a>
</form>
<table>
    <thead><tr><th>Nama</th><th>Alamat</th><th>Kategori</th><th>Aksi</th></tr></thead>
    <tbody>
    @forelse ($customers as $customer)
        <tr>
            <td>{{ $customer->name }}</td>
            <td>{{ $customer->address }}</td>
            <td>{{ $customer->category?->name ?? '-' }}</td>
            <td>
                @if ($customer->trashed())
                    <form method="POST" action="{{ route('customers.restore', $customer->id) }}">
                        @csrf @method('PATCH')
                        <button>Pulihkan</button>
                    </form>
                @else
                    <a href="{{ route('customers.show', $customer) }}">Detail</a>
                    <a href="{{ route('customers.edit', $customer) }}">Edit</a>
                    <form method="POST" action="{{ route('customers.destroy', $customer) }}">
                        @csrf @method('DELETE')
                        <button>Hapus sementara</button>
                    </form>
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="4">Data tidak ditemukan.</td></tr>
    @endforelse
    </tbody>
</table>
{{ $customers->links() }}
</body></html>
```

View `customers/detail.blade.php` yang ada tetap dapat digunakan. Tambahkan kategori nullable dan link kembali; ubah label alamat yang saat ini masih bertuliskan Name.

Jelaskan bahwa `@csrf` melindungi form perubahan data dan `@method` memungkinkan PUT/PATCH/DELETE pada form HTML. `{{ }}` melakukan escaping; jangan menggantinya dengan output HTML mentah untuk data pengguna.

### Langkah 5.6 — Error handling

- Validasi gagal: tampilkan error dekat field dan pertahankan `old()`.
- Customer tidak ditemukan: binding atau `findOrFail()` menghasilkan 404.
- Pengguna tidak memiliki izin: Policy/Gate menghasilkan 403 pada Materi 8.
- Kesalahan tidak terduga: biarkan handler Laravel mencatat error; jangan mengubah semua exception menjadi pesan sukses atau 404.

Buat direktori `resources/views/errors`. Isi `403.blade.php`:

```blade
<!DOCTYPE html><html lang="id"><head><title>Akses ditolak</title></head>
<body><h1>403 — Akses ditolak</h1><p>Akun Anda tidak memiliki izin untuk tindakan ini.</p></body></html>
```

Buat `404.blade.php` dengan struktur yang sama, judul `404 — Halaman tidak ditemukan`, dan pesan `Data atau halaman yang diminta tidak tersedia.` Buat `500.blade.php` dengan judul `500 — Terjadi gangguan` dan pesan `Silakan coba kembali beberapa saat lagi.` Jangan tampilkan `$exception->getMessage()` pada halaman publik.

Untuk demo tampilan 500, gunakan salinan lokal dengan `APP_DEBUG=false`, jalankan `php artisan config:clear`, lalu buat route sementara yang melempar exception. Hapus route demo setelah selesai dan kembalikan konfigurasi lokal. Produksi wajib memakai `APP_DEBUG=false`. Baca detail error di `storage/logs/laravel.log`, tanpa membagikan isi sensitif ke AI.

**Checkpoint Materi 5:** umur 16 ditolak, kategori tidak valid ditolak, create/update berhasil, pencarian dapat digabung kategori, delete memindah data ke sampah, restore mengembalikan data. Refresh setelah POST tidak mengulangi submit karena controller melakukan redirect.

## 3. Materi 6 — Service Layer, Repository, dan DI (45 menit)

Pembagian: 10 menit konsep, 20 menit refactor bersama, 10 menit binding dan checkpoint, 5 menit SOLID.

Alur akhir: `Route → Controller → Service → Repository → Eloquent → Database`.

Controller menangani HTTP, Form Request memvalidasi input, Policy memeriksa izin, Service menjadi tempat aturan/use case, Repository menangani query penyimpanan. Untuk CRUD sekecil ini Service bisa terasa tipis; pola ini dipakai sebagai latihan dan dapat ditambah ketika aturan bisnis bertumbuh. Tidak setiap proyek memerlukan Repository di atas Eloquent.

### Langkah 6.1 — Kontrak repository

Buat direktori `app/Repositories` dan file `CustomerRepositoryInterface.php`:

```php
<?php
namespace App\Repositories;

use App\Models\Customer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface CustomerRepositoryInterface
{
    public function paginate(array $filters): LengthAwarePaginator;
    public function create(array $data): Customer;
    public function update(Customer $customer, array $data): Customer;
    public function delete(Customer $customer): void;
    public function findTrashed(string $id): Customer;
    public function restore(Customer $customer): void;
}
```

### Langkah 6.2 — Implementasi Eloquent

Buat `app/Repositories/EloquentCustomerRepository.php`:

```php
<?php
namespace App\Repositories;

use App\Models\Customer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentCustomerRepository implements CustomerRepositoryInterface
{
    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = Customer::with('category:id,name')->latest();
        if (($filters['status'] ?? 'active') === 'trash') {
            $query->onlyTrashed();
        }
        if ($search = ($filters['search'] ?? null)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }
        if ($category = ($filters['category_id'] ?? null)) {
            $query->where('category_id', $category);
        }
        return $query->paginate(10);
    }

    public function create(array $data): Customer
    {
        return Customer::create($data);
    }

    public function update(Customer $customer, array $data): Customer
    {
        $customer->update($data);
        return $customer;
    }

    public function delete(Customer $customer): void
    {
        $customer->delete();
    }

    public function findTrashed(string $id): Customer
    {
        return Customer::onlyTrashed()->findOrFail($id);
    }

    public function restore(Customer $customer): void
    {
        $customer->restore();
    }
}
```

### Langkah 6.3 — Service class

Buat `app/Services/CustomerService.php`:

```php
<?php
namespace App\Services;

use App\Models\Customer;
use App\Repositories\CustomerRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class CustomerService
{
    public function __construct(private CustomerRepositoryInterface $customers) {}

    public function list(array $filters): LengthAwarePaginator
    {
        return $this->customers->paginate($filters);
    }

    public function create(array $data): Customer
    {
        return $this->customers->create($this->normalize($data));
    }

    public function update(Customer $customer, array $data): Customer
    {
        return $this->customers->update($customer, $this->normalize($data));
    }

    public function delete(Customer $customer): void
    {
        $this->customers->delete($customer);
    }

    public function findTrashed(string $id): Customer
    {
        return $this->customers->findTrashed($id);
    }

    public function restore(Customer $customer): void
    {
        $this->customers->restore($customer);
    }

    private function normalize(array $data): array
    {
        $data['name'] = trim($data['name']);
        $data['email'] = mb_strtolower(trim($data['email']));
        return $data;
    }
}
```

Normalisasi email menjadi huruf kecil merupakan keputusan aplikasi latihan. Jika nanti satu use case mengubah beberapa tabel yang harus berhasil bersama, tempatkan `DB::transaction()` di Service. Satu operasi insert sederhana tidak memerlukan transaksi tambahan untuk ilustrasi saja.

### Langkah 6.4 — Binding dan resolving

Tambahkan import pada `app/Providers/AppServiceProvider.php`:

```php
use App\Repositories\CustomerRepositoryInterface;
use App\Repositories\EloquentCustomerRepository;
```

Tambahkan di method `register()` yang sudah ada:

```php
$this->app->bind(CustomerRepositoryInterface::class, EloquentCustomerRepository::class);
```

Container dapat membuat class konkret secara otomatis, tetapi perlu binding agar tahu implementasi sebuah interface. Pada constructor controller, Laravel akan membuat CustomerService dan menyediakan repository yang sesuai.

Demo di `php artisan tinker`:

```php
app(\App\Repositories\CustomerRepositoryInterface::class)::class;
// Hasil yang diharapkan: App\Repositories\EloquentCustomerRepository
```

### Langkah 6.5 — Refactor controller secara terarah

Tambahkan import `use App\Services\CustomerService;` dan constructor:

```php
public function __construct(private CustomerService $service) {}
```

Lakukan penggantian berikut pada controller Materi 5; pertahankan return view/redirect dan validasi filter:

| Bagian | Pengganti |
|---|---|
| `index`: mulai dari `$query = ...` sampai assignment `$customers` | `$customers = $this->service->list($filters)->withQueryString();` |
| `store`: `Customer::create(...)` | `$this->service->create($request->validated());` |
| `update`: `$customer->update(...)` | `$this->service->update($customer, $request->validated());` |
| `destroy`: `$customer->delete()` | `$this->service->delete($customer);` |
| `restore`: pencarian record | `$record = $this->service->findTrashed($customer);` |
| `restore`: `$record->restore()` | `$this->service->restore($record);` |

Query Category untuk dropdown dan pemuatan relasi detail tetap sederhana di controller pada latihan ini. Refactor terpisah dapat dilakukan bila kebutuhan Category bertambah.

**Checkpoint:** ulangi skenario Materi 5. Perilaku harus sama. Bila muncul `Target ... is not instantiable`, cek binding, namespace, serta provider yang terdaftar di `bootstrap/providers.php`.

### Langkah 6.6 — Lima prinsip SOLID

SOLID berisi **lima**, bukan enam prinsip:

| Prinsip | Kaitannya dengan latihan |
|---|---|
| Single Responsibility | Controller mengurus respons HTTP; Repository mengurus query |
| Open/Closed | Implementasi repository baru dapat ditambahkan melalui kontrak |
| Liskov Substitution | Implementasi pengganti wajib memenuhi tipe hasil dan perilaku kontrak |
| Interface Segregation | Kontrak Customer fokus pada operasi yang diperlukan modul |
| Dependency Inversion | Service bergantung pada interface repository |

Jangan menyamakan DI dan Dependency Inversion: DI adalah cara memasok dependency; Dependency Inversion adalah prinsip arah ketergantungan.

**Prompt AI latihan:** “Review CustomerService dan CustomerRepositoryInterface ini. Pertahankan perilaku CRUD, filter, soft delete, dan return type. Tunjukkan duplikasi, risiko query, serta alasan refactor. Jangan menambahkan pola baru tanpa kebutuhan. Berikan skenario uji regresi.” Kirim hanya kode latihan tanpa `.env` atau data pelanggan asli.

## 4. Materi 7 — Authentication dengan Breeze & Session (50 menit)

Pembagian: 10 menit instalasi/konflik, 15 menit register/login/logout, 15 menit reset/verifikasi, 10 menit session dan audit.

### Langkah 7.1 — Pasang Breeze Blade pada salinan latihan

Laravel 12 memperkenalkan starter kit baru; catatan rilis menyatakan Breeze tidak lagi menerima pembaruan tambahan. Materi tetap memakai Breeze sesuai silabus, dengan dependensi yang diuji pengajar. Jangan menganggapnya starter kit default Laravel 12. [Sumber: catatan rilis Laravel 12](https://laravel.com/docs/12.x/releases).

Sebelum instalasi, salin `routes/web.php`, view `auth/login.blade.php`, serta file frontend agar bisa dibandingkan: scaffolding dapat mengganti file yang sudah ada. Perintah berikut dijalankan peserta, bukan otomatis oleh dokumen:

```bash
composer require laravel/breeze --dev
php artisan breeze:install blade
npm install
npm run build
php artisan migrate
```

Jika installer meminta test framework, pilih PHPUnit agar konsisten dengan proyek. Jika Composer menolak kombinasi versi, periksa constraint PHP/framework/package; jangan memaksa dengan `--ignore-platform-reqs`. Pengajar menyediakan `composer.lock` yang telah diuji sebelum kelas.

### Langkah 7.2 — Rekonsiliasi route dan view

1. Hapus route GET `/login` lama yang mengarah ke HomeController; Breeze menyediakan route bernama `login`.
2. Pastikan `require __DIR__.'/auth.php';` ada tepat satu kali di `routes/web.php`.
3. Pertahankan route `/`, `/home`, `/dashboard`, dan profile yang diperlukan scaffold; jangan menimpa seluruh file dengan hanya route Customer.
4. Bungkus dua deklarasi route Customer dengan middleware:

```php
Route::middleware(['auth', 'verified'])->group(function () {
    Route::patch('/customers/{customer}/restore', [CustomerController::class, 'restore'])
        ->name('customers.restore');
    Route::resource('customers', CustomerController::class);
});
```

5. Periksa `php artisan route:list`: tidak boleh ada deklarasi Customer ganda atau login lama.
6. Pada dashboard Breeze, tambahkan tautan `route('customers.index')`.

Breeze menyediakan controller, request, route, dan view untuk alur auth. Baca `AuthenticatedSessionController`, `RegisteredUserController`, dan `LoginRequest` yang dihasilkan. Jangan mengganti autentikasi bawaan dengan pengecekan password plaintext.

### Langkah 7.3 — Register, login, remember me, logout

1. Buka `/register`, daftarkan email latihan dan password yang memenuhi validasi.
2. Periksa bahwa password database berupa hash. Jangan mencetak password ke log.
3. Logout lewat form POST yang disediakan scaffold; URL GET tidak boleh dipakai untuk logout.
4. Login dengan password salah, lalu benar. Jelaskan rate limiting pada `LoginRequest`.
5. Aktifkan remember me untuk demo cookie autentikasi jangka panjang; bedakan dari masa aktif session biasa.
6. Periksa kode: login meregenerasi session ID; logout memanggil logout, invalidasi session, dan regenerasi CSRF token.

### Langkah 7.4 — Email verification dan reset password

Aktifkan kontrak pada model User:

```php
use Illuminate\Contracts\Auth\MustVerifyEmail;

class User extends Authenticatable implements MustVerifyEmail
{
    // Pertahankan trait, fillable, hidden, dan casts yang sudah ada.
}
```

Untuk latihan email lokal:

```dotenv
MAIL_MAILER=log
APP_URL=http://localhost:8000
```

Jalankan `php artisan config:clear`. Gunakan host yang sama ketika membuka aplikasi dan tautan email. Log berisi tautan/token sensitif; hanya gunakan akun latihan dan jangan bagikan log itu.

**Verifikasi:** register akun baru setelah kontrak aktif, akses `/customers`, pastikan diarahkan ke halaman verifikasi, klik kirim ulang bila diperlukan, ambil tautan dari log lokal, buka sebagai akun yang sama. `email_verified_at` terisi dan halaman terbuka. Akun lama yang belum terverifikasi dapat meminta kirim ulang dari halaman verifikasi.

**Reset password:** logout, buka `/forgot-password`, masukkan email akun latihan, buka tautan reset dari log, masukkan password baru beserta konfirmasinya. Pastikan password baru berhasil, password lama gagal, dan tautan yang sudah dipakai tidak dapat dipakai lagi. Produksi memerlukan konfigurasi pengiriman email sungguhan.

### Langkah 7.5 — Session dan cookie

Periksa `config/session.php` proyek untuk melihat environment variable yang benar-benar dibaca. Pada latihan HTTP lokal, secure cookie harus menyesuaikan protokol. Contoh konfigurasi untuk deployment HTTPS:

```dotenv
SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
```

Pastikan tabel `sessions` tersedia melalui migration bawaan. Secure cookie hanya dikirim melalui HTTPS; mengaktifkannya pada localhost HTTP dapat menyebabkan session/login tidak bertahan. `HttpOnly` membatasi akses JavaScript ke cookie, `SameSite` membantu membatasi pengiriman lintas situs, dan CSRF token tetap diperlukan. Jangan menyimpan password atau data pribadi yang tidak diperlukan dalam session. Pada reverse proxy HTTPS, konfigurasi proxy tepercaya harus cocok dengan infrastruktur.

Untuk kustomisasi, edit view Breeze `auth/login.blade.php` atau komponen guest layout: ubah label dan tampilan sambil mempertahankan nama field, route, `@csrf`, error, serta checkbox remember.

**Checkpoint:** tamu diarahkan ke login; akun belum verified tidak bisa mengakses Customer; akun terverifikasi bisa mengaksesnya; logout menutup akses. Hak tulis berdasarkan role baru diterapkan di bab berikutnya.

**Prompt AI audit:** “Audit kode auth Breeze berikut untuk session fixation, CSRF, login throttling, reset token, email verification, remember me, dan mass assignment. Bedakan temuan nyata dan hal yang perlu diverifikasi. Jangan meminta secret. Usulkan uji untuk setiap temuan.”

## 5. Materi 8 — Middleware, Gate, Policy & Multi-role (60 menit)

Pembagian: 10 menit matrix/skema, 15 menit role/akun, 10 menit middleware/Gate, 15 menit Policy, 10 menit Blade dan uji.

Authentication menjawab siapa pengguna. Authorization menentukan tindakan yang diperbolehkan. Satu pengguna dapat memiliki beberapa role melalui tabel pivot. Izin bersifat gabungan: viewer + staff memperoleh izin staff. Registrasi publik tidak boleh bisa memilih role istimewa.

### Langkah 8.1 — Sepakati permission matrix

| Aksi | Tanpa role | viewer | staff | admin |
|---|---|---|---|---|
| Daftar/detail Customer aktif | Tidak | Ya | Ya | Ya |
| Create/update Customer | Tidak | Tidak | Ya | Ya |
| Soft delete Customer | Tidak | Tidak | Tidak | Ya |
| Melihat sampah/restore | Tidak | Tidak | Tidak | Ya |
| Akses ringkasan admin | Tidak | Tidak | Tidak | Ya |

Semua kolom mengasumsikan pengguna sudah login dan verified. Role dikelola lewat seeder/Tinker oleh pengajar; halaman manajemen role tidak termasuk target sesi.

### Langkah 8.2 — Tabel role dan pivot

```bash
php artisan make:model Role -m
php artisan make:migration create_role_user_table
```

Migration roles dibuat lebih dahulu agar foreign key pivot valid. Isi `up()` migration Role:

```php
Schema::create('roles', function (Blueprint $table) {
    $table->id();
    $table->string('name')->unique();
    $table->timestamps();
});
```

Isi `down()` dengan `Schema::dropIfExists('roles');`. Isi `up()` migration pivot:

```php
Schema::create('role_user', function (Blueprint $table) {
    $table->foreignId('role_id')->constrained()->cascadeOnDelete();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->primary(['role_id', 'user_id']);
});
```

Isi `down()` dengan `Schema::dropIfExists('role_user');`, lalu jalankan `php artisan migrate`.

Isi model Role:

```php
<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    protected $fillable = ['name'];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }
}
```

Tambahkan import `Illuminate\Database\Eloquent\Relations\BelongsToMany` dan method berikut pada User:

```php
public function roles(): BelongsToMany
{
    return $this->belongsToMany(Role::class);
}

public function hasAnyRole(string ...$roles): bool
{
    return $this->roles()->whereIn('name', $roles)->exists();
}
```

Query ini sengaja sederhana dan membaca role terbaru. Pada daftar besar, evaluasi jumlah query sebelum menambahkan caching role; cache yang tidak diinvalidasi dapat mempertahankan izin yang sudah dicabut.

### Langkah 8.3 — Seed role dan siapkan akun uji

```bash
php artisan make:seeder RoleSeeder
```

Isi `run()` pada RoleSeeder dengan nama class penuh:

```php
foreach (['admin', 'staff', 'viewer'] as $name) {
    \App\Models\Role::firstOrCreate(['name' => $name]);
}
```

```bash
php artisan db:seed --class=RoleSeeder
```

Daftarkan tiga akun latihan melalui form dan verifikasi email: `admin@example.test`, `staff@example.test`, `viewer@example.test`. Gunakan password latihan masing-masing. Setelah akun ada, jalankan di Tinker lokal:

```php
$admin = \App\Models\User::where('email', 'admin@example.test')->firstOrFail();
$staff = \App\Models\User::where('email', 'staff@example.test')->firstOrFail();
$viewer = \App\Models\User::where('email', 'viewer@example.test')->firstOrFail();
$admin->roles()->syncWithoutDetaching(\App\Models\Role::where('name', 'admin')->firstOrFail()->id);
$staff->roles()->syncWithoutDetaching(\App\Models\Role::where('name', 'staff')->firstOrFail()->id);
$viewer->roles()->syncWithoutDetaching(\App\Models\Role::where('name', 'viewer')->firstOrFail()->id);
```

Akun publik baru tidak mendapat role secara otomatis dalam latihan ini dan akan ditolak oleh Policy. Jika bisnis ingin memberi viewer otomatis, assignment harus dilakukan server dengan nilai tetap setelah registrasi. Jangan menerima `role`, `role_id`, atau `roles` dari form publik dan jangan menambahkannya ke `$fillable` User.

### Langkah 8.4 — Custom middleware

```bash
php artisan make:middleware EnsureUserHasRole
```

Isi file middleware:

```php
<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        abort_unless($request->user()?->hasAnyRole(...$roles), 403);
        return $next($request);
    }
}
```

Pada callback `withMiddleware` yang sudah ada di `bootstrap/app.php`, tambahkan:

```php
$middleware->alias([
    'role' => \App\Http\Middleware\EnsureUserHasRole::class,
]);
```

Laravel 12 pada proyek ini mendaftarkan alias di `bootstrap/app.php`. Untuk route admin sederhana, tambahkan di web.php:

```php
Route::get('/admin/summary', fn () => response('Ringkasan admin'))
    ->middleware(['auth', 'verified', 'role:admin'])
    ->name('admin.summary');
```

`role:admin,staff` berarti salah satu role cukup, sesuai implementasi `hasAnyRole`. Middleware digunakan untuk batas area; Policy tetap diperlukan pada operasi model.

### Langkah 8.5 — Gate define, check, dan before hook

Tambahkan import Gate pada AppServiceProvider dan kode berikut di `boot()`:

```php
\Illuminate\Support\Facades\Gate::define('view-customer-trash', function (\App\Models\User $user) {
    return $user->hasAnyRole('admin');
});
```

Contoh pemeriksaan: `Gate::allows('view-customer-trash')` mengembalikan boolean; `Gate::authorize('view-customer-trash')` melempar 403 bila ditolak.

**Demo terpisah, jangan dipasang sebagai aturan global pada hasil akhir:**

```php
Gate::before(function (\App\Models\User $user, string $ability) {
    return $user->hasAnyRole('admin') ? true : null;
});
```

`true` melewati pemeriksaan berikutnya; `null` melanjutkan ke Gate/Policy. Mengembalikan `false` untuk semua non-admin akan menolak mereka sebelum policy diperiksa. Bypass admin global juga mencakup ability baru yang mungkin seharusnya dibatasi. Hasil akhir latihan memakai policy eksplisit, tanpa bypass global.

### Langkah 8.6 — CustomerPolicy

```bash
php artisan make:policy CustomerPolicy --model=Customer
```

Ganti isi policy:

```php
<?php
namespace App\Policies;

use App\Models\Customer;
use App\Models\User;

class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole('admin', 'staff', 'viewer');
    }

    public function view(User $user, Customer $customer): bool
    {
        return ! $customer->trashed() && $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole('admin', 'staff');
    }

    public function update(User $user, Customer $customer): bool
    {
        return ! $customer->trashed() && $user->hasAnyRole('admin', 'staff');
    }

    public function delete(User $user, Customer $customer): bool
    {
        return ! $customer->trashed() && $user->hasAnyRole('admin');
    }

    public function restore(User $user, Customer $customer): bool
    {
        return $customer->trashed() && $user->hasAnyRole('admin');
    }

    public function forceDelete(User $user, Customer $customer): bool
    {
        return false;
    }
}
```

Laravel dapat menemukan policy dengan konvensi nama. Agar pemetaan terlihat jelas dalam kelas, tambahkan di `AppServiceProvider::boot()` bersama definisi Gate:

```php
\Illuminate\Support\Facades\Gate::policy(
    \App\Models\Customer::class,
    \App\Policies\CustomerPolicy::class
);
```

### Langkah 8.7 — Terapkan otorisasi di setiap endpoint

Tambahkan `use Illuminate\Support\Facades\Gate;` pada CustomerController. Pada awal method yang bersangkutan, sebelum membaca/menulis data:

| Method | Pemeriksaan |
|---|---|
| index | `Gate::authorize('viewAny', Customer::class);` |
| show | `Gate::authorize('view', $customer);` |
| create dan store | `Gate::authorize('create', Customer::class);` |
| edit dan update | `Gate::authorize('update', $customer);` |
| destroy | `Gate::authorize('delete', $customer);` |

Di `index`, setelah `$filters` divalidasi tetapi sebelum memanggil service, tambahkan:

```php
if (($filters['status'] ?? 'active') === 'trash') {
    Gate::authorize('view-customer-trash');
}
```

Ganti method restore dengan versi akhir:

```php
public function restore(string $customer)
{
    Gate::authorize('view-customer-trash');
    $record = $this->service->findTrashed($customer);
    Gate::authorize('restore', $record);
    $this->service->restore($record);
    return to_route('customers.index', ['status' => 'trash'])
        ->with('success', 'Customer dipulihkan.');
}
```

Form Request berjalan sebelum body controller: request tidak valid dapat menerima error validasi sebelum policy di controller dijalankan. Data tetap tidak tersimpan. Jika perlu menolak pengguna tanpa izin sebelum validasi, pindahkan pemeriksaan create/update ke `authorize()` Form Request dengan `$this->user()->can(...)` dan binding `$this->route('customer')`, sambil mempertahankan pemeriksaan untuk halaman create/edit.

Controller menjadi batas otorisasi pada alur HTTP ini. Bila Service nanti dipanggil dari job/command/API lain, definisikan batas otorisasi di pintu masuk tersebut juga.

### Langkah 8.8 — Sesuaikan Blade

Pada index, bungkus link tambah:

```blade
@can('create', \App\Models\Customer::class)
    <a href="{{ route('customers.create') }}">Tambah customer</a>
@endcan
@cannot('create', \App\Models\Customer::class)
    <p>Akun Anda tidak memiliki izin menambah customer.</p>
@endcannot
```

Bungkus link Edit dengan `@can('update', $customer) ... @endcan`; form Hapus dengan `@can('delete', $customer) ... @endcan`; form Pulihkan dengan `@can('restore', $customer) ... @endcan`. Bungkus **seluruh form**, bukan hanya tombol.

Bungkus option `Sampah` dengan `@can('view-customer-trash') ... @endcan`. Tautan Detail tetap tersedia untuk akun yang dapat melihat daftar aktif. Menu admin memakai `@can('view-customer-trash')` atau pemeriksaan role yang sesuai.

Menyembunyikan tombol membantu pengguna memahami hak akses, tetapi server tetap harus menolak request langsung. Coba URL edit dan kirim request perubahan sebagai viewer untuk membuktikannya.

**Checkpoint:** viewer hanya membaca; staff dapat menambah/mengubah; admin dapat menghapus dan restore. Tambahkan role viewer ke akun staff dengan `syncWithoutDetaching()` lalu pastikan izin staff tetap berlaku. Hapus role staff dengan `detach($staffRoleId)` dan pastikan akses tulis dicabut.

## 6. Pengujian akhir dan AI code review (20 menit)

### Skenario uji manual

Gunakan profil browser terpisah atau logout/login ulang agar akun yang diuji jelas. Uji larangan melalui request langsung, bukan hanya memeriksa tombol.

| Skenario | Hasil yang diharapkan |
|---|---|
| Tamu membuka `/customers` | Redirect login |
| Pengguna belum verified membuka Customer | Redirect verifikasi |
| Akun verified tanpa role membuka Customer | 403 |
| Viewer membuka daftar/detail aktif | 200 |
| Viewer membuka create/edit atau submit data valid | 403; database tidak berubah |
| Staff create/update dengan data valid | Berhasil |
| Staff menghapus Customer | 403; record tetap aktif |
| Staff/viewer membuka `?status=trash` | 403 |
| Staff/viewer melakukan PATCH restore | 403; record tetap terhapus |
| Admin menghapus Customer | `deleted_at` terisi, hilang dari daftar aktif |
| Admin restore record terhapus | `deleted_at` kosong, kembali ke daftar aktif |
| Admin restore ID tidak ada/record aktif | 404 |
| Admin membuka detail record terhapus | 404 melalui binding normal |
| Nama mengandung angka atau umur 16 | Error validasi; input lama tampil |
| Kategori tidak ada | Error validasi |
| Cari nama dan filter kategori bersama | Hasil memenuhi kedua kondisi |
| Halaman kedua hasil filter | Query pencarian tetap ada di URL |
| POST tanpa CSRF lewat browser/request nyata | Ditolak (umumnya 419) |
| Payload tambah mengandung `roles`/`is_admin` | Tidak memberikan hak baru |
| Logout lalu membuka halaman terlindungi | Redirect login |

### Contoh Feature Test untuk batas izin

Buat `tests/Feature/CustomerAuthorizationTest.php`. **Jalankan hanya dengan database test terpisah.** `RefreshDatabase` dapat menjalankan migrasi yang menghapus data pada database yang dipakai test. Periksa `phpunit.xml` dan `.env.testing`; gunakan SQLite `:memory:` jika ekstensi tersedia atau database MySQL khusus test, bukan database latihan utama.

```php
<?php
namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->roles()->attach(Role::firstOrCreate(['name' => $role]));
        return $user;
    }

    public function test_viewer_cannot_create_customer(): void
    {
        $viewer = $this->userWithRole('viewer');
        $this->actingAs($viewer)->post(route('customers.store'), [
            'name' => 'Sari', 'age' => 25, 'address' => 'Bandung',
            'email' => 'sari@example.test', 'category_id' => null,
        ])->assertForbidden();
        $this->assertDatabaseMissing('customers', ['email' => 'sari@example.test']);
    }

    public function test_staff_cannot_restore_but_admin_can(): void
    {
        $customer = Customer::create([
            'name' => 'Sari', 'age' => 25, 'address' => 'Bandung',
            'email' => 'sari@example.test', 'category_id' => null,
        ]);
        $customer->delete();
        $this->actingAs($this->userWithRole('staff'))
            ->patch(route('customers.restore', $customer->id))->assertForbidden();
        $this->assertSoftDeleted('customers', ['id' => $customer->id]);
        $this->actingAs($this->userWithRole('admin'))
            ->patch(route('customers.restore', $customer->id))->assertRedirect();
        $this->assertDatabaseHas('customers', ['id' => $customer->id, 'deleted_at' => null]);
    }
}
```

```bash
php artisan test --filter=CustomerAuthorizationTest
php artisan route:list --path=customers
```

Test contoh membuktikan dua batas izin, bukan seluruh matrix. Lengkapi skenario lain sesuai kebutuhan. CSRF biasanya dinonaktifkan pada HTTP test Laravel, sehingga uji CSRF melalui request nyata secara terpisah.

### Latihan AI yang terarah

1. **Materi 5:** minta AI mencari bug validasi, query OR yang tidak dikelompokkan, N+1, dan risiko mass assignment.
2. **Materi 6:** berikan spesifikasi Customer dan kontrak repository, minta implementasi tanpa mengubah perilaku route/view.
3. **Materi 7:** audit hasil scaffolding nyata dan konfigurasi yang sudah disamarkan. Minta bukti lokasi kode untuk setiap temuan.
4. **Materi 8:** berikan permission matrix, minta Policy dan test negatif. Bandingkan hasilnya dengan matrix sebelum dipakai.

Contoh prompt akhir:

> Saya memakai Laravel 12, Customer memiliki category nullable dan SoftDeletes. Role many-to-many: viewer membaca, staff membaca/create/update, admin juga delete/restore. Akun tanpa role ditolak. Login dan verified wajib. Review kode berikut terhadap matrix tersebut. Periksa endpoint restore, akses trash, register role injection, dan request langsung. Tunjukkan temuan dengan file, penyebab, dampak, serta cara uji. Jangan menganggap tombol tersembunyi sebagai otorisasi server.

## 7. Troubleshooting pengajar

| Gejala | Yang diperiksa |
|---|---|
| Parse error di daftar Customer | Typo `address s` pada view awal |
| Route `customer.index` tidak ditemukan | Ubah referensi singular menjadi `customers.index` |
| `/customers/create` dianggap ID | Hapus route detail lama; gunakan resource route |
| Login masih membuka halaman lama | Hapus deklarasi login HomeController yang bentrok |
| Target interface is not instantiable | Binding repository di register() provider |
| Semua Form Request ditolak 403 | `authorize()` hasil generator masih false |
| `authorize()` controller tidak tersedia | Gunakan facade Gate seperti contoh; base controller proyek kosong |
| Customer terhapus tidak bisa dipulihkan | Gunakan pencarian `onlyTrashed()` pada restore |
| Semua pengguna non-admin ditolak | Hapus demo Gate::before atau pastikan mengembalikan null |
| Email verifikasi tidak terlihat | Kontrak MustVerifyEmail, mail log, dan config cache |
| Login berulang/419 | Cookie secure vs HTTP, host APP_URL, session table, CSRF |
| Unknown column `deleted_at` | Migration soft delete belum dijalankan pada koneksi aktif |
| Foreign key category gagal saat seed | Seeder awal mengasumsikan ID kategori 1, 2, 3 |
| Test mengarah ke database salah | Hentikan test; periksa phpunit.xml, .env.testing, dan cache konfigurasi |

## 8. Kriteria selesai dan tugas lanjutan

Peserta menyerahkan kode dengan CRUD Customer berfungsi, error validasi yang terbaca, search/filter berpaginasi, soft delete/restore, Service–Repository terhubung melalui container, auth Breeze, dan otorisasi server sesuai matrix. Pengajar memeriksa minimal satu operasi yang diperbolehkan dan satu yang ditolak untuk setiap role.

Tugas lanjutan: CRUD Category dengan aturan relasi `restrictOnDelete`, pengujian seluruh matrix, audit log perubahan Customer, serta aturan akses per pemilik/cabang bila kebutuhan bisnis menuntutnya. Jangan menambahkan pengelolaan role publik tanpa aturan siapa yang boleh memberikan dan mencabut izin.

## Referensi pengajar

- [Laravel 12 — Validation](https://laravel.com/docs/12.x/validation)
- [Laravel 12 — Eloquent dan soft deletes](https://laravel.com/docs/12.x/eloquent#soft-deleting)
- [Laravel 12 — Service container](https://laravel.com/docs/12.x/container)
- [Laravel 12 — Authentication](https://laravel.com/docs/12.x/authentication)
- [Laravel 12 — Authorization](https://laravel.com/docs/12.x/authorization)
- [Laravel 12 — Middleware](https://laravel.com/docs/12.x/middleware)
- [Laravel 12 — Release notes dan status starter kits](https://laravel.com/docs/12.x/releases)
- [Laravel Breeze — source dan petunjuk paket](https://github.com/laravel/breeze)

Dokumen disesuaikan dengan struktur proyek yang dibaca. Contoh implementasi, instalasi Breeze, migrasi, dan test di dalam materi perlu dijalankan pada salinan latihan sebelum kelas; semuanya belum dieksekusi pada aplikasi saat penyusunan dokumen.
