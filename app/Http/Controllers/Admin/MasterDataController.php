<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Audit\LogAudit;
use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Distance;
use App\Models\JerseySize;
use App\Models\JerseyStock;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MasterDataController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/master-data', [
            'cities' => City::query()->orderBy('name')->get(['id', 'name']),
            'distances' => Distance::query()->orderBy('km')->get(['id', 'code', 'km']),
            'jerseySizes' => JerseySize::query()->orderBy('sort_order')->orderBy('size')->get(['id', 'size', 'sort_order']),
        ]);
    }

    public function storeCity(Request $request, LogAudit $logAudit): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique(City::class, 'name')],
        ]);

        $city = City::query()->create($data);
        $logAudit->handle($request->user(), 'master_data.city_created', $city);

        return back();
    }

    public function updateCity(Request $request, City $city, LogAudit $logAudit): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique(City::class, 'name')->ignore($city->id)],
        ]);

        $city->update($data);
        $logAudit->handle($request->user(), 'master_data.city_updated', $city);

        return back();
    }

    public function destroyCity(Request $request, City $city, LogAudit $logAudit): RedirectResponse
    {
        if ($city->events()->exists()) {
            throw ValidationException::withMessages([
                'master_data' => 'Kota tidak dapat dihapus karena masih digunakan oleh event.',
            ]);
        }

        $city->delete();
        $logAudit->handle($request->user(), 'master_data.city_deleted', $city);

        return back();
    }

    public function storeDistance(Request $request, LogAudit $logAudit): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:10', Rule::unique(Distance::class, 'code')],
            'km' => ['required', 'numeric', 'gt:0', 'max:9999.99'],
        ]);

        $distance = Distance::query()->create($data);
        $logAudit->handle($request->user(), 'master_data.distance_created', $distance);

        return back();
    }

    public function updateDistance(Request $request, Distance $distance, LogAudit $logAudit): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:10', Rule::unique(Distance::class, 'code')->ignore($distance->id)],
            'km' => ['required', 'numeric', 'gt:0', 'max:9999.99'],
        ]);

        $distance->update($data);
        $logAudit->handle($request->user(), 'master_data.distance_updated', $distance);

        return back();
    }

    public function destroyDistance(Request $request, Distance $distance, LogAudit $logAudit): RedirectResponse
    {
        if ($distance->categories()->exists()) {
            throw ValidationException::withMessages([
                'master_data' => 'Jarak tidak dapat dihapus karena masih digunakan oleh kategori event.',
            ]);
        }

        $distance->delete();
        $logAudit->handle($request->user(), 'master_data.distance_deleted', $distance);

        return back();
    }

    public function storeJerseySize(Request $request, LogAudit $logAudit): RedirectResponse
    {
        $request->merge(['size' => strtoupper((string) $request->input('size', ''))]);
        $data = $request->validate([
            'size' => ['required', 'string', 'max:10', 'regex:/^[A-Za-z0-9-]+$/', Rule::unique(JerseySize::class, 'size')],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
        ]);
        $jerseySize = JerseySize::query()->create($data);
        $logAudit->handle($request->user(), 'master_data.jersey_size_created', $jerseySize);

        return back();
    }

    public function updateJerseySize(Request $request, JerseySize $jerseySize, LogAudit $logAudit): RedirectResponse
    {
        $request->merge(['size' => strtoupper((string) $request->input('size', ''))]);
        $data = $request->validate([
            'size' => ['required', 'string', 'max:10', 'regex:/^[A-Za-z0-9-]+$/', Rule::unique(JerseySize::class, 'size')->ignore($jerseySize->id)],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
        ]);
        if ($data['size'] !== $jerseySize->size && $this->jerseySizeIsInUse($jerseySize->size)) {
            throw ValidationException::withMessages([
                'master_data' => 'Ukuran jersey tidak dapat diubah karena sudah dipakai pada profil atau pendaftaran.',
            ]);
        }

        $jerseySize->update($data);
        $logAudit->handle($request->user(), 'master_data.jersey_size_updated', $jerseySize);

        return back();
    }

    public function destroyJerseySize(Request $request, JerseySize $jerseySize, LogAudit $logAudit): RedirectResponse
    {
        if (JerseySize::query()->count() <= 1) {
            throw ValidationException::withMessages([
                'master_data' => 'Setidaknya satu ukuran jersey harus tersedia.',
            ]);
        }

        if ($this->jerseySizeIsInUse($jerseySize->size)) {
            throw ValidationException::withMessages([
                'master_data' => 'Ukuran jersey tidak dapat dihapus karena masih digunakan.',
            ]);
        }

        $jerseySize->delete();
        $logAudit->handle($request->user(), 'master_data.jersey_size_deleted', $jerseySize);

        return back();
    }

    private function jerseySizeIsInUse(string $size): bool
    {
        return User::query()->where('jersey_size', $size)->exists()
            || Registration::query()->where('jersey_size', $size)->exists()
            || JerseyStock::query()->where('size', $size)->exists();
    }
}
