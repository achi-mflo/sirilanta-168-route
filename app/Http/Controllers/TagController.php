<?php

namespace App\Http\Controllers;

use App\Models\Station;
use App\Models\StationTag;
use App\Models\Tag;
use Illuminate\Http\Request;

class TagController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
        $tags = Tag::orderBy('sort', 'ASC')->get();

        return view('pages.tag.index', [
            'title' => 'Tag',
            'tags' => $tags
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //

        return view('pages.tag.create', [
            'title' => 'Create Tag'
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
            'name_th' => 'string',
        ]);

        $tag = Tag::create($request->all());
        if ($tag) {
            session()->flash('success', __('messages.saved'));
        }

        return redirect()->route('tag.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $tag = Tag::whereId($id)->first();

        return view('pages.tag.edit', [
            'title' => 'Edit Tag ' . $tag->name,
            'tag' => $tag
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        Tag::whereId($id)->update(['name' => $request->name, 'name_th' => $request->name_th]);
        session()->flash('success', __('messages.updated'));
        return redirect()->route('tag.index');
    }

    public function updateSort(Request $request)
    {
        $tag_ids = $request->tag_ids; // เช่น ["uuid1", "uuid2", "uuid3", ...]

        if (empty($tag_ids)) {
            return redirect()->back()->with('error', 'No tags provided.');
        }

        $cases = [];
        $ids = [];

        foreach ($tag_ids as $index => $id) {
            $id = addslashes($id); // ป้องกัน injection ถ้าเป็น UUID
            $cases[] = "WHEN id = '$id' THEN " . ($index + 1);
            $ids[] = "'$id'";
        }

        $cases_sql = implode(' ', $cases);
        $ids_sql = implode(',', $ids);

        $query = "UPDATE tags SET sort = CASE $cases_sql END WHERE id IN ($ids_sql)";
        \DB::statement($query);

        session()->flash('success', __('messages.updated'));
        return redirect()->route('tag.index');
    }


    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $stationTags = StationTag::where('tag_id', $id)->count();

        if ($stationTags == 0) {
            $tag = Tag::whereId($id)->delete();
            session()->flash('success', __('messages.deleted'));
        } else {
            session()->flash('warning', 'ไม่สามารถลบได้ เนื่องจากมีการใช้งานที่ Station');
        }

        return redirect()->route('tag.index');
    }
}
