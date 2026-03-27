<?php

namespace App\Http\Controllers\Api\public;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\CampusHub;
use Illuminate\Support\Facades\Storage;

class CampusHubController extends Controller
{
    public function index()
    {
        return response()->json(CampusHub::where('is_active', true)->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'city'    => 'required|string',
            'tagline' => 'required|string',
            'points'  => 'required|array',
            'image' => 'nullable|file|max:4096',
        ]);

        $data['is_active'] = true;

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $data['image'] = $file->storeAs('campus', $filename, 's3');
        }

        return response()->json(CampusHub::create($data), 201);
    }

    public function update(Request $request, CampusHub $campusHub)
    {
        $data = $request->validate([
            'city'    => 'sometimes|string',
            'tagline' => 'sometimes|string',
            'points'  => 'sometimes|array',
            'image' => 'nullable|file|max:4096',
        ]);
        if ($request->hasFile('image')) {
            if ($campusHub->image) Storage::disk('s3')->delete($campusHub->image);

            $file = $request->file('image');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $data['image'] = $file->storeAs('campus', $filename, 's3');
        } else {
            unset($data['image']);
        }

        $campusHub->update($data);
        return response()->json($campusHub);
    }

    public function destroy(CampusHub $campusHub)
    {
        if ($campusHub->image) Storage::disk('s3')->delete($campusHub->image);
        $campusHub->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
