<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Category;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\File;

class CategoryController extends Controller
{
    public function InsertNewCategory(Request $request)
    {
        $validation = $this->validation($request);
        if ($validation) return $validation;
        $data = new Category();
        $data->Arabic_name = $request->Arabic_name;
        $data->English_name = $request->English_name;
        if ($request->hasFile('photo')) {
            $path = $request->photo->store('images/categories', 'public');
            $data->photo = '/storage/' . $path;
        }

        $data->save();
        return response()->json(
            ['message' => 'Category inserted successfully.'],
            201
        );
    }

    /////////
    public function UpdateCategory(Request $request)
    {
        $validation = $this->validation($request);
        if ($validation) return $validation;
        $category = Category::findorFail($request->id);
        if ($request->hasFile('photo')) {
            if ($category->photo) {
                $previousImagePath = public_path($category->photo);
                if (File::exists($previousImagePath)) {
                    File::delete($previousImagePath);
                }
            }
            $path = $request->photo->store('images/categories', 'public');
            $category->photo = '/storage/' . $path;
        }
        $category->update($request->except(['photo']));
        $category->save();
        return response()->json(
            ['message' => 'Category update successfully.'],
            200
        );
    }

    /////////
    public function destroy(Request $request)
    {
        $category = Category::find($request->id);
        $category->delete();
        if ($category->photo) {
            $previousImagePath = public_path($category->photo);
            if (File::exists($previousImagePath)) {
                File::delete($previousImagePath);
            }
        }
        return response()->json([
            'message' => 'Category deleted successfully.'
        ], 200);
    }


    ///////////
    public function ViewAllCategory()
    {
        //getting language from user (Header) 
        $language = app()->getLocale();
        $categories = Category::all();
        $response = [];
        foreach ($categories as $category) {
            $response[] = [
                'id' => $category->id,
                'name' => $language === 'ar' ? $category->Arabic_name : $category->English_name,
                'photo' => $category->photo,
            ];
        }
        return response()->json($response, 200);
    }

    //////////
    public function show(Request $request)
    {
        $language = app()->getLocale();
        $category = Category::findOrFail($request->id);
        return response()->json([
            'id' => $category->id,
            'name' => $language === 'ar' ? $category->Arabic_name : $category->English_name,
            'photo' => $category->photo,
        ], 200);
    }

    ///////
    public function validation($request)
    {
        $validator = Validator::make($request->all(), [
            'Arabic_name' => 'string',
            'English_name' => 'string',
            'photo' => 'image',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => 'Validation Error.', 'errors' => $validator->errors()], 422);
        }
        //the category must be unique so we test if this category is already exists based on the language
        $arabic_category = Category::where('Arabic_name', $request->Arabic_name)->first();
        $english_category = Category::where('English_name', $request->English_name)->first();

        if ($arabic_category) {
            return response()->json(['message' => 'Arabic name already exists'], 409);
        }

        if ($english_category) {
            return response()->json(['message' => 'English name already exists'], 409);
        }
        return null;
    }
}
